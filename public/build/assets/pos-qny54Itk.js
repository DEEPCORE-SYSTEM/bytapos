function pos_ajax_error(xhr, fallback) {
    var message = fallback || "No se pudo completar la operación.";
    if (xhr.responseJSON) {
        if (xhr.responseJSON.message) {
            message = xhr.responseJSON.message;
        } else if (xhr.responseJSON.errors) {
            message = Object.values(xhr.responseJSON.errors).flat().join(" ");
        }
    }
    toastr.error(message);
}

$(document).ready(function () {
    // Función helper para manejar modales de manera segura
    function safeModal(element, action) {
        if (typeof $.fn.modal !== "undefined") {
            $(element).modal(action);
        } else if (action === "show" && typeof window.showBootstrapModal === "function") {
            window.showBootstrapModal(element);
        } else if (action === "hide" && typeof window.hideBootstrapModal === "function") {
            window.hideBootstrapModal(element);
        }
    }

    // Hacer la función disponible globalmente
    window.safeModal = safeModal;

    customer_set = false;
    //Prevent enter key function except texarea
    $("form").on("keyup keypress", function (e) {
        var keyCode = e.keyCode || e.which;
        if (keyCode === 13 && e.target.tagName != "TEXTAREA") {
            e.preventDefault();
            return false;
        }
    });

    //For edit pos form
    if ($("form#edit_pos_sell_form").length > 0) {
        pos_total_row();
        pos_form_obj = $("form#edit_pos_sell_form");
    } else {
        pos_form_obj = $("form#add_pos_sell_form");
    }
    if (
        $("form#edit_pos_sell_form").length > 0 ||
        $("form#add_pos_sell_form").length > 0
    ) {
        initialize_printer();
    }

    $("select#select_location_id").change(function () {
        reset_pos_form();

        var default_price_group = $(this)
            .find(":selected")
            .data("default_price_group");
        if (default_price_group) {
            if (
                $("#price_group option[value='" + default_price_group + "']")
                    .length > 0
            ) {
                $("#price_group").val(default_price_group);
                $("#price_group").change();
            }
        }

        //Set default invoice scheme for location
        if ($("#invoice_scheme_id").length) {
            let invoice_scheme_id = $(this)
                .find(":selected")
                .data("default_invoice_scheme_id");
            $("#invoice_scheme_id").val(invoice_scheme_id).change();
        }

        //Set default price group
        if ($("#default_price_group").length) {
            var dpg = default_price_group ? default_price_group : 0;
            $("#default_price_group").val(dpg);
        }

        set_payment_type_dropdown();

        if (
            $("#types_of_service_id").length &&
            $("#types_of_service_id").val()
        ) {
            $("#types_of_service_id").change();
        }
    });

    //get customer
    $("select#customer_id").select2({
        ajax: {
            url: "/contacts/customers",
            dataType: "json",
            delay: 250,
            data: function (params) {
                return {
                    q: params.term, // search term
                    page: params.page,
                };
            },
            processResults: function (data) {
                return {
                    results: data,
                };
            },
        },
        templateResult: function (data) {
            var template = "";
            if (data.supplier_business_name) {
                template += data.supplier_business_name + "<br>";
            }
            template += data.text + "<br>" + LANG.mobile + ": " + data.mobile;

            if (data.tax_number) {
                var documentNumber = $("<span>").text(data.tax_number).html();
                template += "<br>DNI/RUC: " + documentNumber;
            }

            if (typeof data.total_rp != "undefined") {
                var rp = data.total_rp ? data.total_rp : 0;
                template += "<br><i class='fa fa-gift text-success'></i> " + rp;
            }

            return template;
        },
        minimumInputLength: 1,
        language: {
            noResults: function () {
                var name = $("#customer_id")
                    .data("select2")
                    .dropdown.$search.val();
                return (
                    '<button type="button" data-name="' +
                    name +
                    '" class="btn btn-link add_new_customer"><i class="fa fa-plus-circle fa-lg" aria-hidden="true"></i>&nbsp; ' +
                    __translate("add_name_as_new_customer", { name: name }) +
                    "</button>"
                );
            },
        },
        escapeMarkup: function (markup) {
            return markup;
        },
    });
    $("#customer_id").on("select2:select", function (e) {
        var data = e.params.data;
        updateCreditSaleButton(data.credit_limit);
        if (data.pay_term_number) {
            $("input#pay_term_number").val(data.pay_term_number);
        } else {
            $("input#pay_term_number").val("");
        }

        if (data.pay_term_type) {
            $('#add_sell_form select[name="pay_term_type"]').val(
                data.pay_term_type
            );
            $('#edit_sell_form select[name="pay_term_type"]').val(
                data.pay_term_type
            );
        } else {
            $('#add_sell_form select[name="pay_term_type"]').val("");
            $('#edit_sell_form select[name="pay_term_type"]').val("");
        }

        update_shipping_address(data);
        $("#advance_balance_text").text(
            __currency_trans_from_en(data.balance),
            true
        );
        $("#advance_balance").val(data.balance);

        if (data.price_calculation_type == "selling_price_group") {
            $("#price_group").val(data.selling_price_group_id);
            $("#price_group").change();
        } else {
            $("#price_group").val("");
            $("#price_group").change();
        }
    });

    set_default_customer();

    // Recordar en este navegador los campos elegidos en "Buscar productos por".
    (function () {
        var key = "pos_search_fields";
        var saved = null;
        try {
            saved = JSON.parse(localStorage.getItem(key) || "null");
        } catch (e) {}
        if (Array.isArray(saved) && saved.length) {
            $(".search_fields").each(function () {
                $(this).prop("checked", saved.indexOf($(this).val()) !== -1);
            });
        }
        $(document).on("change ifChanged", ".search_fields", function () {
            var fields = $(".search_fields:checked").map(function () {
                return $(this).val();
            }).get();
            try {
                localStorage.setItem(key, JSON.stringify(fields));
            } catch (e) {}
        });
    })();

    if ($("#search_product").length) {
        //Add Product
        $("#search_product")
            .autocomplete({
                delay: 1000,
                source: function (request, response) {
                    var price_group = "";
                    var search_fields = [];
                    $(".search_fields:checked").each(function (i) {
                        search_fields[i] = $(this).val();
                    });

                    if ($("#price_group").length > 0) {
                        price_group = $("#price_group").val();
                    }
                    $.getJSON(
                        "/products/list",
                        {
                            price_group: price_group,
                            location_id: $("input#location_id").val(),
                            term: request.term,
                            not_for_selling: 0,
                            search_fields: search_fields,
                            with_other_locations_stock: 1,
                            category_id: $("select#product_category").val() || "",
                            brand_id: $("select#product_brand").val() || "",
                        },
                        response
                    );
                },
                minLength: 2,
                response: function (event, ui) {
                    if (ui.content.length == 1 && !ui.content[0].equivalence_count) {
                        ui.item = ui.content[0];
                        if (
                            (ui.item.enable_stock == 1 &&
                                ui.item.qty_available > 0) ||
                            ui.item.enable_stock == 0
                        ) {
                            $(this)
                                .data("ui-autocomplete")
                                ._trigger("select", "autocompleteselect", ui);
                            $(this).autocomplete("close");
                        }
                    } else if (ui.content.length == 0) {
                        toastr.error(LANG.no_products_found);
                        $("input#search_product").select();
                    }
                },
                focus: function (event, ui) {
                    if (ui.item.qty_available <= 0) {
                        return false;
                    }
                },
                select: function (event, ui) {
                    var searched_term = $(this).val();
                    var is_overselling_allowed = false;
                    if ($("input#is_overselling_allowed").length) {
                        is_overselling_allowed = true;
                    }

                    if (
                        ui.item.enable_stock != 1 ||
                        ui.item.qty_available > 0 ||
                        is_overselling_allowed
                    ) {
                        $(this).val(null);

                        //Pre select lot number only if the searched term is same as the lot number
                        var purchase_line_id =
                            ui.item.purchase_line_id &&
                            searched_term == ui.item.lot_number
                                ? ui.item.purchase_line_id
                                : null;
                        pos_product_row(ui.item.variation_id, purchase_line_id);
                    } else if (ui.item.equivalence_count) {
                        $(document).trigger("product:equivalences", [ui.item]);
                    } else {
                        alert(LANG.out_of_stock);
                    }
                },
            })
            .autocomplete("instance")._renderItem = function (ul, item) {
            var overselling = $("input#is_overselling_allowed").length > 0;
            var outOfStock = item.enable_stock == 1 && item.qty_available <= 0 && !overselling;
            var equivalents = Number(item.equivalence_count || 0);
            var row = $("<li>");
            if (outOfStock && !equivalents) row.addClass("ui-state-disabled");
            var content = $("<div>").appendTo(row);
            var name = item.name + (item.type === "variable" ? " - " + item.variation : "");
            $("<div>").text(name + " (" + item.sub_sku + ")").appendTo(content);
            var price = item.variation_group_price || item.selling_price;
            var detail = "Precio: " + __currency_trans_from_en(price, true);
            if (item.enable_stock == 1) {
                detail += outOfStock ? " · Sin stock" : " · " + __currency_trans_from_en(item.qty_available, false, false, __currency_precision, true) + " " + item.unit;
            }
            $("<div>").addClass(outOfStock ? "text-muted" : "").text(detail).appendTo(content);
            var otherStock = Array.isArray(item.other_locations_stock) ? item.other_locations_stock : [];
            if (otherStock.length) {
                $("<div>")
                    .addClass("small text-info pos-search-other-stock")
                    .text("Otras sucursales: " + otherStock.map(function (s) {
                        return s.name + ": " + __currency_trans_from_en(s.qty, false, false, __currency_precision, true);
                    }).join(" · "))
                    .appendTo(content);
            }
            if (equivalents) {
                $("<button type='button'>")
                    .addClass("btn btn-sm btn-outline-primary mt-1 pos-search-equivalents")
                    .text("↔ " + equivalents + (equivalents === 1 ? " equivalente" : " equivalentes") + " · G" + item.equivalence_group_id)
                    .attr("title", "Consultar el grupo registrado; disponibilidad según la sucursal")
                    .on("mousedown", function (event) { event.preventDefault(); event.stopPropagation(); })
                    .on("click", function (event) {
                        event.preventDefault(); event.stopPropagation();
                        $("#search_product").autocomplete("close");
                        $(document).trigger("product:equivalences", [item]);
                    }).appendTo(content);
            }
            return row.appendTo(ul);
        };

        // Mantener la lista de resultados alineada con el cuadro de búsqueda:
        // jQuery UI la ensancha según el texto más largo y se sale por la derecha.
        var posSearchGroup = $("#search_product").closest(".input-group");
        var posSearchAnchor = posSearchGroup.length ? posSearchGroup : $("#search_product");
        $("#search_product").autocomplete("option", "position", {
            my: "left top",
            at: "left bottom",
            of: posSearchAnchor,
            collision: "none",
        });
        $("#search_product").autocomplete("instance")._resizeMenu = function () {
            this.menu.element
                .addClass("pos-search-menu")
                .outerWidth(posSearchAnchor.outerWidth());
        };
    }

    //Update line total and check for quantity not greater than max quantity
    $("table#pos_table tbody").on("change", "input.pos_quantity", function () {
        if (sell_form_validator) {
            sell_form_validator.element($(this));
        }
        if (pos_form_validator) {
            pos_form_validator.element($(this));
        }
        // var max_qty = parseFloat($(this).data('rule-max'));
        var entered_qty = __read_number($(this));

        var tr = $(this).parents("tr");

        var unit_price_inc_tax = __read_number(
            tr.find("input.pos_unit_price_inc_tax")
        );
        var line_total = entered_qty * unit_price_inc_tax;

        __write_number(tr.find("input.pos_line_total"), line_total, false, 2);
        tr.find("span.pos_line_total_text").text(
            __currency_trans_from_en(line_total, true)
        );

        //Change modifier quantity
        tr.find(".modifier_qty_text").each(function () {
            $(this).text(__currency_trans_from_en(entered_qty, false));
        });
        tr.find(".modifiers_quantity").each(function () {
            $(this).val(entered_qty);
        });

        pos_total_row();

        adjustComboQty(tr);
    });

    //If change in unit price update price including tax and line total
    $("table#pos_table tbody").on(
        "change",
        "input.pos_unit_price",
        function () {
            var unit_price = __read_number($(this));
            var tr = $(this).parents("tr");

            //calculate discounted unit price
            var discounted_unit_price = calculate_discounted_unit_price(tr);

            var tax_rate = tr
                .find("select.tax_id")
                .find(":selected")
                .data("rate");
            var quantity = __read_number(tr.find("input.pos_quantity"));

            var unit_price_inc_tax = __add_percent(
                discounted_unit_price,
                tax_rate
            );
            var line_total = quantity * unit_price_inc_tax;

            __write_number(
                tr.find("input.pos_unit_price_inc_tax"),
                unit_price_inc_tax
            );
            __write_number(
                tr.find("input.pos_line_total"),
                line_total,
                false,
                2
            );
            tr.find("span.pos_line_total_text").text(
                __currency_trans_from_en(line_total, true)
            );
            pos_each_row(tr);
            pos_total_row();
            round_row_to_iraqi_dinnar(tr);
        }
    );

    //If change in tax rate then update unit price according to it.
    $("table#pos_table tbody").on("change", "select.tax_id", function () {
        var tr = $(this).parents("tr");

        var tax_rate = tr.find("select.tax_id").find(":selected").data("rate");
        var unit_price_inc_tax = __read_number(
            tr.find("input.pos_unit_price_inc_tax")
        );

        var discounted_unit_price = __get_principle(
            unit_price_inc_tax,
            tax_rate
        );
        var unit_price = get_unit_price_from_discounted_unit_price(
            tr,
            discounted_unit_price
        );
        __write_number(tr.find("input.pos_unit_price"), unit_price);
        pos_each_row(tr);
    });

    //If change in unit price including tax, update unit price
    $("table#pos_table tbody").on(
        "change",
        "input.pos_unit_price_inc_tax",
        function () {
            var unit_price_inc_tax = __read_number($(this));

            if (iraqi_selling_price_adjustment) {
                unit_price_inc_tax = round_to_iraqi_dinnar(unit_price_inc_tax);
                __write_number($(this), unit_price_inc_tax);
            }

            var tr = $(this).parents("tr");

            var tax_rate = tr
                .find("select.tax_id")
                .find(":selected")
                .data("rate");
            var quantity = __read_number(tr.find("input.pos_quantity"));

            var line_total = quantity * unit_price_inc_tax;
            var discounted_unit_price = __get_principle(
                unit_price_inc_tax,
                tax_rate
            );
            var unit_price = get_unit_price_from_discounted_unit_price(
                tr,
                discounted_unit_price
            );

            __write_number(tr.find("input.pos_unit_price"), unit_price);
            __write_number(
                tr.find("input.pos_line_total"),
                line_total,
                false,
                2
            );
            tr.find("span.pos_line_total_text").text(
                __currency_trans_from_en(line_total, true)
            );

            pos_each_row(tr);
            pos_total_row();
        }
    );

    //Change max quantity rule if lot number changes
    $("table#pos_table tbody").on("change", "select.lot_number", function () {
        var qty_element = $(this).closest("tr").find("input.pos_quantity");

        var tr = $(this).closest("tr");
        var multiplier = 1;
        var unit_name = "";
        var sub_unit_length = tr.find("select.sub_unit").length;
        if (sub_unit_length > 0) {
            var select = tr.find("select.sub_unit");
            multiplier = parseFloat(
                select.find(":selected").data("multiplier")
            );
            unit_name = select.find(":selected").data("unit_name");
        }
        var allow_overselling = qty_element.data("allow-overselling");
        if ($(this).val() && !allow_overselling) {
            var lot_qty = $("option:selected", $(this)).data("qty_available");
            var max_err_msg = $("option:selected", $(this)).data("msg-max");

            if (sub_unit_length > 0) {
                lot_qty = lot_qty / multiplier;
                var lot_qty_formated = __number_f(lot_qty, false);
                max_err_msg = __translate("lot_max_qty_error", {
                    max_val: lot_qty_formated,
                    unit_name: unit_name,
                });
            }

            qty_element.attr("data-rule-max-value", lot_qty);
            qty_element.attr("data-msg-max-value", max_err_msg);

            qty_element.rules("add", {
                "max-value": lot_qty,
                messages: {
                    "max-value": max_err_msg,
                },
            });
        } else {
            var default_qty = qty_element.data("qty_available");
            var default_err_msg = qty_element.data("msg_max_default");
            if (sub_unit_length > 0) {
                default_qty = default_qty / multiplier;
                var lot_qty_formated = __number_f(default_qty, false);
                default_err_msg = __translate("pos_max_qty_error", {
                    max_val: lot_qty_formated,
                    unit_name: unit_name,
                });
            }

            qty_element.attr("data-rule-max-value", default_qty);
            qty_element.attr("data-msg-max-value", default_err_msg);

            qty_element.rules("add", {
                "max-value": default_qty,
                messages: {
                    "max-value": default_err_msg,
                },
            });
        }
        qty_element.trigger("change");
    });

    //Change in row discount type or discount amount
    $("table#pos_table tbody").on(
        "change",
        "select.row_discount_type, input.row_discount_amount",
        function () {
            var tr = $(this).parents("tr");

            //calculate discounted unit price
            var discounted_unit_price = calculate_discounted_unit_price(tr);

            var tax_rate = tr
                .find("select.tax_id")
                .find(":selected")
                .data("rate");
            var quantity = __read_number(tr.find("input.pos_quantity"));

            var unit_price_inc_tax = __add_percent(
                discounted_unit_price,
                tax_rate
            );
            var line_total = quantity * unit_price_inc_tax;

            __write_number(
                tr.find("input.pos_unit_price_inc_tax"),
                unit_price_inc_tax
            );
            __write_number(
                tr.find("input.pos_line_total"),
                line_total,
                false,
                2
            );
            tr.find("span.pos_line_total_text").text(
                __currency_trans_from_en(line_total, true)
            );
            pos_each_row(tr);
            pos_total_row();
            round_row_to_iraqi_dinnar(tr);
        }
    );

    //Remove row on click on remove row
    $("table#pos_table tbody").on("click", ".pos_remove_row", function () {
        $(this).closest("tr").remove();
        pos_total_row();
    });

    //Cancel the invoice
    $("button#pos-cancel").click(function () {
        swal({
            title: LANG.sure,
            icon: "warning",
            buttons: true,
            dangerMode: true,
        }).then((confirm) => {
            if (confirm) {
                reset_pos_form();
            }
        });
    });

    //Save invoice as draft
    $("button#pos-draft").click(function () {
        //Check if product is present or not.
        if ($("table#pos_table tbody").find(".product_row, .service_row").length <= 0) {
            toastr.warning(LANG.no_products_added);
            return false;
        }

        var is_valid = isValidPosForm();
        if (is_valid != true) {
            return;
        }

        var data = pos_form_obj.serialize();
        data = data + "&status=draft";
        var url = pos_form_obj.attr("action");

        disable_pos_form_actions();
        $.ajax({
            method: "POST",
            url: url,
            data: data,
            dataType: "json",
            success: function (result) {
                if (result.success == 1) {
                    reset_pos_form();
                    toastr.success(result.msg);
                } else {
                    toastr.error(result.msg);
                }
            },
            error: function (xhr) {
                pos_ajax_error(xhr, "No se pudo guardar el borrador.");
            },
            complete: function () {
                enable_pos_form_actions();
            },
        });
    });

    //Save invoice as Quotation
    $("button#pos-quotation").click(function () {
        //Check if product is present or not.
        if ($("table#pos_table tbody").find(".product_row, .service_row").length <= 0) {
            toastr.warning(LANG.no_products_added);
            return false;
        }

        var is_valid = isValidPosForm();
        if (is_valid != true) {
            return;
        }

        var data = pos_form_obj.serialize();
        data = data + "&status=quotation";
        var url = pos_form_obj.attr("action");

        disable_pos_form_actions();
        $.ajax({
            method: "POST",
            url: url,
            data: data,
            dataType: "json",
            success: function (result) {
                if (result.success == 1) {
                    reset_pos_form();
                    toastr.success(result.msg);

                    //Check if enabled or not
                    if (result.receipt.is_enabled) {
                        pos_print(result.receipt);
                    }
                } else {
                    toastr.error(result.msg);
                }
            },
            error: function (xhr) {
                pos_ajax_error(xhr, "No se pudo guardar la cotización.");
            },
            complete: function () {
                enable_pos_form_actions();
            },
        });
    });

    //Finalize invoice, open payment modal
    $("button#pos-finalize").click(function () {
        //Check if product is present or not.
        if ($("table#pos_table tbody").find(".product_row, .service_row").length <= 0) {
            toastr.warning(LANG.no_products_added);
            return false;
        }

        if ($("#reward_point_enabled").length) {
            var validate_rp = isValidatRewardPoint();
            if (!validate_rp["is_valid"]) {
                toastr.error(validate_rp["msg"]);
                return false;
            }
        }

        window.showBootstrapModal($("#modal_payment"));
    });

    $("#modal_payment").on("shown.bs.modal", function () {
        $("#modal_payment")
            .find("input")
            .filter(":visible:first")
            .focus()
            .select();
        if ($("form#edit_pos_sell_form").length == 0) {
            $(this).find("#method_0").change();
        }
    });

    //Finalize without showing payment options
    $("button.pos-express-finalize").click(function () {
        //Check if product is present or not.
        if ($("table#pos_table tbody").find(".product_row, .service_row").length <= 0) {
            toastr.warning(LANG.no_products_added);
            return false;
        }

        if ($("#reward_point_enabled").length) {
            var validate_rp = isValidatRewardPoint();
            if (!validate_rp["is_valid"]) {
                toastr.error(validate_rp["msg"]);
                return false;
            }
        }

        var pay_method = $(this).data("pay_method");

        //If pay method is credit sale submit form
        if (pay_method == "credit_sale") {
            $("#is_credit_sale").val(1);
            pos_form_obj.submit();
            return true;
        } else {
            if ($("#is_credit_sale").length) {
                $("#is_credit_sale").val(0);
            }
        }

        //Check for remaining balance & add it in 1st payment row
        var total_payable = __read_number($("input#final_total_input"));
        var total_paying = __read_number($("input#total_paying_input"));
        if (total_payable > total_paying) {
            var bal_due = total_payable - total_paying;

            var first_row = $("#payment_rows_div")
                .find(".payment-amount")
                .first();
            var first_row_val = __read_number(first_row);
            first_row_val = first_row_val + bal_due;
            __write_number(first_row, first_row_val);
            first_row.trigger("change");
        }

        //Change payment method.
        var payment_method_dropdown = $("#payment_rows_div")
            .find(".payment_types_dropdown")
            .first();

        payment_method_dropdown.val(pay_method);
        payment_method_dropdown.change();
        if (pay_method == "card") {
            window.showBootstrapModal($("div#card_details_modal"));
        } else if (pay_method == "suspend") {
            window.showBootstrapModal($("div#confirmSuspendModal"));
        } else {
            pos_form_obj.submit();
        }
    });

    $("div#card_details_modal").on("shown.bs.modal", function (e) {
        $("input#card_number").focus();
    });

    $("div#confirmSuspendModal").on("shown.bs.modal", function (e) {
        $(this).find("textarea").focus();
    });

    //on save card details
    $("button#pos-save-card").click(function () {
        $("input#card_number_0").val($("#card_number").val());
        $("input#card_holder_name_0").val($("#card_holder_name").val());
        $("input#card_transaction_number_0").val(
            $("#card_transaction_number").val()
        );
        $("select#card_type_0").val($("#card_type").val());

        window.hideBootstrapModal($("div#card_details_modal"));
        pos_form_obj.submit();
    });

    $("button#pos-suspend").click(function () {
        $("input#is_suspend").val(1);
        window.hideBootstrapModal($("div#confirmSuspendModal"));
        pos_form_obj.submit();
        $("input#is_suspend").val(0);
    });

    //fix select2 input issue on modal
    $("#modal_payment")
        .find(".select2")
        .each(function () {
            $(this).select2({
                dropdownParent: $("#modal_payment"),
            });
        });

    $("button#add-payment-row").click(function () {
        var button = $(this);
        var row_index = $("#payment_row_index").val();
        var location_id = $("input#location_id").val();
        $.ajax({
            method: "POST",
            url: base_path + "/sells/pos/get_payment_row",
            data: { row_index: row_index, location_id: location_id },
            dataType: "html",
            beforeSend: function () {
                button.prop("disabled", true);
            },
            success: function (result) {
                if (result) {
                    var appended = $("#payment_rows_div").append(result);

                    var total_payable = __read_number(
                        $("input#final_total_input")
                    );
                    var total_paying = __read_number(
                        $("input#total_paying_input")
                    );
                    var b_due = total_payable - total_paying;
                    $(appended).find("input.payment-amount").focus();
                    $(appended)
                        .find("input.payment-amount")
                        .last()
                        .val(__currency_trans_from_en(b_due, false))
                        .change()
                        .select();
                    __select2($(appended).find(".select2"));
                    $(appended)
                        .find("#method_" + row_index)
                        .change();
                    $("#payment_row_index").val(parseInt(row_index) + 1);
                }
            },
            error: function (xhr) {
                pos_ajax_error(xhr, "No se pudo agregar otra forma de pago.");
            },
            complete: function () {
                button.prop("disabled", false);
            },
        });
    });

    $(document).on("click", ".remove_payment_row", function () {
        swal({
            title: LANG.sure,
            icon: "warning",
            buttons: true,
            dangerMode: true,
        }).then((willDelete) => {
            if (willDelete) {
                $(this).closest(".payment_row").remove();
                calculate_balance_due();
            }
        });
    });

    pos_form_validator = pos_form_obj.validate({
        submitHandler: function (form) {
            // var total_payble = __read_number($('input#final_total_input'));
            // var total_paying = __read_number($('input#total_paying_input'));
            var cnf = true;

            //Ignore if the difference is less than 0.5
            if ($("input#in_balance_due").val() >= 0.5) {
                cnf = confirm(LANG.paid_amount_is_less_than_payable);
                // if( total_payble > total_paying ){
                // 	cnf = confirm( LANG.paid_amount_is_less_than_payable );
                // } else if(total_payble < total_paying) {
                // 	alert( LANG.paid_amount_is_more_than_payable );
                // 	cnf = false;
                // }
            }

            var total_advance_payments = 0;
            $("#payment_rows_div")
                .find("select.payment_types_dropdown")
                .each(function () {
                    if ($(this).val() == "advance") {
                        total_advance_payments++;
                    }
                });

            if (total_advance_payments > 1) {
                alert(LANG.advance_payment_cannot_be_more_than_once);
                return false;
            }

            var is_msp_valid = true;
            //Validate minimum selling price if hidden
            $(".pos_unit_price_inc_tax").each(function () {
                if (!$(this).is(":visible") && $(this).data("rule-min-value")) {
                    var val = __read_number($(this));
                    var error_msg_td = $(this)
                        .closest("tr")
                        .find(".pos_line_total_text")
                        .closest("td");
                    if (val > $(this).data("rule-min-value")) {
                        is_msp_valid = false;
                        error_msg_td.append(
                            '<label class="error">' +
                                $(this).data("msg-min-value") +
                                "</label>"
                        );
                    } else {
                        error_msg_td.find("label.error").remove();
                    }
                }
            });

            if (!is_msp_valid) {
                return false;
            }

            if (cnf) {
                disable_pos_form_actions();

                var data = $(form).serialize();
                data = data + "&status=final";
                var url = $(form).attr("action");
                $.ajax({
                    method: "POST",
                    url: url,
                    data: data,
                    dataType: "json",
                    success: function (result) {
                        if (result.success == 1) {
                            // Verificar si Bootstrap está disponible antes de usar modal
                            if (typeof $.fn.modal !== "undefined") {
                                window.hideBootstrapModal($("#modal_payment"));
                            } else {
                                // Fallback: ocultar modal manualmente
                                $("#modal_payment").hide();
                                $(".modal-backdrop").remove();
                            }
                            toastr.success(result.msg);
                            if (result.warning) {
                                toastr.warning(result.warning);
                            }

                            reset_pos_form();

                            // Imprimir comprobante automáticamente
                            if (result.receipt && result.receipt.is_enabled) {
                                pos_print(result.receipt);
                            }
                        } else {
                            toastr.error(result.msg);
                        }

                    },
                    error: function (xhr) {
                        pos_ajax_error(xhr, "No se pudo completar la venta.");
                    },
                    complete: function () {
                        enable_pos_form_actions();
                    },
                });
            }
            return false;
        },
    });

    $(document).on("change", ".payment-amount", function () {
        calculate_balance_due();
    });

    //Update discount
    $("button#posEditDiscountModalUpdate").click(function () {
        //if discount amount is not valid return false
        if (!$("#discount_amount_modal").valid()) {
            return false;
        }
        //Close modal
        window.hideBootstrapModal($("div#posEditDiscountModal"));

        //Update values
        $("input#discount_type").val($("select#discount_type_modal").val());
        __write_number(
            $("input#discount_amount"),
            __read_number($("input#discount_amount_modal"))
        );

        if ($("#reward_point_enabled").length) {
            var reward_validation = isValidatRewardPoint();
            if (!reward_validation["is_valid"]) {
                toastr.error(reward_validation["msg"]);
                $("#rp_redeemed_modal").val(0);
                $("#rp_redeemed_modal").change();
            }
            updateRedeemedAmount();
        }

        pos_total_row();
    });

    //Shipping
    $("button#posShippingModalUpdate").click(function () {
        //Close modal
        window.hideBootstrapModal($("div#posShippingModal"));

        //update shipping details
        $("input#shipping_details").val($("#shipping_details_modal").val());

        $("input#shipping_address").val($("#shipping_address_modal").val());
        $("input#shipping_status").val($("#shipping_status_modal").val());
        $("input#delivered_to").val($("#delivered_to_modal").val());

        //Update shipping charges
        __write_number(
            $("input#shipping_charges"),
            __read_number($("input#shipping_charges_modal"))
        );

        //$('input#shipping_charges').val(__read_number($('input#shipping_charges_modal')));

        pos_total_row();
    });

    $("#posShippingModal").on("shown.bs.modal", function () {
        $("#posShippingModal")
            .find("#shipping_details_modal")
            .filter(":visible:first")
            .focus()
            .select();
    });

    $(document).on(
        "shown.bs.modal",
        ".row_edit_product_price_model",
        function () {
            $(".row_edit_product_price_model")
                .find("input")
                .filter(":visible:first")
                .focus()
                .select();
        }
    );

    //Update Order tax
    $("button#posEditOrderTaxModalUpdate").click(function () {
        //Close modal
        window.hideBootstrapModal($("div#posEditOrderTaxModal"));

        var tax_obj = $("select#order_tax_modal");
        var tax_id = tax_obj.val();
        var tax_rate = tax_obj.find(":selected").data("rate");

        $("input#tax_rate_id").val(tax_id);

        __write_number($("input#tax_calculation_amount"), tax_rate);
        pos_total_row();
    });

    $(document).on("click", ".add_new_customer", function () {
        $("#customer_id").select2("close");
        var name = $(this).data("name");
        $(".contact_modal").find("input#name").val(name);
        $(".contact_modal")
            .find("select#contact_type")
            .val("customer")
            .closest("div.contact_type_div")
            .addClass("d-none");
        window.showBootstrapModal($(".contact_modal"));
    });
    $("form#quick_add_contact")
        .submit(function (e) {
            e.preventDefault();
        })
        .validate({
            rules: {
                contact_id: {
                    remote: {
                        url: "/contacts/check-contacts-id",
                        type: "post",
                        data: {
                            contact_id: function () {
                                return $("#contact_id").val();
                            },
                            hidden_id: function () {
                                if ($("#hidden_id").length) {
                                    return $("#hidden_id").val();
                                } else {
                                    return "";
                                }
                            },
                        },
                    },
                },
            },
            messages: {
                contact_id: {
                    remote: LANG.contact_id_already_exists,
                },
            },
            submitHandler: function (form) {
                var data = $(form).serialize();
                $.ajax({
                    method: "POST",
                    url: $(form).attr("action"),
                    dataType: "json",
                    data: data,
                    beforeSend: function (xhr) {
                        __disable_submit_button(
                            $(form).find('button[type="submit"]')
                        );
                    },
                    success: function (result) {
                        if (result.success == true) {
                            var customerOption = $("<option>", {
                                value: result.data.id,
                                text: result.data.name,
                            });
                            customerOption.attr("data-tax-number", result.data.tax_number || "");
                            customerOption.attr("data-sunat-document-type", result.data.sunat_document_type || "");
                            customerOption.data("data", result.data);
                            $("select#customer_id").append(customerOption);
                            $("select#customer_id")
                                .val(result.data.id)
                                .trigger("change");
                            window.hideBootstrapModal($("div.contact_modal"));
                            update_shipping_address(result.data);
                            toastr.success(result.msg);
                        } else {
                            toastr.error(result.msg);
                        }
                    },
                    error: function (xhr) {
                        pos_ajax_error(xhr, "No se pudo crear el cliente.");
                    },
                });
            },
        });
    $(".contact_modal").on("hidden.bs.modal", function () {
        $("form#quick_add_contact")
            .find('button[type="submit"]')
            .removeAttr("disabled");
        $("form#quick_add_contact")[0].reset();
    });

    //Updates for add sell
    $(
        "select#discount_type, input#discount_amount, input#shipping_charges, \
        input#rp_redeemed_amount"
    ).change(function () {
        pos_total_row();
    });
    $("select#tax_rate_id").change(function () {
        var tax_rate = $(this).find(":selected").data("rate");
        __write_number($("input#tax_calculation_amount"), tax_rate);
        pos_total_row();
    });
    //Datetime picker
    if (
        $("#transaction_date").length > 0 &&
        $("#transaction_date").is("input")
    ) {
        $("#transaction_date").datetimepicker({
            format: moment_date_format + " " + moment_time_format,
            ignoreReadonly: true,
        });
    }

    //Direct sell submit
    sell_form = $("form#add_sell_form");
    if ($("form#edit_sell_form").length) {
        sell_form = $("form#edit_sell_form");
        pos_total_row();
    }
    sell_form_validator = sell_form.validate();

    $("button#submit-sell, button#save-and-print").click(function (e) {
        //Check if product is present or not.
        if ($("table#pos_table tbody").find(".product_row, .service_row").length <= 0) {
            toastr.warning(LANG.no_products_added);
            return false;
        }

        var is_msp_valid = true;
        //Validate minimum selling price if hidden
        $(".pos_unit_price_inc_tax").each(function () {
            if (!$(this).is(":visible") && $(this).data("rule-min-value")) {
                var val = __read_number($(this));
                var error_msg_td = $(this)
                    .closest("tr")
                    .find(".pos_line_total_text")
                    .closest("td");
                if (val > $(this).data("rule-min-value")) {
                    is_msp_valid = false;
                    error_msg_td.append(
                        '<label class="error">' +
                            $(this).data("msg-min-value") +
                            "</label>"
                    );
                } else {
                    error_msg_td.find("label.error").remove();
                }
            }
        });

        if (!is_msp_valid) {
            return false;
        }

        if ($(this).attr("id") == "save-and-print") {
            $("#is_save_and_print").val(1);
        } else {
            $("#is_save_and_print").val(0);
        }

        if ($("#reward_point_enabled").length) {
            var validate_rp = isValidatRewardPoint();
            if (!validate_rp["is_valid"]) {
                toastr.error(validate_rp["msg"]);
                return false;
            }
        }

        if (sell_form.valid()) {
            window.onbeforeunload = null;
            $(this).attr("disabled", true);
            sell_form.submit();
        }
    });

    var catalog = document.getElementById("product_list_body");
    function loadInitialCatalog() {
        get_product_suggestion_list(
            $("#product_category").val(), $("#product_brand").val(), $("#location_id").val(),
            null, $("#is_enabled_stock").val(), $("#repair_model_id").val()
        );
    }
    if (catalog && catalog.dataset.catalog === "desktop") {
        window.matchMedia("(min-width: 992px)").addEventListener("change", function (event) {
            if (event.matches) {
                $("#suggestion_page").val(1);
                loadInitialCatalog();
            }
        });
    }
    loadInitialCatalog();
    $(
        "select#product_category, select#product_brand, select#select_location_id"
    ).on("change", function (e) {
        $("input#suggestion_page").val(1);
        var location_id = $("input#location_id").val();
        if (location_id !== "" && location_id !== undefined && location_id !== null) {
            get_product_suggestion_list(
                $("select#product_category").val(),
                $("select#product_brand").val(),
                $("input#location_id").val(),
                null
            );
        }

        get_featured_products();
    });

    $(document).on("click", "div.product_box", function () {
        //Check if location is not set then show error message.
        if ($("input#location_id").val() == "") {
            toastr.warning(LANG.select_location);
        } else {
            pos_product_row($(this).data("variation_id"));
        }
    });

    $(document).on("shown.bs.modal", ".row_description_modal", function () {
        $(this).find("textarea").first().focus();
    });

    //Press enter on search product to jump into last quantty and vice-versa
    $("#search_product").keydown(function (e) {
        var key = e.which;
        if (key == 9) {
            // the tab key code
            e.preventDefault();
            if ($("#pos_table tbody tr").length > 0) {
                $("#pos_table tbody tr:last")
                    .find("input.pos_quantity")
                    .focus()
                    .select();
            }
        }
    });
    $("#pos_table").on("keypress", "input.pos_quantity", function (e) {
        var key = e.which;
        if (key == 13) {
            // the enter key code
            $("#search_product").focus();
        }
    });

    $("#exchange_rate").change(function () {
        var curr_exchange_rate = 1;
        if ($(this).val()) {
            curr_exchange_rate = __read_number($(this));
        }
        var total_payable = __read_number($("input#final_total_input"));
        var shown_total = total_payable * curr_exchange_rate;
        $("span#total_payable").text(
            __currency_trans_from_en(shown_total, false)
        );
    });

    $("select#price_group").change(function () {
        pos_update_price_group($(this));
    });

    //Quick add product
    $(document).on("click", "button.pos_add_quick_product", function () {
        var url = $(this).data("href");
        var container = $(this).data("container");
        $.ajax({
            url: url + "?product_for=pos",
            dataType: "html",
            success: function (result) {
                window.showBootstrapModal($(container).html(result));
                $(".os_exp_date").datepicker({
                    autoclose: true,
                    format: "dd-mm-yyyy",
                    clearBtn: true,
                });
            },
            error: function (xhr) {
                pos_ajax_error(xhr, "No se pudo abrir el formulario del producto.");
            },
        });
    });

    $(document).on(
        "change",
        "form#quick_add_product_form input#single_dpp",
        function () {
            var unit_price = __read_number($(this));
            $("table#quick_product_opening_stock_table tbody tr").each(
                function () {
                    var input = $(this).find("input.unit_price");
                    __write_number(input, unit_price);
                    input.change();
                }
            );
        }
    );

    $(document).on("quickProductAdded", function (e) {
        //Check if location is not set then show error message.
        if ($("input#location_id").val() == "") {
            toastr.warning(LANG.select_location);
        } else {
            pos_product_row(e.variation.id);
        }
    });

    $("div.view_modal").on("show.bs.modal", function () {
        __currency_convert_recursively($(this));
    });

    $("table#pos_table").on("change", "select.sub_unit", function () {
        var tr = $(this).closest("tr");
        var base_unit_selling_price = tr
            .find("input.hidden_base_unit_sell_price")
            .val();

        var selected_option = $(this).find(":selected");

        var multiplier = parseFloat(selected_option.data("multiplier"));

        var allow_decimal = parseInt(selected_option.data("allow_decimal"));

        tr.find("input.base_unit_multiplier").val(multiplier);

        var unit_sp = base_unit_selling_price * multiplier;

        var sp_element = tr.find("input.pos_unit_price");
        __write_number(sp_element, unit_sp);

        sp_element.change();

        var qty_element = tr.find("input.pos_quantity");
        var base_max_avlbl = qty_element.data("qty_available");
        var error_msg_line = "pos_max_qty_error";

        if (tr.find("select.lot_number").length > 0) {
            var lot_select = tr.find("select.lot_number");
            if (lot_select.val()) {
                base_max_avlbl = lot_select
                    .find(":selected")
                    .data("qty_available");
                error_msg_line = "lot_max_qty_error";
            }
        }

        qty_element.attr("data-decimal", allow_decimal);
        var abs_digit = true;
        if (allow_decimal) {
            abs_digit = false;
        }
        qty_element.rules("add", {
            abs_digit: abs_digit,
        });

        if (base_max_avlbl) {
            var max_avlbl = parseFloat(base_max_avlbl) / multiplier;
            var formated_max_avlbl = __number_f(max_avlbl);
            var unit_name = selected_option.data("unit_name");
            var max_err_msg = __translate(error_msg_line, {
                max_val: formated_max_avlbl,
                unit_name: unit_name,
            });
            qty_element.attr("data-rule-max-value", max_avlbl);
            qty_element.attr("data-msg-max-value", max_err_msg);
            qty_element.rules("add", {
                "max-value": max_avlbl,
                messages: {
                    "max-value": max_err_msg,
                },
            });
            qty_element.trigger("change");
        }
        adjustComboQty(tr);
    });

    //Confirmation before page load.
    window.onbeforeunload = function () {
        if ($("form#edit_pos_sell_form").length == 0) {
            if ($("table#pos_table tbody tr").length > 0) {
                return LANG.sure;
            } else {
                return null;
            }
        }
    };
    $(window).resize(function () {
        var win_height = $(window).height();
        div_height = __calculate_amount("percentage", 63, win_height);
        $("div.pos_product_div").css("min-height", div_height + "px");
        $("div.pos_product_div").css("max-height", div_height + "px");
    });

    // Alto de la lista en celular: la función está en pos_form_actions.blade.php
    // (se ejecuta antes del primer dibujo); aquí solo se recalcula.
    function fitPosProductList() {
        if (typeof window.fitPosProductList === "function") window.fitPosProductList();
    }
    var fitTimer = null;
    function scheduleFit() {
        clearTimeout(fitTimer);
        fitTimer = setTimeout(fitPosProductList, 60);
    }
    $(window).on("resize orientationchange load", scheduleFit);
    if (window.ResizeObserver) {
        ["pos-form-actions", "pos-header"].forEach(function (cls) {
            var el = document.querySelector("." + cls);
            if (el) new ResizeObserver(scheduleFit).observe(el);
        });
    }
    scheduleFit();

    var onScanAssetsPromise = null;

    function ensureOnScanAssets() {
        if (typeof window.onScan !== "undefined") {
            return Promise.resolve(window.onScan);
        }

        if (
            typeof window.FRONTEND_ASSETS === "undefined" ||
            typeof window.loadFrontendScriptOnce !== "function"
        ) {
            return Promise.reject(new Error("onScan asset loader is not available"));
        }

        if (!onScanAssetsPromise) {
            onScanAssetsPromise = window
                .loadFrontendScriptOnce(
                    window.FRONTEND_ASSETS.onscanJs,
                    "onscan-js"
                )
                .then(function () {
                    if (typeof window.onScan === "undefined") {
                        throw new Error("onScan was not initialized");
                    }

                    return window.onScan;
                })
                .catch(function (error) {
                    onScanAssetsPromise = null;
                    throw error;
                });
        }

        return onScanAssetsPromise;
    }

    //Used for weighing scale barcode
    $("#weighing_scale_modal").on("shown.bs.modal", function (e) {
        ensureOnScanAssets()
            .then(function (onScan) {
                if (!$("#weighing_scale_modal").is(":visible")) {
                    return;
                }

                //Attach the scan event only while the modal is open.
                onScan.attachTo(document, {
                    suffixKeyCodes: [13], // enter-key expected at the end of a scan
                    reactToPaste: true, // Compatibility to built-in scanners in paste-mode (as opposed to keyboard-mode)
                    onScan: function (sCode, iQty) {
                        console.log("Scanned: " + iQty + "x " + sCode);
                        $("input#weighing_scale_barcode").val(sCode);
                        $("button#weighing_scale_submit").trigger("click");
                    },
                    onScanError: function (oDebug) {
                        console.log(oDebug);
                    },
                    minLength: 2,
                    // onKeyDetect: function(iKeyCode){ // output all potentially relevant key events - great for debugging!
                    //     console.log('Pressed: ' + iKeyCode);
                    // }
                });

                $("input#weighing_scale_barcode").focus();
            })
            .catch(function (error) {
                console.error("Unable to enable weighing scale scanner", error);
                $("input#weighing_scale_barcode").focus();
            });
    });

    $("#weighing_scale_modal").on("hide.bs.modal", function (e) {
        //Detach from the document once modal is closed.
        if (typeof window.onScan !== "undefined") {
            window.onScan.detachFrom(document);
        }
    });

    $("button#weighing_scale_submit").click(function () {
        var price_group = "";
        if ($("#price_group").length > 0) {
            price_group = $("#price_group").val();
        }

        if ($("#weighing_scale_barcode").val().length > 0) {
            pos_product_row(null, null, $("#weighing_scale_barcode").val());
            window.hideBootstrapModal($("#weighing_scale_modal"));
            $("input#weighing_scale_barcode").val("");
        } else {
            $("input#weighing_scale_barcode").focus();
        }
    });

    $("#show_featured_products").click(function () {
        if (!$("#featured_products_box").is(":visible")) {
            $("#featured_products_box").fadeIn();
        } else {
            $("#featured_products_box").fadeOut();
        }
    });
    validate_discount_field();
    set_payment_type_dropdown();
});

