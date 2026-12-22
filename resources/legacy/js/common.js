//This file contains all common functionality for the application
function __compact_selector_text(text) {
    var words = String(text || "")
        .trim()
        .split(/\s+/)
        .filter(Boolean);
    var connectors = ["de", "del", "la", "las", "el", "los", "y", "para", "por"];
    var meaningfulWords = words.filter(function (word) {
        return connectors.indexOf(word.toLocaleLowerCase("es")) === -1;
    });

    return (meaningfulWords.length >= 2 ? meaningfulWords : words)
        .slice(0, 2)
        .join(" ");
}

$(document).on("submit", "form", function (e) {
    if (!__is_online()) {
        e.preventDefault();
        toastr.error(LANG.not_connected_to_a_network);
        return false;
    }

    $(this).find('button[type="submit"]').attr("disabled", true);
});
$(document).ready(function () {
    window.addEventListener("online", updateOnlineStatus);
    window.addEventListener("offline", updateOnlineStatus);

    //Set global currency variables FIRST to be used in the entire application
    //This needs to be initialized early before other scripts use these variables
    if (typeof __currency_symbol === "undefined") {
        __currency_symbol = $("input#__symbol").val() || "";
    }
    if (typeof __currency_thousand_separator === "undefined") {
        __currency_thousand_separator = $("input#__thousand").val() || ",";
    }
    if (typeof __currency_decimal_separator === "undefined") {
        __currency_decimal_separator = $("input#__decimal").val() || ".";
    }
    if (typeof __currency_symbol_placement === "undefined") {
        __currency_symbol_placement =
            $("input#__symbol_placement").val() || "before";
    }
    if (typeof __currency_precision === "undefined") {
        if ($("input#__precision").length > 0) {
            __currency_precision = $("input#__precision").val();
        } else {
            __currency_precision = 2;
        }
    }
    if (typeof __quantity_precision === "undefined") {
        if ($("input#__quantity_precision").length > 0) {
            __quantity_precision = $("input#__quantity_precision").val();
        } else {
            __quantity_precision = 2;
        }
    }

    $.ajaxSetup({
        beforeSend: function (jqXHR, settings) {
            if (!__is_online()) {
                toastr.error(LANG.not_connected_to_a_network);
                return false;
            }
            if (settings.url.indexOf("http") === -1) {
                settings.url = base_path + settings.url;
            }
            // Add CSRF token to all AJAX requests
            jqXHR.setRequestHeader(
                "X-CSRF-TOKEN",
                $('meta[name="csrf-token"]').attr("content")
            );
        },
    });

    update_font_size();
    if ($("#status_span").length) {
        var status = $("#status_span").attr("data-status");
        if (status === "1") {
            toastr.success($("#status_span").attr("data-msg"));
        } else if (status == "" || status === "0") {
            toastr.error($("#status_span").attr("data-msg"));
        }
    }

    //Default setting for select2
    if (
        $.fn.select2 &&
        $.fn.select2.defaults &&
        typeof $.fn.select2.defaults.set === "function"
    ) {
        $.fn.select2.defaults.set("minimumResultsForSearch", 6);
        $.fn.select2.defaults.set("templateResult", function (option) {
            return __compact_selector_text(option.text);
        });
        $.fn.select2.defaults.set("templateSelection", function (option) {
            return __compact_selector_text(option.text);
        });
        if ($("html").attr("dir") == "rtl") {
            $.fn.select2.defaults.set("dir", "rtl");
        }
    }

    // Bootstrap uses .dropdown-item for keyboard navigation in older menus.
    document.addEventListener("show.bs.dropdown", function (event) {
        const menu = event.target.parentElement?.querySelector(".dropdown-menu");
        menu?.querySelectorAll(":scope > li > a").forEach(function (link) {
            link.classList.add("dropdown-item");
        });
    });

    //Default setting for datepicker - check if datepicker exists
    if ($.fn.datepicker && $.fn.datepicker.defaults) {
        $.fn.datepicker.defaults.todayHighlight = true;
        $.fn.datepicker.defaults.autoclose = true;
        $.fn.datepicker.defaults.format = datepicker_date_format;
    }

    //Toastr setting
    if (typeof toastr !== "undefined" && toastr.options) {
        toastr.options.preventDuplicates = true;
        toastr.options.timeOut = "3000";
        // Botón X para cerrar a mano si la notificación se queda pegada
        // (por ejemplo, cuando el cursor quedó encima y pausó el temporizador).
        toastr.options.closeButton = true;
        toastr.options.extendedTimeOut = "1000";

        //Play notification sound on success, error and warning
        toastr.options.onShown = function () {
            if ($(this).hasClass("toast-success")) {
                var audio = $("#success-audio")[0];
                if (audio !== undefined) {
                    audio.play();
                }
            } else if ($(this).hasClass("toast-error")) {
                var audio = $("#error-audio")[0];
                if (audio !== undefined) {
                    audio.play();
                }
            } else if ($(this).hasClass("toast-warning")) {
                var audio = $("#warning-audio")[0];
                if (audio !== undefined) {
                    audio.play();
                }
            }
        };
    }

    //Default setting for jQuey validator
    if (window.jQuery && jQuery.validator) {
        jQuery.validator.setDefaults({
            errorPlacement: function (error, element) {
                error.addClass('text-danger').attr('role', 'alert');
                if (element.closest('.choices').length) {
                    error.insertAfter(element.closest('.choices'));
                } else if (
                    element.hasClass("select2") &&
                    element.parent().hasClass("input-group")
                ) {
                    error.insertAfter(element.parent());
                } else if (element.hasClass("select2") && element.next("span.select2-container").length) {
                    error.insertAfter(element.next("span.select2-container"));
                } else if (element.parent().hasClass("input-group")) {
                    error.insertAfter(element.parent());
                } else if (element.parent().hasClass("multi-input")) {
                    error.insertAfter(element.closest(".multi-input"));
                } else if (element.parent().hasClass("input_inline")) {
                    error.insertAfter(element.parent());
                } else {
                    error.insertAfter(element);
                }
            },

            invalidHandler: function (event, validator) {
                if (window.InlineForms && window.InlineForms.manages(validator.currentForm)) {
                    validator.focusInvalid();
                    return;
                }
                if (
                    typeof toastr !== "undefined" &&
                    typeof LANG !== "undefined" &&
                    LANG.some_error_in_input_field
                ) {
                    toastr.error(LANG.some_error_in_input_field);
                }
            },
        });

        jQuery.validator.addMethod(
            "max-value",
            function (value, element, param) {
                return this.optional(element) || !(param < __number_uf(value));
            },
            function (params, element) {
                return $(element).data("msg-max-value");
            }
        );

        jQuery.validator.addMethod("abs_digit", function (value, element) {
            return (
                this.optional(element) ||
                Number.isInteger(Math.abs(__number_uf(value)))
            );
        });
    }

    //Set page level currency to be used for some pages. (Purchase page)
    if ($("input#p_symbol").length > 0) {
        __p_currency_symbol = $("input#p_symbol").val();
        __p_currency_thousand_separator = $("input#p_thousand").val();
        __p_currency_decimal_separator = $("input#p_decimal").val();
    }

    __currency_convert_recursively($(document), $("input#p_symbol").length);

    // Botones de exportación: ícono + texto corto (solo ícono en celular).
    // El texto completo queda en title y aria-label.
    function dt_button_text(icon, label) {
        return '<i class="fa ' + icon + '" aria-hidden="true"></i>' +
            '<span class="d-none d-md-inline ms-1">' + label + '</span>';
    }
    // Buttons 1.4.x no admite "attr": se usa titleAttr y se agrega aria-label al crear el botón.
    function dt_button_init(full_label) {
        return function (dt, node) {
            $(node).attr("aria-label", full_label);
        };
    }

    var buttons = [
        // {
        //     extend: 'copy',
        //     text: '<i class="fa fa-files-o" aria-hidden="true"></i> ' + LANG.copy,
        //     className: 'btn-sm',
        //     exportOptions: {
        //         columns: ':visible',
        //     },
        //     footer: true,
        // },
        {
            extend: "csv",
            text: dt_button_text("fa-file-csv", "CSV"),
            titleAttr: LANG.export_to_csv,
            init: dt_button_init(LANG.export_to_csv),
            className: "btn btn-sm btn-outline-secondary",
            exportOptions: {
                columns: ":visible",
            },
            footer: true,
        },
        {
            extend: "excel",
            text: dt_button_text("fa-file-excel", "Excel"),
            titleAttr: LANG.export_to_excel,
            init: dt_button_init(LANG.export_to_excel),
            className: "btn btn-sm btn-outline-secondary",
            exportOptions: {
                columns: ":visible",
            },
            footer: true,
        },
        {
            extend: "print",
            text: dt_button_text("fa-print", LANG.print_short || LANG.print),
            titleAttr: LANG.print,
            init: dt_button_init(LANG.print),
            className: "btn btn-sm btn-outline-secondary",
            exportOptions: {
                columns: ":visible",
                stripHtml: true,
            },
            footer: true,
            customize: function (win) {
                if ($(".print_table_part").length > 0) {
                    $($(".print_table_part").html()).insertBefore(
                        $(win.document.body).find("table")
                    );
                }
                if ($(win.document.body).find("table.hide-footer").length) {
                    $(win.document.body)
                        .find("table.hide-footer tfoot")
                        .remove();
                }
                __currency_convert_recursively(
                    $(win.document.body).find("table")
                );
            },
        },
        {
            extend: "colvis",
            text: dt_button_text("fa-columns", LANG.col_vis_short || LANG.col_vis),
            titleAttr: LANG.col_vis,
            init: dt_button_init(LANG.col_vis),
            className: "btn btn-sm btn-outline-secondary",
        },
    ];

    var pdf_btn = {
        extend: "pdf",
        text: dt_button_text("fa-file-pdf", "PDF"),
        titleAttr: LANG.export_to_pdf,
        init: dt_button_init(LANG.export_to_pdf),
        className: "btn btn-sm btn-outline-secondary",
        exportOptions: {
            columns: ":visible",
        },
        footer: true,
    };

    if (non_utf8_languages.indexOf(app_locale) == -1) {
        buttons.push(pdf_btn);
    }

    //Datables
    jQuery.extend($.fn.dataTable.defaults, {
        //Uncomment below line to enable save state of datatable.
        //stateSave: true,
        fixedHeader: true,
        dom: '<"row g-2 align-items-center mb-3"<"col-12 col-md-2"l><"col-12 col-md-7 text-md-center"B><"col-12 col-md-3"f>r>t<"d-flex flex-wrap align-items-center justify-content-between px-2 py-3 mt-2 border-top"<"text-muted small"i><"dt-pagination-box"p>>',
        buttons: buttons,
        aLengthMenu: [
            [25, 50, 100, 200, 500, 1000, -1],
            [25, 50, 100, 200, 500, 1000, LANG.all],
        ],
        iDisplayLength: __default_datatable_page_entries,
        language: {
            searchPlaceholder: LANG.search + " ...",
            search: "",
            lengthMenu: LANG.show + " _MENU_ " + LANG.entries,
            emptyTable: LANG.table_emptyTable,
            info: LANG.table_info,
            infoEmpty: LANG.table_infoEmpty,
            loadingRecords: LANG.table_loadingRecords,
            processing: LANG.table_processing,
            zeroRecords: LANG.table_zeroRecords,
            paginate: {
                first: LANG.first,
                last: LANG.last,
                next: LANG.next,
                previous: LANG.previous,
            },
        },
    });

    if ($("input#iraqi_selling_price_adjustment").length > 0) {
        iraqi_selling_price_adjustment = true;
    } else {
        iraqi_selling_price_adjustment = false;
    }

    //Input number
    $(document).on(
        "click",
        ".input-number .quantity-up, .input-number .quantity-down",
        function () {
            var input = $(this).closest(".input-number").find("input");
            var qty = __read_number(input);
            var step = 1;
            if (input.data("step")) {
                step = input.data("step");
            }
            var min = parseFloat(input.data("min"));
            var max = parseFloat(input.data("max"));

            if ($(this).hasClass("quantity-up")) {
                //if max reached return false
                if (typeof max != "undefined" && qty + step > max) {
                    return false;
                }

                __write_number(input, qty + step);
                input.change();
            } else if ($(this).hasClass("quantity-down")) {
                //if max reached return false
                if (typeof min != "undefined" && qty - step < min) {
                    return false;
                }

                __write_number(input, qty - step);
                input.change();
            }
        }
    );

    $("div.pos-tab-menu>div.list-group>a").click(function (e) {
        e.preventDefault();
        $(this).siblings("a.active").removeClass("active");
        $(this).addClass("active");
        var index = $(this).index();
        $("div.pos-tab>div.pos-tab-content").removeClass("active");
        $("div.pos-tab>div.pos-tab-content").eq(index).addClass("active");
    });

    $(".scroll-top-bottom").each(function () {
        $(this).topScrollbar();
    });
});

