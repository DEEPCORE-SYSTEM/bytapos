<div class="row">
    <div class="col-md-4">
        <div class="mb-3">
            <label for="customer_id" class="form-label small fw-semibold mb-1">@lang('contact.customer')</label>
            <div class="d-flex align-items-stretch gap-1">
                <span class="d-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-2 shadow-sm px-2">
                    <i class="fa fa-user"></i>
                </span>
                <input type="hidden" id="default_customer_id" value="{{ $walk_in_customer['id'] ?? '' }}">
                <input type="hidden" id="default_customer_name" value="{{ $walk_in_customer['name'] ?? '' }}">
                <input type="hidden" id="default_customer_balance" value="{{ $walk_in_customer['balance'] ?? '' }}">
                <input type="hidden" id="default_customer_credit_limit" value="{{ $walk_in_customer['credit_limit'] ?? '' }}">
                <input type="hidden" id="default_customer_tax_number" value="{{ $walk_in_customer['tax_number'] ?? '' }}">
                <input type="hidden" id="default_customer_sunat_document_type" value="{{ $walk_in_customer['sunat_document_type'] ?? '' }}">
                <input type="hidden" id="default_customer_address"
                    value="{{ $walk_in_customer['shipping_address'] ?? '' }}">
                @if (
                    !empty($walk_in_customer['price_calculation_type']) &&
                        $walk_in_customer['price_calculation_type'] == 'selling_price_group')
                    <input type="hidden" id="default_selling_price_group"
                        value="{{ $walk_in_customer['selling_price_group_id'] ?? '' }}">
                @endif
                <div class="flex-fill" style="min-width: 0;">
                    <select name="contact_id" class="form-select form-select-sm border-0 shadow-sm rounded-2 mousetrap w-100" id="customer_id" required
                        style="width: 100%;">
                        <option value="">Cliente</option>
                    </select>
                </div>
                <button type="button" class="btn btn-sm bg-primary-subtle text-primary border-0 rounded-2 shadow-sm add_new_customer" data-name=""
                        @if (!auth()->user()->can('customer.create')) disabled @endif><i
                            class="fa fa-plus-circle text-primary fa-lg"></i></button>
            </div>
        </div>
    </div>
    @if (!empty($pos_settings['enable_transaction_date']))
        <div class="col-md-4">
            <div class="mb-3">
                <label for="transaction_date" class="form-label small fw-semibold mb-1">Fecha/hora</label>
                <div class="d-flex align-items-stretch gap-1">
                    <span class="d-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-2 shadow-sm px-2"><i class="fa fa-calendar"></i></span>
                    <input type="text" name="transaction_date" class="form-control form-control-sm border-0 shadow-sm rounded-2" readonly required
                        id="transaction_date" value="{{ $default_datetime }}">
                </div>
            </div>
        </div>
    @endif
    @if (!empty($pos_module_data))
        @foreach ($pos_module_data as $value)
            @if (($value['view_path'] ?? null) === 'facturacion::pos.document_selector')
                @includeIf($value['view_path'], ['view_data' => $value['view_data']])
            @endif
        @endforeach
    @endif