function set_payment_type_dropdown() {
    var payment_settings = $("#location_id").data("default_payment_accounts");
    payment_settings = payment_settings ? payment_settings : [];
    var enabled_payment_types = [];
    if (!payment_settings.yape_plin) enabled_payment_types.push("yape_plin");
    for (var key in payment_settings) {
        if (payment_settings[key] && payment_settings[key]["is_enabled"]) {
            enabled_payment_types.push(key);
        }
    }
    var hasSettings = Object.keys(payment_settings).length > 0;
    $("select.payment_types_dropdown").each(function () {
        var select = $(this);
        select.find("option").each(function () {
            //skip if advance
            if ($(this).val() && $(this).val() != "advance") {
                var allowed = !hasSettings || enabled_payment_types.includes(this.value) ||
                    this.value === this.parentElement.dataset.savedMethod;
                $(this).toggleClass("d-none", !allowed).prop("disabled", !allowed);
            }
        });
        if (!this.disabled && !select.val()) {
            select.val(select.find("option:enabled").first().val()).trigger("change");
        }
    });
    $(".pos-express-finalize[data-pay_method='cash'], .pos-express-finalize[data-pay_method='card']").each(function () {
        this.disabled = hasSettings && !enabled_payment_types.includes(this.dataset.pay_method);
    });
}