//Default settings for daterangePicker
var ranges = {};
ranges[LANG.today] = [moment(), moment()];
ranges[LANG.yesterday] = [
    moment().subtract(1, "days"),
    moment().subtract(1, "days"),
];
ranges[LANG.last_7_days] = [moment().subtract(6, "days"), moment()];
ranges[LANG.last_30_days] = [moment().subtract(29, "days"), moment()];
ranges[LANG.this_month] = [moment().startOf("month"), moment().endOf("month")];
ranges[LANG.last_month] = [
    moment().subtract(1, "month").startOf("month"),
    moment().subtract(1, "month").endOf("month"),
];
ranges[LANG.this_month_last_year] = [
    moment().subtract(1, "year").startOf("month"),
    moment().subtract(1, "year").endOf("month"),
];
ranges[LANG.this_year] = [moment().startOf("year"), moment().endOf("year")];
ranges[LANG.last_year] = [
    moment().startOf("year").subtract(1, "year"),
    moment().endOf("year").subtract(1, "year"),
];
ranges[LANG.this_financial_year] = [financial_year.start, financial_year.end];
ranges[LANG.last_financial_year] = [
    moment(financial_year.start._i).subtract(1, "year"),
    moment(financial_year.end._i).subtract(1, "year"),
];

var dateRangeSettings = {
    ranges: ranges,
    startDate: financial_year.start,
    endDate: financial_year.end,
    locale: {
        cancelLabel: LANG.clear,
        applyLabel: LANG.apply,
        customRangeLabel: LANG.custom_range,
        format: moment_date_format,
        toLabel: "~",
    },
};

