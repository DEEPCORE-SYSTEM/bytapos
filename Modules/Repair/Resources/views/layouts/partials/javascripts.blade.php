@php
    $repair = [];
    if (!empty($view_data['job_sheet'])) {
        $repair['repair_status_id'] = $view_data['job_sheet']['status_id'];
        $repair['repair_security_pwd'] = $view_data['job_sheet']['security_pwd'];
        $repair['repair_security_pattern'] = $view_data['job_sheet']['security_pattern'];
        $repair['customer_id'] = $view_data['job_sheet']['contact_id'];
    } elseif (!empty($transaction)) {
        $repair['repair_status_id'] = $transaction['repair_status_id'];
        $repair['repair_security_pwd'] = $transaction['repair_security_pwd'];
        $repair['repair_security_pattern'] = $transaction['repair_security_pattern'];
    }
@endphp
<script type="text/javascript">
    var repair_original_customer = {
        id: $("input#default_customer_id").val(),
        name: $("input#default_customer_name").val(),
        balance: $("input#default_customer_balance").val()
    };


    @if (!empty($repair['customer_id']))
        $("input#default_customer_id").val({{ $repair['customer_id'] }});
        $("input#default_customer_name").val("{{ $view_data['job_sheet']->customer->name }}");
        $("input#default_customer_balance").val({{ $view_data['job_sheet']->customer->balance }});
    @endif

    $(document).ready(function() {

        function repairServiceRow() {
            return $('table#pos_table tbody tr.service_row');
        }

        function repairServicePrice() {
            var row = repairServiceRow();
            return row.length ? __read_number(row.find('input.repair_service_price')) : 0;
        }

        function repairRefreshServiceButton() {
            $('#add_repair_labor_text').text(
                repairServiceRow().length ? 'Editar servicio' : 'Agregar servicio / mano de obra'
            );
        }

        function repairSetServiceRow(price, description) {
            var row = repairServiceRow();
            if (!row.length) {
                var colspan = Math.max($('table#pos_table thead th').not('.hide').length - 2, 1);
                row = $('<tr class="service_row">' +
                    '<td colspan="' + colspan + '">' +
                    '<strong class="service_description"></strong>' +
                    '<input type="hidden" name="repair_service_description" class="repair_service_description">' +
                    '<input type="hidden" name="repair_service_price" class="repair_service_price">' +
                    '<input type="hidden" class="pos_line_total">' +
                    '</td>' +
                    '<td class="text-center"><span class="service_line_total_text"></span></td>' +
                    '<td class="text-center">' +
                    '<button type="button" class="btn btn-link btn-sm text-danger p-0 remove_repair_service" aria-label="Quitar mano de obra">' +
                    '<i class="fas fa-trash-alt" aria-hidden="true"></i>' +
                    '</button>' +
                    '</td>' +
                    '</tr>');
                $('table#pos_table tbody').append(row);
            }

            description = (description || '').trim();
            row.find('input.repair_service_description').val(description);
            row.find('.service_description').text(description || 'Servicio');
            __write_number(row.find('input.repair_service_price'), price);
            __write_number(row.find('input.pos_line_total'), price);
            row.find('.service_line_total_text').text(__currency_trans_from_en(price, true));
            pos_total_row();
            repairRefreshServiceButton();
        }
        $('table#pos_table').on('click', '.remove_repair_service', function() {
            repairServiceRow().remove();
            pos_total_row();
            repairRefreshServiceButton();
        });
        $('#add_repair_labor').on('click', function() {
            var current = repairServicePrice();
            $('#repair_labor_description').val(repairServiceRow().find(
                'input.repair_service_description').val() || '');
            $('#repair_labor_price').val(current > 0 ? current : '');
            $('#repair_labor_error').prop('hidden', true).text('');
            window.showBootstrapModal($('#repair_labor_modal'));
        });
        $('#confirm_repair_labor').on('click', function() {
            var price = Number($('#repair_labor_price').val());
            if (!Number.isFinite(price) || price <= 0) {
                $('#repair_labor_error').text('Ingresa un precio mayor que cero.').prop('hidden',
                    false);
                return;
            }
            repairSetServiceRow(Math.round(price * 100) / 100, $('#repair_labor_description').val());
            window.hideBootstrapModal($('#repair_labor_modal'));
        });
        $('#repair_labor_price').on('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                $('#confirm_repair_labor').trigger('click');
            }
        });
        var existingServicePrice = Number($('#repair_service_existing_price').val());
        if (Number.isFinite(existingServicePrice) && existingServicePrice > 0) {
            repairSetServiceRow(existingServicePrice, $('#repair_service_existing_description').val());
        }
        var posTableBody = document.querySelector('table#pos_table tbody');
        if (posTableBody && window.MutationObserver) {
            new MutationObserver(repairRefreshServiceButton).observe(posTableBody, {
                childList: true
            });
        }
        if ($('#job_sheet_location_id').length && $('select#select_location_id').length) {
            $('select#select_location_id').val($('#job_sheet_location_id').val());
            $('select#select_location_id').trigger('change');
        }
        $("#product_service_div").removeClass('d-none');

        if ($('#pos_repair_parts_used').length > 0) {
            var parts = JSON.parse($('#pos_repair_parts_used').val());

            for (var variation_id in parts) {
                pos_product_row(variation_id, null, null, parts[variation_id]['quantity']);
            }
        }
        var lock = new PatternLock("#pattern_container", {
            onDraw: function(pattern) {
                $('input#repair_security_pattern').val(pattern);
            },
            enableSetPattern: true
        });
        @if (!empty($repair['repair_security_pattern']))
            lock.setPattern("{{ $repair['repair_security_pattern'] }}");
            $('input#repair_security_pattern').val("{{ $repair['repair_security_pattern'] }}");
        @endif
        @if (!empty($repair['repair_security_pwd']))
            $("input#repair_security_pwd").val("{{ $repair['repair_security_pwd'] }}");
        @endif
        $('#repair_completed_on, #repair_due_date').datetimepicker({
            format: moment_date_format + ' ' + moment_time_format,
            ignoreReadonly: true,
        });
        $(document).on('click', '.clear_repair_completed_on', function() {
            $('#repair_completed_on').data("DateTimePicker").clear();
        });
        $(document).on('click', '.clear_repair_due_date', function() {
            $('#repair_due_date').data("DateTimePicker").clear();
        });
        $(document).on('sell_form_reset', function() {
            var had_job_sheet = $.trim($('#repair_job_sheet_id').val()) !== '';
            $('#repair_job_sheet_id, #repair_transaction_id').val('');
            $('#job_sheet_location_id, #pos_repair_parts_used, #repair_technician').remove();
            $('#repair_serial_no, #repair_security_pwd, #repair_security_pattern').val('');
            lock.reset();
            ['#repair_due_date', '#repair_completed_on'].forEach(function(selector) {
                var picker = $(selector).data('DateTimePicker');
                if (picker) {
                    picker.clear();
                }
                $(selector).val('');
            });

            if (had_job_sheet) {
                $('input#default_customer_id').val(repair_original_customer.id);
                $('input#default_customer_name').val(repair_original_customer.name);
                $('input#default_customer_balance').val(repair_original_customer.balance);
                set_default_customer();
                $('#res_waiter_id').val('');
            }

            $('#repair_warranty_id, #repair_brand_id, #repair_model_id').val('');
            $('#repair_status_id').val(@json((string) ($view_data['default_status'] ?? '')));
            $('#repair_warranty_id, #repair_status_id, #repair_brand_id, #repair_model_id, #res_waiter_id')
                .change();
        });
        var fileinput_setting = {
            showUpload: false,
            showPreview: true,
            browseLabel: LANG.file_browse_label,
            removeLabel: LANG.remove,
            previewSettings: {
                image: {
                    width: '70px',
                    height: '70px'
                },
            },
        };
        $('#documents').fileinput(fileinput_setting);
        $(document).on('change', '#repair_brand_id', function() {
            $('select#product_brand').val($("#repair_brand_id").val()).trigger('change');
            getModelForDevice();
        });
        $(document).on('change', '#repair_device_id', function() {
            getModelForDevice();
        });
        $(document).on('change', '#repair_model_id', function() {
            $('input#suggestion_page').val(1);
            get_product_suggestion_list(
                null,
                $("#repair_brand_id").val(),
                $('input#location_id').val(),
                null,
                $("#is_enabled_stock").val(),
                $("#repair_model_id").val()
            );

            getModelRepairChecklists();
        });
        $('select#is_enabled_stock').on('change', function(e) {
            $('input#suggestion_page').val(1);
            get_product_suggestion_list(
                null,
                $("#repair_brand_id").val(),
                $('input#location_id').val(),
                null,
                $("#is_enabled_stock").val(),
                $("#repair_model_id").val()
            );
        });

        function getModelForDevice() {
            var data = {
                device_id: $("#repair_device_id").val(),
                brand_id: $("#repair_brand_id").val()
            };

            $.ajax({
                method: 'GET',
                url: '/repair/get-device-models',
                dataType: 'html',
                data: data,
                success: function(result) {
                    $('select#repair_model_id').html(result);
                }
            });
        }

        function getModelRepairChecklists() {
            var data = {
                model_id: $("#repair_model_id").val(),
                transaction_id: $("#repair_transaction_id").val(),
                job_sheet_id: $("#repair_job_sheet_id").val()
            };
            $.ajax({
                method: 'GET',
                url: '/repair/models-repair-checklist',
                dataType: 'html',
                data: data,
                success: function(result) {
                    $(".append_repair_checklists").html(result);
                }
            });
        }

        @includeIf('repair::repair.partials.repair_status')
        @if (!empty($repair['repair_status_id']))
            $("select#repair_status_id").val({{ $repair['repair_status_id'] }}).change();
        @elseif (!empty($view_data['default_status']))
            $("select#repair_status_id").val({{ $view_data['default_status'] }}).change();
        @endif

        getModelRepairChecklists();

        @if (!empty($view_data['repair_settings']))
            @php
                $defects = isset($view_data['repair_settings']['problem_reported_by_customer']) ? explode(',', $view_data['repair_settings']['problem_reported_by_customer']) : [];
            @endphp
        @else
            @php
                $defects = [];
            @endphp
        @endif

        //initialize tags input (tagify)
        var repair_defects = document.querySelector('textarea#repair_defects');
        var repair_defects_suggestions = {!! json_encode($defects) !!};

        if (repair_defects) {
            tagify_rd = repair_defects.__tagify || new Tagify(repair_defects, {
                whitelist: repair_defects_suggestions,
                maxTags: 100,
                dropdown: {
                    maxItems: 100, // <- mixumum allowed rendered suggestions
                    classname: "tags-look", // <- custom classname for this dropdown, so it could be targeted
                    enabled: 0, // <- show suggestions on focus
                    closeOnSelect: false // <- do not hide the suggestions dropdown once an item has been selected
                }
            });

            // pos.js can run first; keep the existing instance and apply Repair's suggestions.
            tagify_rd.whitelist = repair_defects_suggestions;
            tagify_repair_defects = tagify_rd;
        }
    });
</script>