function get_featured_products() {
    var location_id = $("#location_id").val();
    if (location_id && $("#featured_products_box").length > 0) {
        $.ajax({
            method: "GET",
            url: base_path + "/sells/pos/get-featured-products/" + location_id,
            dataType: "html",
            success: function (result) {
                if (result) {
                    $("#feature_product_div").removeClass("d-none");
                    $("#featured_products_box").html(result);
                } else {
                    $("#feature_product_div").addClass("d-none");
                    $("#featured_products_box").html("");
                }
            },
            error: function () {
                $("#feature_product_div").addClass("d-none");
                $("#featured_products_box").html("");
            },
        });
    } else {
        $("#feature_product_div").addClass("d-none");
        $("#featured_products_box").html("");
    }
}

function get_product_suggestion_list(
    category_id,
    brand_id,
    location_id,
    url = null,
    is_enabled_stock = null,
    repair_model_id = null
) {
    var list = document.getElementById("product_list_body");
    if (!list || list.dataset.catalog === "off" ||
        (list.dataset.catalog === "desktop" && !window.matchMedia("(min-width: 992px)").matches)) {
        return false;
    }
    var page = $("input#suggestion_page").val();
    var filters = {
        category_id: category_id, brand_id: brand_id, location_id: location_id,
        page: page, is_enabled_stock: is_enabled_stock, repair_model_id: repair_model_id
    };
    var initial = list.initialCatalog;
    if (initial && !initial.claimed && !url && Object.keys(filters).every(function (key) {
        return initial.params.get(key) === String(filters[key] ?? "");
    })) {
        initial.claimed = true;
        initial.ready.then(function (loaded) {
            if (list.initialCatalog !== initial) return;
            list.initialCatalog = null;
            if (!loaded) pos_ajax_error({}, "No se pudo cargar la lista de productos.");
        });
        return;
    }
    list.initialCatalog = null;
    if (url == null) {
        url = base_path + "/sells/pos/get-product-suggestion";
    }
    $("#suggestion_page_loader").fadeIn(700);
    if (page == 1) {
        $("div#product_list_body").html("");
    }
    if ($("div#product_list_body").find("input#no_products_found").length > 0) {
        $("#suggestion_page_loader").fadeOut(700);
        return false;
    }
    $.ajax({
        method: "GET",
        url: url,
        data: filters,
        dataType: "html",
        success: function (result) {
            $("div#product_list_body").append(result);
        },
        error: function (xhr) {
            pos_ajax_error(xhr, "No se pudo cargar la lista de productos.");
        },
        complete: function () {
            $("#suggestion_page_loader").fadeOut(700);
        },
    });
}