//Check for number string in input field, if data-decimal is 0 then don't allow decimal symbol
$(document).on("keypress", "input.input_number", function (event) {
    var is_decimal = $(this).data("decimal");

    if (is_decimal == 0) {
        if (__currency_decimal_separator == ".") {
            var regex = new RegExp(/^[0-9,-]+$/);
        } else {
            var regex = new RegExp(/^[0-9.-]+$/);
        }
    } else {
        var regex = new RegExp(/^[0-9.,-]+$/);
    }

    var key = String.fromCharCode(
        !event.charCode ? event.which : event.charCode
    );
    if (!regex.test(key)) {
        event.preventDefault();
        return false;
    }
});

//Select all input values on click
$(document).on("click", "input", function (event) {
    $(this).select();
});

$(document).on("click", ".toggle-font-size", function (event) {
    window.SystemConsent?.setPreference("bytapos_font_size", $(this).data("size"));
    update_font_size();
});
$(document).on("click", ".sidebar-toggle, [data-lte-toggle='sidebar']", function () {
    setTimeout(function () {
        var isCollapsed = $("body").hasClass("sidebar-collapse");
        window.SystemConsent?.setPreference("bytapos_sidebar_collapse", isCollapsed ? "true" : "false");
    }, 50);
});
$(document).on("collapsed.lte.push-menu", function () {
    window.SystemConsent?.setPreference("bytapos_sidebar_collapse", "true");
});
$(document).on("opened.lte.push-menu", function () {
    window.SystemConsent?.setPreference("bytapos_sidebar_collapse", "false");
});

