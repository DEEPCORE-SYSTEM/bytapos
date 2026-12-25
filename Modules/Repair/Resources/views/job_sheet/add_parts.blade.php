@extends('layouts.app')
@section('title', __('repair::lang.add_jobsheet_parts'))

@section('content')
    @include('repair::layouts.nav')

    <section class="app-content-header">
        <h1 class="mb-0 fs-3">@lang('repair::lang.add_jobsheet_parts')</h1>
    </section>
    <section class="app-content">
        <div class="card">
            <div class="card-body">
                <table class="table align-middle">
                    <tr>
                        <th>@lang('repair::lang.job_sheet_no'):</th>
                        <td>{{ $job_sheet->job_sheet_no }}</td>
                        <th>@lang('receipt.date'):</th>
                        <td>{{ format_date($job_sheet->created_at, true) }}</td>
                    </tr>
                    <tr>
                        <th>@lang('role.customer'):</th>
                        <td>{{ $job_sheet->customer->name }}</td>
                        <th>@lang('business.location'):</th>
                        <td>{{ optional($job_sheet->businessLocation)->name }}</td>
                    </tr>
                </table>
            </div>
        </div>
        @if (!empty($invoice_numbers))
            <div class="alert alert-warning" role="alert">
                <i class="fas fa-exclamation-triangle me-1" aria-hidden="true"></i>
                @lang('repair::lang.parts_after_invoice_warning', ['invoices' => $invoice_numbers])
            </div>
        @endif
        <form action="{{ url('repair/job-sheet/save-parts', $job_sheet->id) }}" method="POST">
            @csrf
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title fs-6 fw-semibold mb-0">@lang('repair::lang.add_parts')</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-8 offset-sm-2">
                            <div class="mb-3">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-search"></i>
                                    </span>
                                    <input type="text" name="search_product" id="search_job_sheet_parts"
                                        class="form-control form-control-sm" placeholder="@lang('repair::lang.search_parts')">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-10 offset-sm-1">
                            <div class="table-responsive">
                                <table class="table align-middle table-striped table-hover table-sm"
                                    id="job_sheet_parts_table">
                                    <thead>
                                        <tr>
                                            <th class="col-sm-4 text-center">@lang('repair::lang.part')</th>
                                            <th class="col-sm-2 text-center">@lang('sale.qty')</th>
                                            <th class="col-sm-2 text-center"><i class="fa fa-trash" aria-hidden="true"></i>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @if (!empty($parts))
                                            @foreach ($parts as $part)
                                                @include('repair::job_sheet.partials.job_sheet_part_row', [
                                                    'variation_name' => $part['variation_name'],
                                                    'unit' => $part['unit'],
                                                    'quantity' => $part['quantity'],
                                                    'variation_id' => $part['variation_id'],
                                                ])
                                            @endforeach
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            @if (!empty($status_update_data) && $status_update_data['job_sheet_id'] == $job_sheet->id)
                <div class="card">
                    <div class="card-body">
                        @include('repair::job_sheet.partials.edit_status_form', [
                            'status_update_data' => $status_update_data,
                        ])
                    </div>
                </div>
            @endif


            <div class="row">
                <div class="col-sm-12">
                    <button type="submit" class="btn btn-sm btn-primary float-end">@lang('messages.save')</button>
                </div>
            </div>
        </form>
    </section>

@stop
@section('javascript')
    <script type="text/javascript">
        $(document).ready(function() {
            $('#search_job_sheet_parts')
                .autocomplete({
                    source: function(request, response) {
                        $.getJSON(
                            '/products/list', {
                                term: request.term
                            },
                            response
                        );
                    },
                    minLength: 2,
                    response: function(event, ui) {
                        if (ui.content.length == 1) {
                            ui.item = ui.content[0];
                            $(this)
                                .data('ui-autocomplete')
                                ._trigger('select', 'autocompleteselect', ui);
                            $(this).autocomplete('close');
                        } else if (ui.content.length == 0) {
                            swal(LANG.no_products_found);
                        }
                    },
                    select: function(event, ui) {
                        event.preventDefault();
                        job_sheet_parts_row(ui.item.variation_id);
                    },
                })
                .autocomplete('instance')._renderItem = function(ul, item) {
                    var string = '<div>' + item.name;
                    if (item.type == 'variable') {
                        string += '-' + item.variation;
                    }
                    string += ' (' + item.sub_sku + ') </div>';
                    return $('<li>')
                        .append(string)
                        .appendTo(ul);
                };

            //initialize editor
            initRichTextEditor({
                selector: 'textarea#email_body',
            });

            $('#send_sms').change(function() {
                if ($(this).is(":checked")) {
                    $('div.sms_body').fadeIn();
                } else {
                    $('div.sms_body').fadeOut();
                }
            });

            $('#send_email').change(function() {
                if ($(this).is(":checked")) {
                    $('div.email_template').fadeIn();
                } else {
                    $('div.email_template').fadeOut();
                }
            });

            if ($('#status_id_modal').length) {
                ;
                $("#sms_body").val($("#status_id_modal :selected").data('sms_template'));
                $("#email_subject").val($("#status_id_modal :selected").data('email_subject'));
                $("#email_body").val($("#status_id_modal :selected").data('email_body'));
                window.tinymce?.get("email_body")?.setContent($("#email_body").val() || "");
            }

            $('#status_id_modal').on('change', function() {
                var sms_template = $(this).find(':selected').data('sms_template');
                var email_subject = $(this).find(':selected').data('email_subject');
                var email_body = $(this).find(':selected').data('email_body');

                $("#sms_body").val(sms_template);
                $("#email_subject").val(email_subject);
                $("#email_body").val(email_body);
                window.tinymce?.get("email_body")?.setContent($("#email_body").val() || "");

                if ($('#status_modal .mark-as-complete-btn').length) {
                    if ($(this).find(':selected').data('is_completed_status') == 1) {
                        $('#status_modal').find('.mark-as-complete-btn').removeClass('d-none');
                        $('#status_modal').find('.mark-as-incomplete-btn').addClass('d-none');
                    } else {
                        $('#status_modal').find('.mark-as-complete-btn').addClass('d-none');
                        $('#status_modal').find('.mark-as-incomplete-btn').removeClass('d-none');
                    }
                }
            });
        });

        // Si el repuesto ya está en la tabla, suma 1 a su fila en vez de duplicarla.
        function increase_job_sheet_part(variation_id) {
            var input = $('#job_sheet_parts_table input[name="parts[' + variation_id + '][quantity]"]').first();
            if (!input.length) return false;
            __write_number(input, (__read_number(input) || 0) + 1);
            return true;
        }

        function job_sheet_parts_row(variation_id) {
            if (!variation_id || increase_job_sheet_part(variation_id)) return;
            $.ajax({
                method: 'POST',
                url: "{{ action('\Modules\Repair\Http\Controllers\JobSheetController@jobsheetPartRow') }}",
                data: {
                    variation_id: variation_id
                },
                dataType: 'html',
                error: function(xhr) {
                    toastr.error((xhr.responseJSON || {}).message || @json(__('messages.something_went_wrong')));
                },
                success: function(result) {
                    // Pudo agregarse mientras respondía el servidor.
                    if (increase_job_sheet_part(variation_id)) return;
                    $('table#job_sheet_parts_table tbody').append(result);

                },
            });
        }

        $(document).on('click', '.remove_product_row', function() {
            $(this).closest('tr').remove();
        })
    </script>
@endsection