//Get recent transactions
function get_recent_transactions(status, element_obj) {
    if (element_obj.length == 0) {
        return false;
    }
    var transaction_sub_type = $("#transaction_sub_type").val();
    $.ajax({
        method: "GET",
        url: base_path + "/sells/pos/get-recent-transactions",
        data: { status: status, transaction_sub_type: transaction_sub_type },
        dataType: "html",
        success: function (result) {
            element_obj.html(result);
            __currency_convert_recursively(element_obj);
        },
        error: function (xhr) {
            element_obj.html('<p class="text-danger small mb-0">No se pudieron cargar las transacciones recientes.</p>');
            pos_ajax_error(xhr, "No se pudieron cargar las transacciones recientes.");
        },
    });
}

window.CameraScanHandlers = window.CameraScanHandlers || {};

function incrementScannedPosProduct(product) {
    var quantityInput = null;

    $('#pos_table tbody tr').each(function() {
        var row = $(this);
        var sameVariation = String(row.find('.row_variation_id').val()) === String(product.variation_id);
        var hasSerialNumber = row.find('.enable_sr_no').val() === '1';
        var hasModifiers = row.find('input.modifiers_exist').length > 0;

        if (sameVariation && !hasSerialNumber && !hasModifiers && !quantityInput) {
            quantityInput = row.find('.pos_quantity').first();
        }
    });

    if (!quantityInput || !quantityInput.length) return null;

    var currentQuantity = __read_number(quantityInput) || 0;
    var canOversell = $('input#is_overselling_allowed').length > 0;
    var available = Number(product.qty_available);
    var maximum = product.enable_stock == 1 && !canOversell && Number.isFinite(available)
        ? available
        : null;
    var nextQuantity = window.CameraScanQuantity.next(currentQuantity, maximum);

    if (nextQuantity === null) {
        throw new Error((product.name || product.sub_sku || '') + ': ' + LANG.out_of_stock);
    }

    __write_number(quantityInput, nextQuantity);
    quantityInput.trigger('change');
    quantityInput.closest('tr').addClass('camera-scan-row-highlight');
    setTimeout(function() {
        quantityInput.closest('tr').removeClass('camera-scan-row-highlight');
    }, 700);

    return nextQuantity;
}