//Ask for confirmation for links
$(document).on("click", "a.link_confirmation", function (e) {
    e.preventDefault();
    swal({
        title: LANG.sure,
        icon: "warning",
        buttons: true,
        dangerMode: true,
    }).then((confirmed) => {
        if (confirmed) {
            window.location.href = $(this).attr("href");
        }
    });
});

//Change max quantity rule if lot number changes
$("table#stock_adjustment_product_table tbody").on(
    "change",
    "select.lot_number",
    function () {
        var qty_element = $(this).closest("tr").find("input.product_quantity");
        if ($(this).val()) {
            var lot_qty = $("option:selected", $(this)).data("qty_available");
            var max_err_msg = $("option:selected", $(this)).data("msg-max");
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
    }
);
var calculatorAssetsPromise = null;

function getCalculatorPopover($button) {
    var button = $button && $button[0];

    if (
        button &&
        window.bootstrap &&
        window.bootstrap.Popover &&
        typeof window.bootstrap.Popover.getInstance === "function"
    ) {
        return window.bootstrap.Popover.getInstance(button);
    }

    return $button ? $button.data("bs.popover") : null;
}

function initializeCalculatorPopover($button) {
    var button = $button && $button[0];
    if (!button || !window.bootstrap || !window.bootstrap.Popover) {
        return;
    }

    if (!getCalculatorPopover($button)) {
        window.bootstrap.Popover.getOrCreateInstance(button, {
            container: "body",
            html: true,
            sanitize: false,
        });
    }
}

function ensureCalculatorAssets() {
    if (
        typeof window.FRONTEND_ASSETS === "undefined" ||
        typeof window.loadFrontendScriptOnce !== "function" ||
        typeof window.loadFrontendStylesheetOnce !== "function"
    ) {
        return Promise.reject(
            new Error("Calculator asset loader is not available")
        );
    }

    if (window.__calculatorAssetsReady === true) {
        return Promise.resolve(true);
    }

    if (!calculatorAssetsPromise) {
        calculatorAssetsPromise = Promise.all([
            window.loadFrontendScriptOnce(
                window.FRONTEND_ASSETS.calculatorJs,
                "calculator-js"
            ),
            window.loadFrontendStylesheetOnce(
                window.FRONTEND_ASSETS.calculatorCss,
                "calculator-css"
            ),
        ])
            .then(function () {
                window.__calculatorAssetsReady = true;
                initializeCalculatorPopover($("button#btnCalculator"));
                return true;
            })
            .catch(function (error) {
                calculatorAssetsPromise = null;
                throw error;
            });
    }

    return calculatorAssetsPromise;
}

$("button#btnCalculator").on("mouseenter focus", function () {
    ensureCalculatorAssets().catch(function (error) {
        console.error("Unable to preload calculator assets", error);
    });
});

$("button#btnCalculator").on("click", function (e) {
    var $button = $(this);

    if (
        window.__calculatorAssetsReady === true &&
        getCalculatorPopover($button)
    ) {
        return;
    }

    e.preventDefault();

    ensureCalculatorAssets()
        .then(function () {
            initializeCalculatorPopover($button);
            var popover = getCalculatorPopover($button);
            if (popover) popover.show();
        })
        .catch(function (error) {
            console.error("Unable to open calculator", error);
        });
});

// Cerrar la calculadora al abrir cualquier ventana modal, al hacer clic fuera
// de ella o con Esc (antes solo se cerraba con su propio botón y quedaba
// encima de los modales).
function hideCalculatorPopover() {
    var popover = getCalculatorPopover($("button#btnCalculator"));
    if (popover && popover.tip && popover.tip.classList.contains("show")) {
        popover.hide();
    }
}
$(document).on("show.bs.modal", hideCalculatorPopover);
$(document).on("mousedown touchstart", function (e) {
    if ($(e.target).closest("#btnCalculator, .popover").length) return;
    hideCalculatorPopover();
});
$(document).on("keydown", function (e) {
    if (e.key === "Escape") hideCalculatorPopover();
});

if (window.jQuery && jQuery.validator) {
    jQuery.validator.addMethod(
        "min-value",
        function (value, element, param) {
            return this.optional(element) || !(param > __number_uf(value));
        },
        function (params, element) {
            return $(element).data("min-value");
        }
    );
}

$(document).on("click", ".view_uploaded_document", function (e) {
    e.preventDefault();
    var src = $(this).data("href");
    var html =
        '<div class="modal-dialog" role="document"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5">Document</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><img src="' +
        src +
        '" class="img-fluid" alt="Uploaded Document"></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button> <a href="' +
        src +
        '" class="btn btn-success" download=""><i class="fa fa-download"></i> Download</a></div></div></div>';
    window.showBootstrapModal($("div.view_modal").html(html));
});

$(document).on("click", "#accordion .card-header", function (e) {
    if ($(e.target).closest("a").length) {
        return;
    }
    $(this).find(".card-title a").first().click();
});

$(document).on("shown.bs.modal", ".contains_select2", function () {
    if (typeof $.fn.select2 === "undefined") {
        return;
    }

    $(this)
        .find(".select2")
        .each(function () {
            var $p = $(this).parent();
            $(this).select2({ dropdownParent: $p });
        });
});

const tinymceScriptUrl = document.currentScript?.dataset.tinymceSrc;
let tinymceLoading;
const pendingEditors = new WeakMap();

function configureTinymce(editorManager) {
    editorManager.overrideDefaults({
        license_key: "gpl",
        height: 300,
        theme: "silver",
        plugins: [
            "advlist",
            "autolink",
            "link",
            "image",
            "lists",
            "charmap",
            "preview",
            "anchor",
            "pagebreak",
            "searchreplace",
            "wordcount",
            "visualblocks",
            "visualchars",
            "code",
            "fullscreen",
            "insertdatetime",
            "media",
            "nonbreaking",
            "table",
            "help",
            "emoticons",
            "quickbars",
            "autoresize",
            "directionality",
        ],
        toolbar:
            "undo redo | styleselect | bold italic | alignleft aligncenter alignright alignjustify |" +
            " bullist numlist outdent indent | link image | preview media fullpage | " +
            "forecolor backcolor | emoticons",
        menu: {
            favs: { title: LANG.my_favorites, items: "code | searchreplace" },
        },
        menubar: "favs file edit view insert format tools table help",
        // Configuración para evitar errores
        external_plugins: {},
        promotion: false,
        branding: false,
        setup(editor) {
            editor.on("change", () => editor.save());
        },
    });
    return editorManager;
}

function loadTinymce() {
    if (!tinymceLoading) {
        tinymceLoading = new Promise((resolve, reject) => {
            const script = document.createElement("script");
            script.src = tinymceScriptUrl;
            script.onload = () => resolve(window.tinymce);
            script.onerror = () => {
                script.remove();
                reject(new Error("Could not load TinyMCE"));
            };
            document.head.append(script);
        }).then(configureTinymce).catch((error) => {
            tinymceLoading = undefined;
            throw error;
        });
    }

    return tinymceLoading;
}

function initRichTextEditor({ selector, ...options }) {
    for (const target of document.querySelectorAll(selector)) {
        if (pendingEditors.has(target) || window.tinymce?.get(target.id)) {
            continue;
        }

        const request = {};
        pendingEditors.set(target, request);
        loadTinymce().then((editorManager) => {
            if (target.isConnected && pendingEditors.get(target) === request) {
                return editorManager.init({ ...options, target });
            }
        }).catch(console.error).finally(() => {
            if (pendingEditors.get(target) === request) {
                pendingEditors.delete(target);
            }
        });
    }
}

function removeRichTextEditor(selector) {
    document.querySelectorAll(selector).forEach((target) => pendingEditors.delete(target));
    window.tinymce?.remove(selector);
}

// Prevent Bootstrap dialog from blocking focusin
$(document).on("focusin", function (e) {
    if (
        $(e.target).closest(
            ".tox-tinymce-aux, .moxman-window, .tam-assetmanager-root"
        ).length
    ) {
        e.stopImmediatePropagation();
    }
});

//search parameter in url
function urlSearchParam(param) {
    var results = new RegExp("[?&]" + param + "=([^&#]*)").exec(
        window.location.href
    );
    if (results == null) {
        return null;
    } else {
        return results[1];
    }
}

// For dropdown hidden issue
// (function() {
//   var dropdownMenu;
//   $('table').on('show.bs.dropdown', function(e) {
//     dropdownMenu = $(e.target).find('.dropdown-menu');
//     $('body').append(dropdownMenu.detach());
//     var eOffset = $(e.target).offset();
//     if(dropdownMenu.hasClass('dropdown-menu-right')) {
//         dropdownMenu.css({
//             'display': 'block',
//             'top': eOffset.top + $(e.target).outerHeight(),
//             'left': 'auto',
//             'right': 0
//         });
//     } else {
//         dropdownMenu.css({
//             'display': 'block',
//             'top': eOffset.top + $(e.target).outerHeight(),
//             'left': eOffset.left
//         });
//     }
//   });
//   $('table').on('hide.bs.dropdown', function(e) {
//     $(e.target).append(dropdownMenu.detach());
//     dropdownMenu.hide();
//   });
// })();

function updateOnlineStatus() {
    if (!__is_online()) {
        $("#online_indicator").removeClass("text-success");
        $("#online_indicator").addClass("text-danger");
    } else {
        $("#online_indicator").removeClass("text-danger");
        $("#online_indicator").addClass("text-success");
    }
}

$(document).on("change", ".cash_denomination", function () {
    var total = 0;
    var table = $(this).closest("table");
    table.find("tbody tr").each(function () {
        var denomination = parseFloat(
            $(this).find(".cash_denomination").attr("data-denomination")
        );
        var count = $(this).find(".cash_denomination").val()
            ? parseInt($(this).find(".cash_denomination").val())
            : 0;
        var subtotal = denomination * count;
        total = total + subtotal;
        $(this)
            .find("span.denomination_subtotal")
            .text(__currency_trans_from_en(subtotal, true));
    });

    table
        .find("span.denomination_total")
        .text(__currency_trans_from_en(total, true));
});

// Keep dropdowns inside the modal focus trap and stacking context, including AJAX selects.
$(document).on('select2:opening', '.modal select', function () {
    var instance = $(this).data('select2');
    var modal = $(this).closest('.modal');
    if (instance && instance.dropdown && instance.dropdown.$dropdownParent) {
        instance.dropdown.$dropdownParent = modal;
    }
});