</div>
<div class="row">
    @if (!empty($pos_settings['show_invoice_layout']))
        <div class="col-md-4">
            <div class="mb-3">
                <select name="invoice_layout_id" class="form-select form-select-sm border-0 shadow-sm rounded-2 select2 w-100" id="invoice_layout_id">
                    <option value="">Formato factura</option>
                    @foreach ($invoice_layouts as $key => $value)
                        <option value="{{ $key }}" @if (!empty($default_location) && $default_location->invoice_layout_id == $key) selected @endif>
                            {{ $value }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    @endif
    <input type="hidden" name="pay_term_number" id="pay_term_number"
        value="{{ $walk_in_customer['pay_term_number'] ?? '' }}">
    <input type="hidden" name="pay_term_type" id="pay_term_type"
        value="{{ $walk_in_customer['pay_term_type'] ?? '' }}">

    @if (!empty($commission_agent))
        <div class="col-md-4">
            <div class="mb-3">
                <select name="commission_agent" class="form-select form-select-sm border-0 shadow-sm rounded-2 select2 w-100">
                    <option value="">Agente</option>
                    @foreach ($commission_agent as $key => $value)
                        <option value="{{ $key }}">{{ $value }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    @endif
    @if (config('constants.enable_sell_in_diff_currency') == true)
        <div class="col-md-3 col-sm-6">
            <div class="mb-3">
                <label for="exchange_rate" class="form-label small fw-semibold mb-1">Tipo cambio</label>
                <div class="d-flex align-items-stretch gap-1">
                    <span class="d-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-2 shadow-sm px-2">
                        <i class="fas fa-exchange-alt"></i>
                    </span>
                    <input type="text" name="exchange_rate" class="form-control form-control-sm input_number"
                        placeholder="Tipo cambio" id="exchange_rate"
                        value="{{ config('constants.currency_exchange_rate') }}">
                </div>
            </div>
        </div>
    @endif
    @if (!empty($price_groups) && count($price_groups) > 1)
        <div class="col-md-3 col-sm-6">
            <div class="mb-3">
                <label for="price_group" class="form-label small fw-semibold mb-1">Precio</label>
                <div class="d-flex align-items-stretch gap-1">
                    <span class="d-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-2 shadow-sm px-2">
                        <i class="fas fa-money-bill-alt"></i>
                    </span>
                    @php
                        reset($price_groups);
                        $selected_price_group =
                            !empty($default_price_group_id) && array_key_exists($default_price_group_id, $price_groups)
                                ? $default_price_group_id
                                : null;
                    @endphp
                    <input type="hidden" name="hidden_price_group" id="hidden_price_group"
                        value="{{ $selected_price_group ?? key($price_groups) }}">
                    <div class="flex-fill" style="min-width: 0;">
                        <select name="price_group" class="form-select form-select-sm border-0 shadow-sm rounded-2 w-100" id="price_group"
                            style="width: 100%;">
                            @foreach ($price_groups as $key => $value)
                                <option value="{{ $key }}" @if ($selected_price_group == $key) selected @endif>
                                    {{ $value }}</option>
                            @endforeach
                        </select>
                    </div>
                    <span class="d-flex align-items-center justify-content-center bg-info-subtle text-info rounded-2 shadow-sm px-2">
                        @show_tooltip(__('lang_v1.price_group_help_text'))
                    </span>
                </div>
            </div>
        </div>
    @else
        @php
            reset($price_groups);
        @endphp
        <input type="hidden" name="price_group" id="price_group" value="{{ key($price_groups) }}">
    @endif
    @if (!empty($default_price_group_id))
        <input type="hidden" name="default_price_group" id="default_price_group"
            value="{{ $default_price_group_id }}">
    @endif

    @if (!empty($enabled_modules) && in_array('types_of_service', $enabled_modules) && !empty($types_of_service))
        <div class="col-md-3 col-sm-6">
            <div class="mb-3">
                <label for="types_of_service_id" class="form-label small fw-semibold mb-1">Servicio</label>
                <div class="d-flex align-items-stretch gap-1">
                    <button type="button" class="btn btn-sm bg-primary-subtle text-primary border-0 rounded-2 shadow-sm service_modal_btn"
                        title="{{ __('lang_v1.types_of_service') }}">
                        <i class="fa fa-external-link-square-alt text-primary"></i>
                    </button>
                    <div class="flex-fill" style="min-width: 0;">
                        <select name="types_of_service_id" class="form-select form-select-sm border-0 shadow-sm rounded-2 w-100"
                            id="types_of_service_id" style="width: 100%;">
                            <option value="">Servicio</option>
                            @foreach ($types_of_service as $key => $value)
                                <option value="{{ $key }}">{{ $value }}</option>
                            @endforeach
                        </select>
                    </div>

                    <input type="hidden" name="types_of_service_price_group" id="types_of_service_price_group">

                    <span class="d-flex align-items-center justify-content-center bg-info-subtle text-info rounded-2 shadow-sm px-2">
                        @show_tooltip(__('lang_v1.types_of_service_help'))
                    </span>
                </div>
                <small>
                    <p class="form-text d-none" id="price_group_text">@lang('lang_v1.price_group'): <span></span></p>
                </small>
            </div>
        </div>
        <div class="modal fade types_of_service_modal" tabindex="-1" role="dialog"
            aria-labelledby="gridSystemModalLabel"></div>
    @endif

    @if (!empty($pos_settings['show_invoice_scheme']))
        <div class="col-md-4 col-sm-6">
            <div class="mb-3">
                <select name="invoice_scheme_id" class="form-select form-select-sm border-0 shadow-sm rounded-2 select2 w-100">
                    <option value="">Esquema factura</option>
                    @foreach ($invoice_schemes as $key => $value)
                        <option value="{{ $key }}" @if (!empty($default_invoice_schemes) && $default_invoice_schemes->id == $key) selected @endif>
                            {{ $value }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    @endif
    @if (!empty($enabled_modules) && in_array('subscription', $enabled_modules))
        <div class="col-md-2 col-sm-6 order-md-5">
            <div class="d-flex align-items-center gap-2 mt-md-4 pt-md-1">
                <div class="form-check form-switch mb-0">
                    <input type="checkbox" name="is_recurring" value="1" class="form-check-input input-icheck" id="is_recurring">
                    <label class="form-check-label" for="is_recurring">@lang('lang_v1.subscribe')?</label>
                </div>
                <button type="button" data-bs-toggle="modal" data-bs-target="#recurringInvoiceModal" class="btn btn-sm btn-link p-0">
                    <i class="fa fa-external-link-square-alt"></i>
                </button>
                @show_tooltip(__('lang_v1.recurring_invoice_help'))
            </div>
        </div>
    @endif
    <!-- Call restaurant module if defined -->
    @if (!empty($enabled_modules) && (in_array('tables', $enabled_modules) || in_array('service_staff', $enabled_modules)))
        <div id="restaurant_module_span" style="display: contents;">
            <div class="col-md-3"></div>
        </div>
    @endif

</div>

<!-- include module fields -->
@if (!empty($pos_module_data))
    @foreach ($pos_module_data as $key => $value)
        @if (!empty($value['view_path']) && $value['view_path'] !== 'facturacion::pos.document_selector')
            @includeIf($value['view_path'], ['view_data' => $value['view_data']])
        @endif
    @endforeach
@endif

<div class="row">
    <div class="col-sm-12 pos_product_div">
        <input type="hidden" name="sell_price_tax" id="sell_price_tax"
            value="{{ $business_details->sell_price_tax }}">

        <!-- Keeps count of product rows -->
        <input type="hidden" id="product_row_count" value="0">
        @php
            $hide_tax = '';
            if (session()->get('business.enable_inline_tax') == 0) {
                $hide_tax = 'hide';
            }
        @endphp
        <div class="table-responsive border rounded-3 bg-white">
        <table class="table table-sm align-middle table-hover mb-0" id="pos_table">
            <thead class="table-light">
                <tr>
                    <th class="text-center @if (!empty($pos_settings['inline_service_staff'])) col-md-3 @else col-md-4 @endif">
                        @lang('sale.product') @show_tooltip(__('lang_v1.tooltip_sell_product_column'))
                    </th>
                    <th class="text-center col-md-2">
                        @lang('sale.qty')
                    </th>
                    @if (!empty($pos_settings['inline_service_staff']))
                        <th class="text-center col-md-2">
                            @lang('restaurant.service_staff')
                        </th>
                    @endif
                    <th class="text-center col-md-2 {{ $hide_tax }}">
                        <span class="d-md-none">Precio unit.</span><span class="d-none d-md-inline">@lang('sale.price_inc_tax')</span>
                    </th>
                    <th class="text-center col-md-2">
                        @lang('sale.subtotal')
                    </th>
                    <th class="text-center"><i class="fas fa-trash-alt" aria-hidden="true"></i></th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
        </div>
    </div>
</div>