window.CameraScanHandlers.pos = function(context) {
    var code = String(context.code || '').trim();
    var locationId = $('input#location_id').val() || $('#select_location_id').val();
    var priceGroup = $('#price_group').length ? $('#price_group').val() : '';

    if (!locationId) {
        return Promise.reject(new Error(LANG.select_location || 'Selecciona una ubicación.'));
    }

    return new Promise(function(resolve, reject) {
        $.getJSON('/products/list', {
            term: code,
            location_id: locationId,
            price_group: priceGroup,
            not_for_selling: 0,
            search_fields: ['sku', 'sub_sku'],
        })
            .done(function(products) {
                if (context.isActive && !context.isActive()) {
                    resolve();
                    return;
                }
                var product = window.BarcodeSku.match(products, code);
                if (!product) {
                    reject(new Error('No se encontró una coincidencia única para el SKU: ' + code));
                    return;
                }

                var canOversell = $('input#is_overselling_allowed').length > 0;
                if (product.enable_stock == 1 && product.qty_available <= 0 && !canOversell) {
                    reject(new Error((product.name || code) + ': ' + LANG.out_of_stock));
                    return;
                }

                try {
                    var quantity = incrementScannedPosProduct(product);
                    if (quantity !== null) {
                        resolve({
                            keepOpen: true,
                            message: (product.name || product.sub_sku || code) + ' · cantidad: ' + quantity,
                        });
                        return;
                    }
                } catch (error) {
                    reject(error);
                    return;
                }

                var rowRequest = pos_product_row(product.variation_id, product.purchase_line_id || null);
                var success = function(result) {
                    if (result && result.success === false) {
                        reject(new Error(result.msg || 'No se pudo agregar el producto.'));
                        return;
                    }
                    resolve({
                        keepOpen: true,
                        message: 'Agregado: ' + (product.name || product.sub_sku || code) + ' · cantidad: 1',
                    });
                };

                if (rowRequest && typeof rowRequest.done === 'function') {
                    rowRequest.done(success).fail(function() {
                        reject(new Error('No se pudo agregar el producto a la venta.'));
                    });
                } else {
                    success();
                }
            })
            .fail(function() {
                reject(new Error('No se pudo consultar el producto escaneado.'));
            });
    });
};

//variation_id is null when weighing_scale_barcode is used.
function pos_product_row(
    variation_id = null,
    purchase_line_id = null,
    weighing_scale_barcode = null,
    quantity = 1
) {
    //Get item addition method
    var item_addtn_method = 0;
    var add_via_ajax = true;

    if (variation_id != null && $("#item_addition_method").length) {
        item_addtn_method = $("#item_addition_method").val();
    }

    if (item_addtn_method == 0) {
        add_via_ajax = true;
    } else {
        var is_added = false;

        //Search for variation id in each row of pos table
        $("#pos_table tbody")
            .find("tr")
            .each(function () {
                var row_v_id = $(this).find(".row_variation_id").val();
                var enable_sr_no = $(this).find(".enable_sr_no").val();
                var modifiers_exist = false;
                if ($(this).find("input.modifiers_exist").length > 0) {
                    modifiers_exist = true;
                }

                if (
                    row_v_id == variation_id &&
                    enable_sr_no !== "1" &&
                    !modifiers_exist &&
                    !is_added
                ) {
                    add_via_ajax = false;
                    is_added = true;

                    //Increment product quantity
                    qty_element = $(this).find(".pos_quantity");
                    var qty = __read_number(qty_element);
                    __write_number(qty_element, qty + 1);
                    qty_element.change();

                    round_row_to_iraqi_dinnar($(this));

                    $("input#search_product").focus().select();
                }
            });
    }

    if (add_via_ajax) {
        var product_row = $("input#product_row_count").val();
        var location_id = $("input#location_id").val();
        var customer_id = $("select#customer_id").val();
        var is_direct_sell = false;
        if (
            $('input[name="is_direct_sale"]').length > 0 &&
            $('input[name="is_direct_sale"]').val() == 1
        ) {
            is_direct_sell = true;
        }

        var is_sales_order =
            $("#sale_type").length && $("#sale_type").val() == "sales_order"
                ? true
                : false;

        var price_group = "";
        if ($("#price_group").length > 0) {
            price_group = parseInt($("#price_group").val());
        }

        //If default price group present
        if ($("#default_price_group").length > 0 && price_group === "") {
            price_group = $("#default_price_group").val();
        }

        //If types of service selected give more priority
        if (
            $("#types_of_service_price_group").length > 0 &&
            $("#types_of_service_price_group").val()
        ) {
            price_group = $("#types_of_service_price_group").val();
        }

        return $.ajax({
            method: "GET",
            url:
                "/sells/pos/get_product_row/" +
                variation_id +
                "/" +
                location_id,
            async: true,
            data: {
                product_row: product_row,
                customer_id: customer_id,
                is_direct_sell: is_direct_sell,
                price_group: price_group,
                purchase_line_id: purchase_line_id,
                weighing_scale_barcode: weighing_scale_barcode,
                quantity: quantity,
                is_sales_order: is_sales_order,
            },
            dataType: "json",
            success: function (result) {
                if (result.success) {
                    $("table#pos_table tbody")
                        .append(result.html_content)
                        .find("input.pos_quantity");
                    //increment row count
                    $("input#product_row_count").val(parseInt(product_row) + 1);
                    var this_row = $("table#pos_table tbody").find("tr").last();
                    pos_each_row(this_row);

                    //For initial discount if present
                    var line_total = __read_number(
                        this_row.find("input.pos_line_total")
                    );
                    this_row.find("span.pos_line_total_text").text(line_total);

                    pos_total_row();

                    //Check if multipler is present then multiply it when a new row is added.
                    if (__getUnitMultiplier(this_row) > 1) {
                        this_row.find("select.sub_unit").trigger("change");
                    }

                    if (result.enable_sr_no == "1") {
                        var new_row = $("table#pos_table tbody")
                            .find("tr")
                            .last();
                        window.showBootstrapModal(
                            new_row.find(".row_edit_product_price_model")
                        );
                    }

                    round_row_to_iraqi_dinnar(this_row);
                    __currency_convert_recursively(this_row);

                    $("input#search_product").focus().select();

                    //Used in restaurant module
                    if (result.html_modifier) {
                        $("table#pos_table tbody")
                            .find("tr")
                            .last()
                            .find("td:first")
                            .append(result.html_modifier);
                    }

                    //scroll bottom of items list
                    $(".pos_product_div").animate(
                        {
                            scrollTop:
                                $(".pos_product_div").prop("scrollHeight"),
                        },
                        1000
                    );
                } else {
                    toastr.error(result.msg);
                    $("input#search_product").focus().select();
                }
            },
            error: function (xhr) {
                pos_ajax_error(xhr, "No se pudo agregar el producto a la venta.");
                $("input#search_product").focus().select();
            },
        });
    }

    return $.Deferred().resolve({ success: true }).promise();
}

// Fetch prices before applying them so a failed request leaves the cart intact.
var pos_price_group_revision = 0;
async function pos_update_price_group(selector) {
    var revision = ++pos_price_group_revision;
    var previous_group = $("input#hidden_price_group").val();
    var selected_group = selector.val();
    var effective_group = $("#types_of_service_price_group").val() || selected_group || 0;
    var rows = $("#pos_table tbody tr").toArray().filter(function (row) {
        return $(row).find("input.pos_unit_price").length > 0;
    });

    try {
        var prices = await Promise.all(rows.map(async function (row, index) {
            var current = $(row);
            var result = await $.ajax({
                method: "GET",
                url: "/sells/pos/get_product_row/" + current.find(".row_variation_id").val()
                    + "/" + $("#location_id").val(),
                dataType: "json",
                data: {
                    product_row: index,
                    customer_id: $("#customer_id").val(),
                    price_group: effective_group,
                    quantity: __read_number(current.find("input.pos_quantity")),
                    is_direct_sell: $('input[name="is_direct_sale"]').val() == 1,
                    is_sales_order: $("#sale_type").val() === "sales_order",
                },
            });
            if (!result.success || result.base_unit_price == null
                || !Number.isFinite(Number(result.base_unit_price))) {
                throw new Error(result.msg || LANG.something_went_wrong);
            }
            return Number(result.base_unit_price);
        }));

        if (revision !== pos_price_group_revision) return;
        rows.forEach(function (row, index) {
            if (!document.documentElement.contains(row)) return;
            var current = $(row);
            var price = prices[index] * __getUnitMultiplier(current);
            current.find("input.hidden_base_unit_sell_price").val(prices[index]);
            var input = current.find("input.pos_unit_price");
            if (input.attr("data-rule-min-value") !== undefined) {
                input.attr("data-rule-min-value", price).data("ruleMinValue", price);
            }
            __write_number(input, price);
            input.trigger("change");
        });
        $("input#hidden_price_group").val(selected_group);
    } catch (error) {
        if (revision !== pos_price_group_revision) return;
        selector.val(previous_group).trigger("change.select2");
        toastr.error(error.message || LANG.something_went_wrong);
    }
}

//Update values for each row
function pos_each_row(row_obj) {
    var unit_price = __read_number(row_obj.find("input.pos_unit_price"));

    var discounted_unit_price = calculate_discounted_unit_price(row_obj);
    var tax_rate = row_obj.find("select.tax_id").find(":selected").data("rate");

    var unit_price_inc_tax =
        discounted_unit_price +
        __calculate_amount("percentage", tax_rate, discounted_unit_price);
    __write_number(
        row_obj.find("input.pos_unit_price_inc_tax"),
        unit_price_inc_tax
    );

    var discount = __read_number(row_obj.find("input.row_discount_amount"));

    if (discount > 0) {
        var qty = __read_number(row_obj.find("input.pos_quantity"));
        var line_total = qty * unit_price_inc_tax;
        __write_number(row_obj.find("input.pos_line_total"), line_total);
    }

    //var unit_price_inc_tax = __read_number(row_obj.find('input.pos_unit_price_inc_tax'));

    __write_number(
        row_obj.find("input.item_tax"),
        unit_price_inc_tax - discounted_unit_price
    );
}

function pos_total_row() {
    var total_quantity = 0;
    var price_total = get_subtotal();
    $("table#pos_table tbody tr").each(function () {
        total_quantity =
            total_quantity + __read_number($(this).find("input.pos_quantity"));
    });

    //updating shipping charges
    $("span#shipping_charges_amount").text(
        __currency_trans_from_en(
            __read_number($("input#shipping_charges_modal")),
            false
        )
    );

    $("span.total_quantity").each(function () {
        $(this).html(__number_f(total_quantity));
    });

    //$('span.unit_price_total').html(unit_price_total);
    $("span.price_total").html(__currency_trans_from_en(price_total, false));
    calculate_billing_details(price_total);
}

function get_subtotal() {
    var price_total = 0;

    $("table#pos_table tbody tr").each(function () {
        price_total =
            price_total + __read_number($(this).find("input.pos_line_total"));
    });

    //Go through the modifier prices.
    $("input.modifiers_price").each(function () {
        var modifier_price = __read_number($(this));
        var modifier_quantity = $(this)
            .closest(".product_modifier")
            .find(".modifiers_quantity")
            .val();
        var modifier_subtotal = modifier_price * modifier_quantity;
        price_total = price_total + modifier_subtotal;
    });

    return price_total;
}

function calculate_billing_details(price_total) {
    var discount = pos_discount(price_total);
    if ($("#reward_point_enabled").length) {
        total_customer_reward = $("#rp_redeemed_amount").val();
        discount = parseFloat(discount) + parseFloat(total_customer_reward);

        if ($('input[name="is_direct_sale"]').length <= 0) {
            $("span#total_discount").text(
                __currency_trans_from_en(discount, false)
            );
        }
    }

    var order_tax = pos_order_tax(price_total, discount);

    //Add shipping charges.
    var shipping_charges = __read_number($("input#shipping_charges"));

    //Add packaging charge
    var packing_charge = 0;
    if (
        $("#types_of_service_id").length > 0 &&
        $("#types_of_service_id").val()
    ) {
        packing_charge = __calculate_amount(
            $("#packing_charge_type").val(),
            __read_number($("input#packing_charge")),
            price_total
        );

        $("#packing_charge_text").text(
            __currency_trans_from_en(packing_charge, false)
        );
    }

    var total_payable =
        price_total + order_tax - discount + shipping_charges + packing_charge;

    var rounding_multiple = $("#amount_rounding_method").val()
        ? parseFloat($("#amount_rounding_method").val())
        : 0;
    var round_off_data = __round(total_payable, rounding_multiple);
    var total_payable_rounded = round_off_data.number;

    var round_off_amount = round_off_data.diff;
    if (round_off_amount != 0) {
        $("span#round_off_text").text(
            __currency_trans_from_en(round_off_amount, false)
        );
    } else {
        $("span#round_off_text").text(0);
    }
    $("input#round_off_amount").val(round_off_amount);

    __write_number($("input#final_total_input"), total_payable_rounded);
    var curr_exchange_rate = 1;
    if ($("#exchange_rate").length > 0 && $("#exchange_rate").val()) {
        curr_exchange_rate = __read_number($("#exchange_rate"));
    }
    var shown_total = total_payable_rounded * curr_exchange_rate;
    $("span#total_payable").text(__currency_trans_from_en(shown_total, false));

    $("span.total_payable_span").text(
        __currency_trans_from_en(total_payable_rounded, true)
    );

    //Check if edit form then don't update price.
    if (
        $("form#edit_pos_sell_form").length == 0 &&
        $("form#edit_sell_form").length == 0
    ) {
        __write_number($(".payment-amount").first(), total_payable_rounded);
    }

    $(document).trigger("invoice_total_calculated");

    calculate_balance_due();
}

function pos_discount(total_amount) {
    var calculation_type = $("#discount_type").val();
    var calculation_amount = __read_number($("#discount_amount"));

    var discount = __calculate_amount(
        calculation_type,
        calculation_amount,
        total_amount
    );

    $("span#total_discount").text(__currency_trans_from_en(discount, false));

    return discount;
}

function pos_order_tax(price_total, discount) {
    var tax_rate_id = $("#tax_rate_id").val();
    var calculation_type = "percentage";
    var calculation_amount = __read_number($("#tax_calculation_amount"));
    var total_amount = price_total - discount;

    if (tax_rate_id) {
        var order_tax = __calculate_amount(
            calculation_type,
            calculation_amount,
            total_amount
        );
    } else {
        var order_tax = 0;
    }

    $("span#order_tax").text(__currency_trans_from_en(order_tax, false));

    return order_tax;
}

function calculate_balance_due() {
    var total_payable = __read_number($("#final_total_input"));
    var total_paying = 0;
    $("#payment_rows_div")
        .find(".payment-amount")
        .each(function () {
            if (parseFloat($(this).val())) {
                total_paying += __read_number($(this));
            }
        });
    var bal_due = total_payable - total_paying;
    var change_return = 0;

    //change_return
    if (bal_due < 0 || Math.abs(bal_due) < 0.05) {
        __write_number($("input#change_return"), bal_due * -1);
        $("span.change_return_span").text(
            __currency_trans_from_en(bal_due * -1, true)
        );
        change_return = bal_due * -1;
        bal_due = 0;
    } else {
        __write_number($("input#change_return"), 0);
        $("span.change_return_span").text(__currency_trans_from_en(0, true));
        change_return = 0;
    }

    __write_number($("input#total_paying_input"), total_paying);
    $("span.total_paying").text(__currency_trans_from_en(total_paying, true));

    __write_number($("input#in_balance_due"), bal_due);
    $("span.balance_due").text(__currency_trans_from_en(bal_due, true));

    __highlight(bal_due * -1, $("span.balance_due"));
    __highlight(change_return * -1, $("span.change_return_span"));
}

function isValidPosForm() {
    flag = true;
    $("span.error").remove();

    if ($("select#customer_id").val() == null) {
        flag = false;
        error = '<span class="error">' + LANG.required + "</span>";
        $(error).insertAfter($("select#customer_id").parent("div"));
    }

    if ($("tr.product_row, tr.service_row").length == 0) {
        flag = false;
        error = '<span class="error">' + LANG.no_products + "</span>";
        $(error).insertAfter($("input#search_product").parent("div"));
    }

    return flag;
}

function reset_pos_form() {
    try {
        //If on edit page then redirect to Add POS page
        if ($("form#edit_pos_sell_form").length > 0) {
            setTimeout(function () {
                window.location = $("input#pos_redirect_url").val();
            }, 4000);
            return true;
        }

        //reset all repair defects tags
        if ($("#repair_defects").length > 0) {
            const repairDefectsInput = document.querySelector("#repair_defects");

            if (repairDefectsInput.__tagify) {
                repairDefectsInput.__tagify.removeAllTags();
            }
        }

        if (pos_form_obj[0]) {
            pos_form_obj[0].reset();
        }
        // Verificar si sell_form existe antes de usarlo
        if (typeof sell_form !== "undefined" && sell_form[0]) {
            sell_form[0].reset();
        }
        set_default_customer();
        set_location();

        $("tr.product_row, tr.service_row").remove();
        $(
            "span.total_quantity, span.price_total, span#total_discount, span#order_tax, span#total_payable, span#shipping_charges_amount"
        ).text(0);
        $(
            "span.total_payable_span",
            "span.total_paying",
            "span.balance_due"
        ).text(0);

        $("#modal_payment")
            .find(".remove_payment_row")
            .each(function () {
                $(this).closest(".payment_row").remove();
            });

        if ($("#is_credit_sale").length) {
            $("#is_credit_sale").val(0);
        }

        //Reset discount
        __write_number(
            $("input#discount_amount"),
            $("input#discount_amount").data("default")
        );
        $("input#discount_type").val($("input#discount_type").data("default"));

        //Reset tax rate
        $("input#tax_rate_id").val($("input#tax_rate_id").data("default"));
        __write_number(
            $("input#tax_calculation_amount"),
            $("input#tax_calculation_amount").data("default")
        );

        $("select.payment_types_dropdown").val("cash").trigger("change");
        set_payment_type_dropdown();
        $("#price_group").trigger("change");

        //Reset shipping
        __write_number(
            $("input#shipping_charges"),
            $("input#shipping_charges").data("default")
        );
        $("input#shipping_details").val(
            $("input#shipping_details").data("default")
        );
        $(
            "input#shipping_address, input#shipping_status, input#delivered_to"
        ).val("");
        if ($("input#is_recurring").length > 0) {
            $("input#is_recurring").trigger("change");
        }
        if ($("#invoice_layout_id").length > 0) {
            $("#invoice_layout_id").trigger("change");
        }
        $("span#round_off_text").text(0);

        //repair module extra  fields reset
        if ($("#repair_device_id").length > 0) {
            $("#repair_device_id").val("").trigger("change");
        }

        if ($("#status").length > 0) {
            $("#status").val("").trigger("change");
        }
        if (
            $("#transaction_date").length > 0 &&
            $("#transaction_date").data("DateTimePicker")
        ) {
            $("#transaction_date").data("DateTimePicker").date(moment());
        }
        if ($(".paid_on").length > 0 && $(".paid_on").data("DateTimePicker")) {
            $(".paid_on").data("DateTimePicker").date(moment());
        }

        $(document).trigger("sell_form_reset");
    } catch (error) {
        console.error("Error en reset_pos_form:", error);
        // Continuar con la ejecución aunque haya un error
    }
}

// Venta a crédito solo para clientes con límite de crédito definido (> 0).
function updateCreditSaleButton(creditLimit) {
    var limit = parseFloat(creditLimit);
    $("#pos-credit-sale").toggleClass("d-none", !(limit > 0));
}

function set_default_customer() {
    updateCreditSaleButton($("#default_customer_credit_limit").val());
    var default_customer_id = $("#default_customer_id").val();
    var default_customer_name = $("#default_customer_name").val();
    var default_customer_balance = $("#default_customer_balance").val();
    var default_customer_address = $("#default_customer_address").val();
    var exists = default_customer_id
        ? $("select#customer_id option[value=" + default_customer_id + "]")
              .length
        : 0;
    if (exists == 0 && default_customer_id) {
        $("select#customer_id").append(
            $("<option>", {
                value: default_customer_id,
                text: default_customer_name,
            })
        );
    }
    $("#advance_balance_text").text(
        __currency_trans_from_en(default_customer_balance),
        true
    );
    $("#advance_balance").val(default_customer_balance);
    $("#shipping_address_modal").val(default_customer_address);
    if (default_customer_address) {
        $("#shipping_address").val(default_customer_address);
    }
    $("select#customer_id").val(default_customer_id).trigger("change");

    if ($("#default_selling_price_group").length) {
        $("#price_group").val($("#default_selling_price_group").val());
        $("#price_group").change();
    }

    //initialize tags input (tagify)
    if ($("textarea#repair_defects").length > 0 && !customer_set) {
        let suggestions = [];
        if (
            $("input#pos_repair_defects_suggestion").length > 0 &&
            $("input#pos_repair_defects_suggestion").val().length > 2
        ) {
            suggestions = JSON.parse(
                $("input#pos_repair_defects_suggestion").val()
            );
        }
        let repair_defects = document.querySelector("textarea#repair_defects");
        tagify_repair_defects =
            repair_defects.__tagify ||
            new Tagify(repair_defects, {
                whitelist: suggestions,
                maxTags: 100,
                dropdown: {
                    maxItems: 100, // <- mixumum allowed rendered suggestions
                    classname: "tags-look", // <- custom classname for this dropdown, so it could be targeted
                    enabled: 0, // <- show suggestions on focus
                    closeOnSelect: false, // <- do not hide the suggestions dropdown once an item has been selected
                },
            });
    }

    customer_set = true;
}

//Set the location and initialize printer
function set_location() {
    if ($("select#select_location_id").length == 1) {
        $("input#location_id").val($("select#select_location_id").val());
        $("input#location_id").data(
            "receipt_printer_type",
            $("select#select_location_id")
                .find(":selected")
                .data("receipt_printer_type")
        );
        $("input#location_id").data(
            "default_payment_accounts",
            $("select#select_location_id")
                .find(":selected")
                .data("default_payment_accounts")
        );

        $("input#location_id").attr(
            "data-default_price_group",
            $("select#select_location_id")
                .find(":selected")
                .data("default_price_group")
        );
    }

    if ($("input#location_id").val()) {
        $("input#search_product").prop("disabled", false).focus();
    } else {
        $("input#search_product").prop("disabled", true);
    }

    initialize_printer();
}

function initialize_printer() {
    if ($("input#location_id").data("receipt_printer_type") == "printer") {
        initializeSocket();
    }
}

// Abre el desplegable solo si Select2 ya está inicializado en ese <select>
// (evita "Cannot read properties of undefined (reading 'open')").
function pos_open_select2($el) {
    if ($el.length && $el.hasClass("select2") && $el.data("select2")) {
        $el.select2("open");
        return true;
    }
    return false;
}

$("body").on("click", "label", function (e) {
    var field_id = $(this).attr("for");
    if (field_id && pos_open_select2($("#" + field_id).first())) {
        return false;
    }
});

$("body").on("focus", "select", function (e) {
    if (pos_open_select2($(this))) {
        return false;
    }
});

function round_row_to_iraqi_dinnar(row) {
    if (iraqi_selling_price_adjustment) {
        var element = row.find("input.pos_unit_price_inc_tax");
        var unit_price = round_to_iraqi_dinnar(__read_number(element));
        __write_number(element, unit_price);
        element.change();
    }
}

function pos_print(receipt) {
    //If printer type then connect with websocket
    if (receipt.print_type == "printer") {
        var content = receipt;
        content.type = "print-receipt";

        //Check if ready or not, then print.
        if (socket != null && socket.readyState == 1) {
            socket.send(JSON.stringify(content));
        } else {
            initializeSocket();
            setTimeout(function () {
                socket.send(JSON.stringify(content));
            }, 700);
        }
    } else if (receipt.html_content != "") {
        var title = document.title;
        if (typeof receipt.print_title != "undefined") {
            document.title = receipt.print_title;
        }

        //If printer type browser then print content
        $("#receipt_section").html(receipt.html_content);
        __currency_convert_recursively($("#receipt_section"));
        __print_receipt("receipt_section");

        setTimeout(function () {
            document.title = title;
        }, 1200);
    }
}

function calculate_discounted_unit_price(row) {
    var this_unit_price = __read_number(row.find("input.pos_unit_price"));
    var row_discounted_unit_price = this_unit_price;
    var row_discount_type = row.find("select.row_discount_type").val();
    var row_discount_amount = __read_number(
        row.find("input.row_discount_amount")
    );
    if (row_discount_amount) {
        if (row_discount_type == "fixed") {
            row_discounted_unit_price = this_unit_price - row_discount_amount;
        } else {
            row_discounted_unit_price = __substract_percent(
                this_unit_price,
                row_discount_amount
            );
        }
    }

    return row_discounted_unit_price;
}

function get_unit_price_from_discounted_unit_price(row, discounted_unit_price) {
    var this_unit_price = discounted_unit_price;
    var row_discount_type = row.find("select.row_discount_type").val();
    var row_discount_amount = __read_number(
        row.find("input.row_discount_amount")
    );
    if (row_discount_amount) {
        if (row_discount_type == "fixed") {
            this_unit_price = discounted_unit_price + row_discount_amount;
        } else {
            this_unit_price = __get_principle(
                discounted_unit_price,
                row_discount_amount,
                true
            );
        }
    }

    return this_unit_price;
}

//Update quantity if line subtotal changes
$("table#pos_table tbody").on("change", "input.pos_line_total", function () {
    var subtotal = __read_number($(this));
    var tr = $(this).parents("tr");
    var quantity_element = tr.find("input.pos_quantity");
    var unit_price_inc_tax = __read_number(
        tr.find("input.pos_unit_price_inc_tax")
    );
    var quantity = subtotal / unit_price_inc_tax;
    __write_number(quantity_element, quantity);

    if (sell_form_validator) {
        sell_form_validator.element(quantity_element);
    }
    if (pos_form_validator) {
        pos_form_validator.element(quantity_element);
    }
    tr.find("span.pos_line_total_text").text(
        __currency_trans_from_en(subtotal, true)
    );

    pos_total_row();
});

$("div#product_list_body").on("scroll", function () {
    if (
        $(this).scrollTop() + $(this).innerHeight() >=
        $(this)[0].scrollHeight
    ) {
        var page = parseInt($("#suggestion_page").val());
        page += 1;
        $("#suggestion_page").val(page);
        var location_id = $("input#location_id").val();
        var category_id = $("select#product_category").val();
        var brand_id = $("select#product_brand").val();

        var is_enabled_stock = null;
        if ($("#is_enabled_stock").length) {
            is_enabled_stock = $("#is_enabled_stock").val();
        }

        var device_model_id = null;
        if ($("#repair_model_id").length) {
            device_model_id = $("#repair_model_id").val();
        }

        get_product_suggestion_list(
            category_id,
            brand_id,
            location_id,
            null,
            is_enabled_stock,
            device_model_id
        );
    }
});

$(document).on("change", "#is_recurring", function () {
    if (this.checked) {
        window.showBootstrapModal($("#recurringInvoiceModal"));
    }
});

$(document).on("shown.bs.modal", "#recurringInvoiceModal", function () {
    $("input#recur_interval").focus();
});

$(document).on("click", "#select_all_service_staff", function () {
    var val = $("#res_waiter_id").val();
    $("#pos_table tbody")
        .find("select.order_line_service_staff")
        .each(function () {
            $(this).val(val).change();
        });
});

$(document).on("click", ".print-invoice-link", function (e) {
    e.preventDefault();
    $.ajax({
        url: $(this).attr("href") + "?check_location=true",
        dataType: "json",
        success: function (result) {
            if (result.success == 1) {
                //Check if enabled or not
                if (result.receipt.is_enabled) {
                    pos_print(result.receipt);
                }
            } else {
                toastr.error(result.msg);
            }
        },
        error: function (xhr) {
            pos_ajax_error(xhr, "No se pudo cargar el comprobante para imprimir.");
        },
    });
});

function getCustomerRewardPoints() {
    if ($("#reward_point_enabled").length <= 0) {
        return false;
    }
    var is_edit =
        $("form#edit_sell_form").length || $("form#edit_pos_sell_form").length
            ? true
            : false;
    if (is_edit && !customer_set) {
        return false;
    }

    var customer_id = $("#customer_id").val();

    $.ajax({
        method: "POST",
        url: base_path + "/sells/pos/get-reward-details",
        data: {
            customer_id: customer_id,
        },
        dataType: "json",
        success: function (result) {
            $("#available_rp").text(result.points);
            $("#rp_redeemed_modal").data("max_points", result.points);
            updateRedeemedAmount();
            $("#rp_redeemed_amount").change();
        },
        error: function (xhr) {
            pos_ajax_error(xhr, "No se pudieron consultar los puntos del cliente.");
        },
    });
}

function updateRedeemedAmount(argument) {
    var points = $("#rp_redeemed_modal").val().trim();
    points = points == "" ? 0 : parseInt(points);
    var amount_per_unit_point = parseFloat(
        $("#rp_redeemed_modal").data("amount_per_unit_point")
    );
    var redeemed_amount = points * amount_per_unit_point;
    $("#rp_redeemed_amount_text").text(
        __currency_trans_from_en(redeemed_amount, true)
    );
    $("#rp_redeemed").val(points);
    $("#rp_redeemed_amount").val(redeemed_amount);
}

$(document).on("change", "select#customer_id", function () {
    var default_customer_id = $("#default_customer_id").val();
    if ($(this).val() == default_customer_id) {
        //Disable reward points for walkin customers
        if ($("#rp_redeemed_modal").length) {
            $("#rp_redeemed_modal").val("");
            $("#rp_redeemed_modal").change();
            $("#rp_redeemed_modal").attr("disabled", true);
            $("#available_rp").text("");
            updateRedeemedAmount();
            pos_total_row();
        }
    } else {
        if ($("#rp_redeemed_modal").length) {
            $("#rp_redeemed_modal").removeAttr("disabled");
        }
        getCustomerRewardPoints();
    }

    get_sales_orders();
});

$(document).on("change", "#rp_redeemed_modal", function () {
    var points = $(this).val().trim();
    points = points == "" ? 0 : parseInt(points);
    var amount_per_unit_point = parseFloat(
        $(this).data("amount_per_unit_point")
    );
    var redeemed_amount = points * amount_per_unit_point;
    $("#rp_redeemed_amount_text").text(
        __currency_trans_from_en(redeemed_amount, true)
    );
    var reward_validation = isValidatRewardPoint();
    if (!reward_validation["is_valid"]) {
        toastr.error(reward_validation["msg"]);
        $("#rp_redeemed_modal").select();
    }
});

$(document).on("change", ".direct_sell_rp_input", function () {
    updateRedeemedAmount();
    pos_total_row();
});

function isValidatRewardPoint() {
    var element = $("#rp_redeemed_modal");
    var points = element.val().trim();
    points = points == "" ? 0 : parseInt(points);

    var max_points = parseInt(element.data("max_points"));
    var is_valid = true;
    var msg = "";

    if (points == 0) {
        return {
            is_valid: is_valid,
            msg: msg,
        };
    }

    var rp_name = $("input#rp_name").val();
    if (points > max_points) {
        is_valid = false;
        msg = __translate("max_rp_reached_error", {
            max_points: max_points,
            rp_name: rp_name,
        });
    }

    var min_order_total_required = parseFloat(element.data("min_order_total"));

    var order_total = __read_number($("#final_total_input"));

    if (order_total < min_order_total_required) {
        is_valid = false;
        msg = __translate("min_order_total_error", {
            min_order: __currency_trans_from_en(min_order_total_required, true),
            rp_name: rp_name,
        });
    }

    var output = {
        is_valid: is_valid,
        msg: msg,
    };

    return output;
}

function adjustComboQty(tr) {
    if (tr.find("input.product_type").val() == "combo") {
        var qty = __read_number(tr.find("input.pos_quantity"));
        var multiplier = __getUnitMultiplier(tr);

        tr.find("input.combo_product_qty").each(function () {
            $(this).val($(this).data("unit_quantity") * qty * multiplier);
        });
    }
}

$(document).on("change", "#types_of_service_id", function () {
    var types_of_service_id = $(this).val();
    var location_id = $("#location_id").val();

    if (types_of_service_id) {
        $.ajax({
            method: "POST",
            url: base_path + "/sells/pos/get-types-of-service-details",
            data: {
                types_of_service_id: types_of_service_id,
                location_id: location_id,
            },
            dataType: "json",
            success: function (result) {
                //reset form if price group is changed
                var prev_price_group = $("#types_of_service_price_group").val();
                if (result.price_group_id) {
                    $("#types_of_service_price_group").val(
                        result.price_group_id
                    );
                    $("#price_group_text").removeClass("d-none");
                    $("#price_group_text span").text(result.price_group_name);
                } else {
                    $("#types_of_service_price_group").val("");
                    $("#price_group_text").addClass("d-none");
                    $("#price_group_text span").text("");
                }
                $("#types_of_service_id").val(types_of_service_id);
                $(".types_of_service_modal").html(result.modal_html);

                if (prev_price_group != result.price_group_id) {
                    if ($("form#edit_pos_sell_form").length > 0) {
                        $("table#pos_table tbody").html("");
                        pos_total_row();
                    } else {
                        reset_pos_form();
                    }
                } else {
                    pos_total_row();
                }

                window.showBootstrapModal($(".types_of_service_modal"));
            },
            error: function (xhr) {
                pos_ajax_error(xhr, "No se pudo cargar el tipo de servicio.");
            },
        });
    } else {
        $(".types_of_service_modal").html("");
        $("#types_of_service_price_group").val("");
        $("#price_group_text").addClass("d-none");
        $("#price_group_text span").text("");
        $("#packing_charge_text").text("");
        if ($("form#edit_pos_sell_form").length > 0) {
            $("table#pos_table tbody").html("");
            pos_total_row();
        } else {
            reset_pos_form();
        }
    }
});

$(document).on("change", "input#packing_charge", function () {
    pos_total_row();
});

$(document).on("click", ".service_modal_btn", function (e) {
    if ($("#types_of_service_id").val()) {
        window.showBootstrapModal($(".types_of_service_modal"));
    }
});

$(document).on("change", ".payment_types_dropdown", function (e) {
    var default_accounts = $("select#select_location_id").length
        ? $("select#select_location_id")
              .find(":selected")
              .data("default_payment_accounts")
        : $("#location_id").data("default_payment_accounts");
    var payment_type = $(this).val();
    var payment_row = $(this).closest(".payment_row");
    payment_row.find("[data-account-label]").each(function () {
        this.textContent = (payment_type === "bank_transfer" ? "Cuenta de destino" : this.dataset.accountLabel) + ":";
    });
    if (payment_type && payment_type != "advance") {
        var payment_account =
            default_accounts && default_accounts[payment_type]
                ? default_accounts[payment_type]
                : null;
        var default_account =
            payment_account && payment_account["account"]
                ? payment_account["account"]
                : "";
        var row_index = payment_row.find(".payment_row_index").val();

        var account_dropdown = payment_row.find("select#account_" + row_index);
        if (account_dropdown.length && default_accounts) {
            account_dropdown.val(default_account);
            account_dropdown.change();
        }
    }

    //Validate max amount and disable account if advance
    amount_element = payment_row.find(".payment-amount");
    account_dropdown = payment_row.find(".account-dropdown");
    if (payment_type == "advance") {
        max_value = $("#advance_balance").val();
        msg = $("#advance_balance").data("error-msg");
        amount_element.rules("add", {
            "max-value": max_value,
            messages: {
                "max-value": msg,
            },
        });
        if (account_dropdown) {
            account_dropdown.prop("disabled", true);
            account_dropdown.closest(".mb-3").addClass("d-none");
        }
    } else {
        amount_element.rules("remove", "max-value");
        if (account_dropdown) {
            account_dropdown.prop("disabled", false);
            account_dropdown.closest(".mb-3").removeClass("d-none");
        }
    }
});

$(document).on("show.bs.modal", "#recent_transactions_modal", function () {
    get_recent_transactions("final", $("div#tab_final"));
});
$(document).on("shown.bs.tab", 'a[href="#tab_quotation"]', function () {
    get_recent_transactions("quotation", $("div#tab_quotation"));
});
$(document).on("shown.bs.tab", 'a[href="#tab_draft"]', function () {
    get_recent_transactions("draft", $("div#tab_draft"));
});

function disable_pos_form_actions() {
    if (!window.navigator.onLine) {
        return false;
    }

    $("div.pos-processing").show();
    $("#pos-save").attr("disabled", "true");
    $("div.pos-form-actions").find("button").attr("disabled", "true");
}

function enable_pos_form_actions() {
    $("div.pos-processing").hide();
    $("#pos-save").removeAttr("disabled");
    $("div.pos-form-actions").find("button").removeAttr("disabled");
}

$(document).on("change", "#recur_interval_type", function () {
    if ($(this).val() == "months") {
        $(".subscription_repeat_on_div").removeClass("d-none");
    } else {
        $(".subscription_repeat_on_div").addClass("d-none");
    }
});

function validate_discount_field() {
    discount_element = $("#discount_amount_modal");
    discount_type_element = $("#discount_type_modal");

    if ($("#add_sell_form").length || $("#edit_sell_form").length) {
        discount_element = $("#discount_amount");
        discount_type_element = $("#discount_type");
    }
    var max_value = parseFloat(discount_element.data("max-discount"));
    if (discount_element.val() != "" && !isNaN(max_value)) {
        if (discount_type_element.val() == "fixed") {
            var subtotal = get_subtotal();
            //get max discount amount
            max_value = __calculate_amount("percentage", max_value, subtotal);
        }

        discount_element.rules("add", {
            "max-value": max_value,
            messages: {
                "max-value": discount_element.data("max-discount-error_msg"),
            },
        });
    } else {
        discount_element.rules("remove", "max-value");
    }
    discount_element.trigger("change");
}

$(document).on("change", "#discount_type_modal, #discount_type", function () {
    validate_discount_field();
});

function update_shipping_address(data) {
    if ($("#shipping_address_div").length) {
        var shipping_address = "";
        if (data.supplier_business_name) {
            shipping_address += data.supplier_business_name;
        }
        if (data.name) {
            shipping_address += ",<br>" + data.name;
        }
        if (data.text) {
            shipping_address += ",<br>" + data.text;
        }
        shipping_address += ",<br>" + data.shipping_address;
        $("#shipping_address_div").html(shipping_address);
    }
    if ($("#billing_address_div").length) {
        var address = [];
        if (data.supplier_business_name) {
            address.push(data.supplier_business_name);
        }
        if (data.name) {
            address.push("<br>" + data.name);
        }
        if (data.text) {
            address.push("<br>" + data.text);
        }
        if (data.address_line_1) {
            address.push("<br>" + data.address_line_1);
        }
        if (data.address_line_2) {
            address.push("<br>" + data.address_line_2);
        }
        if (data.city) {
            address.push("<br>" + data.city);
        }
        if (data.state) {
            address.push(data.state);
        }
        if (data.country) {
            address.push(data.country);
        }
        if (data.zip_code) {
            address.push("<br>" + data.zip_code);
        }
        var billing_address = address.join(", ");
        $("#billing_address_div").html(billing_address);
    }

    if ($("#shipping_custom_field_1").length) {
        let shipping_custom_field_1 =
            data.shipping_custom_field_details != null
                ? data.shipping_custom_field_details.shipping_custom_field_1
                : "";
        $("#shipping_custom_field_1").val(shipping_custom_field_1);
    }

    if ($("#shipping_custom_field_2").length) {
        let shipping_custom_field_2 =
            data.shipping_custom_field_details != null
                ? data.shipping_custom_field_details.shipping_custom_field_2
                : "";
        $("#shipping_custom_field_2").val(shipping_custom_field_2);
    }

    if ($("#shipping_custom_field_3").length) {
        let shipping_custom_field_3 =
            data.shipping_custom_field_details != null
                ? data.shipping_custom_field_details.shipping_custom_field_3
                : "";
        $("#shipping_custom_field_3").val(shipping_custom_field_3);
    }

    if ($("#shipping_custom_field_4").length) {
        let shipping_custom_field_4 =
            data.shipping_custom_field_details != null
                ? data.shipping_custom_field_details.shipping_custom_field_4
                : "";
        $("#shipping_custom_field_4").val(shipping_custom_field_4);
    }

    if ($("#shipping_custom_field_5").length) {
        let shipping_custom_field_5 =
            data.shipping_custom_field_details != null
                ? data.shipping_custom_field_details.shipping_custom_field_5
                : "";
        $("#shipping_custom_field_5").val(shipping_custom_field_5);
    }

    //update export fields
    if (data.is_export) {
        $("#is_export").prop("checked", true);
        $("div.export_div").show();
        if ($("#export_custom_field_1").length) {
            $("#export_custom_field_1").val(data.export_custom_field_1);
        }
        if ($("#export_custom_field_2").length) {
            $("#export_custom_field_2").val(data.export_custom_field_2);
        }
        if ($("#export_custom_field_3").length) {
            $("#export_custom_field_3").val(data.export_custom_field_3);
        }
        if ($("#export_custom_field_4").length) {
            $("#export_custom_field_4").val(data.export_custom_field_4);
        }
        if ($("#export_custom_field_5").length) {
            $("#export_custom_field_5").val(data.export_custom_field_5);
        }
        if ($("#export_custom_field_6").length) {
            $("#export_custom_field_6").val(data.export_custom_field_6);
        }
    } else {
        $(
            "#export_custom_field_1, #export_custom_field_2, #export_custom_field_3, #export_custom_field_4, #export_custom_field_5, #export_custom_field_6"
        ).val("");
        $("#is_export").prop("checked", false);
        $("div.export_div").hide();
    }

    $("#shipping_address_modal").val(data.shipping_address);
    $("#shipping_address").val(data.shipping_address);
}

function get_sales_orders() {
    if ($("#sales_order_ids").length) {
        if ($("#sales_order_ids").hasClass("not_loaded")) {
            $("#sales_order_ids").removeClass("not_loaded");
            return false;
        }
        var customer_id = $("select#customer_id").val();
        var location_id = $("input#location_id").val();
        $.ajax({
            url:
                "/get-sales-orders/" +
                customer_id +
                "?location_id=" +
                location_id,
            dataType: "json",
            success: function (data) {
                $("#sales_order_ids")
                    .select2("destroy")
                    .empty()
                    .select2({ data: data });
                $("table#pos_table tbody")
                    .find("tr")
                    .each(function () {
                        if (typeof $(this).data("so_id") !== "undefined") {
                            $(this).remove();
                        }
                    });
                pos_total_row();
            },
            error: function (xhr) {
                pos_ajax_error(xhr, "No se pudieron cargar las órdenes de venta.");
            },
        });
    }
}

$("#sales_order_ids").on("select2:select", function (e) {
    var sales_order_id = e.params.data.id;
    var product_row = $("input#product_row_count").val();
    var location_id = $("input#location_id").val();
    $.ajax({
        method: "GET",
        url: "/get-sales-order-lines",
        async: true,
        data: {
            product_row: product_row,
            sales_order_id: sales_order_id,
        },
        dataType: "json",
        success: function (result) {
            if (result.html) {
                var html = result.html;
                $(html)
                    .find("tr")
                    .each(function () {
                        $("table#pos_table tbody")
                            .append($(this))
                            .find("input.pos_quantity");

                        var this_row = $("table#pos_table tbody")
                            .find("tr")
                            .last();
                        pos_each_row(this_row);

                        product_row = parseInt(product_row) + 1;

                        //For initial discount if present
                        var line_total = __read_number(
                            this_row.find("input.pos_line_total")
                        );
                        this_row
                            .find("span.pos_line_total_text")
                            .text(line_total);

                        //Check if multipler is present then multiply it when a new row is added.
                        if (__getUnitMultiplier(this_row) > 1) {
                            this_row.find("select.sub_unit").trigger("change");
                        }

                        round_row_to_iraqi_dinnar(this_row);
                        __currency_convert_recursively(this_row);
                    });

                set_so_values(result.sales_order);

                //increment row count
                $("input#product_row_count").val(product_row);

                pos_total_row();
            } else {
                toastr.error(result.msg);
                $("input#search_product").focus().select();
            }
        },
        error: function (xhr) {
            pos_ajax_error(xhr, "No se pudieron cargar los productos de la orden.");
        },
    });
});

function set_so_values(so) {
    $('textarea[name="sale_note"]').val(so.additional_notes);
    if ($("#shipping_details").is(":visible")) {
        $("#shipping_details").val(so.shipping_details);
    }
    $("#shipping_address").val(so.shipping_address);
    $("#delivered_to").val(so.delivered_to);
    $("#shipping_charges").val(__number_f(so.shipping_charges));
    $("#shipping_status").val(so.shipping_status);
    if ($("#shipping_custom_field_1").length) {
        $("#shipping_custom_field_1").val(so.shipping_custom_field_1);
    }
    if ($("#shipping_custom_field_2").length) {
        $("#shipping_custom_field_2").val(so.shipping_custom_field_2);
    }
    if ($("#shipping_custom_field_3").length) {
        $("#shipping_custom_field_3").val(so.shipping_custom_field_3);
    }
    if ($("#shipping_custom_field_4").length) {
        $("#shipping_custom_field_4").val(so.shipping_custom_field_4);
    }
    if ($("#shipping_custom_field_5").length) {
        $("#shipping_custom_field_5").val(so.shipping_custom_field_5);
    }
}

$("#sales_order_ids").on("select2:unselect", function (e) {
    var sales_order_id = e.params.data.id;
    $("table#pos_table tbody")
        .find("tr")
        .each(function () {
            if (
                typeof $(this).data("so_id") !== "undefined" &&
                $(this).data("so_id") == sales_order_id
            ) {
                $(this).remove();
                pos_total_row();
            }
        });
});

$(document).on("click", "#add_expense", function () {
    $.ajax({
        url: base_path + "/expenses/create",
        data: {
            location_id:
                $("#select_location_id").val() || $("#location_id").val(),
        },
        dataType: "html",
        success: function (result) {
            $("#expense_modal").html(result);
            window.showBootstrapModal($("#expense_modal"));
        },
        error: function (xhr) {
            pos_ajax_error(xhr, "No se pudo abrir el formulario de gasto.");
        },
    });
});

$(document).on("shown.bs.modal", "#expense_modal", function () {
    if (
        $("#expense_transaction_date").length > 0 &&
        $("#expense_transaction_date").is("input")
    ) {
        $("#expense_transaction_date").datetimepicker({
            format: moment_date_format + " " + moment_time_format,
            ignoreReadonly: true,
        });
    }
    if (
        $("#expense_modal .paid_on").length > 0 &&
        $("#expense_modal .paid_on").is("input")
    ) {
        $("#expense_modal .paid_on").datetimepicker({
            format: moment_date_format + " " + moment_time_format,
            ignoreReadonly: true,
        });
    }
    $(this).find(".select2").select2();
    $("#add_expense_modal_form").validate();
});

$(document).on("hidden.bs.modal", "#expense_modal", function () {
    $(this).html("");
});

$(document).on("submit", "form#add_expense_modal_form", function (e) {
    e.preventDefault();
    var data = $(this).serialize();

    $.ajax({
        method: "POST",
        url: $(this).attr("action"),
        dataType: "json",
        data: data,
        beforeSend: function (xhr) {
            __disable_submit_button(
                $("form#add_expense_modal_form").find('button[type="submit"]')
            );
        },
        success: function (result) {
            if (result.success == true) {
                window.hideBootstrapModal($("#expense_modal"));
                toastr.success(result.msg);
            } else {
                toastr.error(result.msg);
            }
        },
        error: function (xhr) {
            pos_ajax_error(xhr, "No se pudo registrar el gasto.");
        },
    });
});
