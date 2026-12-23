@php
    $repair = [];
    if (!empty($view_data['job_sheet'])) {
        $repair['repair_job_sheet_id'] = $view_data['job_sheet']['id'];
        $repair['repair_due_date'] = $view_data['job_sheet']['delivery_date'];
        $repair['repair_completed_on'] = null;
        $repair['repair_warranty_id'] = null;
        $repair['repair_status_id'] = $view_data['job_sheet']['status_id'];
        $repair['repair_brand_id'] = $view_data['job_sheet']['brand_id'];
        $repair['repair_device_id'] = $view_data['job_sheet']['device_id'];
        $repair['repair_model_id'] = $view_data['job_sheet']['device_model_id'];
        $repair['repair_serial_no'] = $view_data['job_sheet']['serial_no'];
        $repair['repair_defects'] = $view_data['job_sheet']['defects'];
        $repair['res_waiter_id'] = $view_data['job_sheet']['service_staff'];
    } elseif (!empty($transaction)) {
        $repair['repair_due_date'] = $transaction['repair_due_date'];
        $repair['repair_completed_on'] = $transaction['repair_completed_on'];
        $repair['repair_warranty_id'] = $transaction['repair_warranty_id'];
        $repair['repair_status_id'] = $transaction['repair_status_id'];
        $repair['repair_brand_id'] = $transaction['repair_brand_id'];
        $repair['repair_device_id'] = $transaction['repair_device_id'];
        $repair['repair_model_id'] = $transaction['repair_model_id'];
        $repair['repair_serial_no'] = $transaction['repair_serial_no'];
        $repair['repair_defects'] = $transaction['repair_defects'];
    }
@endphp

<input type="hidden" name="has_module_data" value="true">


@if (!empty($view_data['parts']))
    <input type="hidden" id="pos_repair_parts_used" value="{{ json_encode($view_data['parts']) }}">
@endif

@if (!empty($view_data['job_sheet']['location_id']))
    <input type="hidden" id="job_sheet_location_id" value="{{ $view_data['job_sheet']['location_id'] }}">
@endif


<input type="hidden" id="repair_transaction_id" value="@if (!empty($transaction->id)) {{ $transaction->id }} @endif">
<input type="hidden" id="repair_job_sheet_id" name="repair_job_sheet_id"
    value="@if (!empty($repair['repair_job_sheet_id'])) {{ $repair['repair_job_sheet_id'] }} @endif">

{{-- Servicio / mano de obra: no es un producto, solo un precio que se guarda con la venta (una por venta). --}}
<input type="hidden" name="repair_service_managed" value="1">
<input type="hidden" id="repair_service_existing_price"
    value="{{ (isset($transaction) && $transaction instanceof \App\Models\Transaction && !empty($transaction->service_line)) ? (float) $transaction->service_line->unit_price_inc_tax : '' }}">
<input type="hidden" id="repair_service_existing_description" value="{{ isset($transaction) ? ($transaction->service_line->description ?? '') : '' }}">
<div class="mb-3 d-print-none">
    <button type="button" id="add_repair_labor" class="btn btn-outline-primary btn-sm">
        <i class="fas fa-plus me-1" aria-hidden="true"></i><span id="add_repair_labor_text">Agregar servicio / mano de obra</span>
    </button>
</div>
<div class="modal fade" id="repair_labor_modal" tabindex="-1" aria-labelledby="repair_labor_modal_title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="repair_labor_modal_title">Servicio / mano de obra</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <div class="modal-body"><label for="repair_labor_description" class="form-label">Descripción del trabajo realizado (opcional)</label><input type="text" id="repair_labor_description" class="form-control mb-3" maxlength="255" placeholder="Servicio"><label for="repair_labor_price" class="form-label">Precio</label><input type="number" id="repair_labor_price" class="form-control" min="0.01" step="0.01" inputmode="decimal" required><div id="repair_labor_error" class="text-danger small mt-2" role="alert" hidden></div></div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button><button type="button" id="confirm_repair_labor" class="btn btn-primary">Aceptar</button></div>
    </div></div>
</div>

@if (!empty($repair['res_waiter_id']))
    <input type="hidden" id="repair_technician" value="{{ $repair['res_waiter_id'] }}">
@endif


<div class="row">

    <div class="col-sm-4">
        <div class="mb-3">
            <label for="repair_due_date" class="form-label">{{ __('repair::lang.delivery_date') }}:</label>
            <small class="text-muted">{{ __('repair::lang.repair_due_date_tooltip') }}</small>
            <div class="input-group input-group-sm">
                <span class="input-group-text">
                    <i class="fa fa-calendar"></i>
                </span>
                <input type="text" name="repair_due_date" id="repair_due_date" class="form-control form-control-sm" readonly
                    value="{{ !empty($repair['repair_due_date']) ? format_date($repair['repair_due_date'], true) : '' }}">
                <span class="input-group-text">
                    <i class="fas fa-times-circle cursor-pointer clear_repair_due_date"></i>
                </span>
            </div>
        </div>
    </div>


    <div class="col-sm-4">
        <div class="mb-3">
            <label for="repair_completed_on" class="form-label">{{ __('repair::lang.repair_completed_on') }}:</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text">
                    <i class="fa fa-calendar"></i>
                </span>
                <input type="text" name="repair_completed_on" id="repair_completed_on" class="form-control form-control-sm" readonly
                    value="{{ !empty($repair['repair_completed_on']) ? format_date($repair['repair_completed_on'], true) : '' }}">
                <span class="input-group-text">
                    <i class="fas fa-times-circle cursor-pointer clear_repair_completed_on"></i>
                </span>
            </div>
        </div>
    </div>


    @if (!empty($view_data['warranties']))
        <div class="col-sm-4">
            <div class="mb-3">
                <label for="repair_warranty_id" class="form-label">{{ __('lang_v1.warranty') }}:</label>
                <select name="repair_warranty_id" id="repair_warranty_id" class="form-select form-select-sm select2 w-100">
                    <option value="">{{ __('messages.please_select') }}</option>
                    @foreach ($view_data['warranties'] as $id => $warranty)
                        <option value="{{ $id }}"
                            {{ !empty($repair['repair_warranty_id']) && $repair['repair_warranty_id'] == $id ? 'selected' : '' }}>
                            {{ $warranty }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    @endif


    <div class="col-sm-4">
        <div class="mb-3">
            <label for="repair_status_id" class="form-label">{{ __('sale.status') }}:</label>
            <select name="repair_status_id" id="repair_status_id" class="form-select form-select-sm" required>

            </select>
        </div>
    </div>
</div>


<div class="row">

    <div class="col-sm-4">
        <div class="mb-3">
            <label for="repair_brand_id" class="form-label">{{ __('product.brand') }}:</label>
            <select name="repair_brand_id" id="repair_brand_id" class="form-select form-select-sm select2 w-100">
                <option value="">{{ __('messages.please_select') }}</option>
                @foreach ($view_data['brands'] as $id => $brand)
                    <option value="{{ $id }}"
                        {{ !empty($repair['repair_brand_id']) && $repair['repair_brand_id'] == $id ? 'selected' : '' }}>
                        {{ $brand }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>


    <div class="col-sm-4">
        <div class="mb-3">
            <label for="repair_device_id" class="form-label">{{ __('repair::lang.device') }}:</label>
            <select name="repair_device_id" id="repair_device_id" class="form-select form-select-sm select2 w-100">
                <option value="">{{ __('messages.please_select') }}</option>
                @foreach ($view_data['devices'] as $id => $device)
                    <option value="{{ $id }}"
                        {{ !empty($repair['repair_device_id']) && $repair['repair_device_id'] == $id ? 'selected' : '' }}>
                        {{ $device }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>


    <div class="col-sm-4">
        <div class="mb-3">
            <label for="repair_model_id" class="form-label">{{ __('repair::lang.device_model') }}:</label>
            <select name="repair_model_id" id="repair_model_id" class="form-select form-select-sm select2 w-100">
                <option value="">{{ __('messages.please_select') }}</option>
                @foreach ($view_data['device_models'] as $id => $model)
                    <option value="{{ $id }}"
                        {{ !empty($repair['repair_model_id']) && $repair['repair_model_id'] == $id ? 'selected' : '' }}>
                        {{ $model }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
</div>


<div class="row">

    <div class="col-sm-4">
        <div class="mb-3">
            <label for="repair_serial_no" class="form-label">{{ __('repair::lang.serial_no') }}:</label>
            <input type="text" name="repair_serial_no" id="repair_serial_no" class="form-control form-control-sm"
                placeholder="{{ __('repair::lang.serial_no') }}"
                value="{{ !empty($repair['repair_serial_no']) ? $repair['repair_serial_no'] : '' }}">
        </div>
    </div>


    <div class="col-sm-6 mt-3">
        <div class="btn-group mt-1" role="group">

            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal"
                data-bs-target="#checklist_modal">
                <i class="fa fa-plus"></i> {{ __('repair::lang.pre_repair_checklist') }}
            </button>


            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal"
                data-bs-target="#security_modal">
                <i class="fa fa-lock"></i> {{ __('repair::lang.security') }}
            </button>
        </div>
    </div>
</div>


<div class="row">
    <div class="col-sm-6">
        <div class="mb-3">
            <label for="repair_defects" class="form-label">{{ __('repair::lang.problem_reported_by_customer') }}:</label>
            <textarea name="repair_defects" id="repair_defects" class="form-control form-control-sm tags-look" rows="3">
                {{ !empty($repair['repair_defects']) ? $repair['repair_defects'] : '' }}
            </textarea>
        </div>
    </div>
</div>



@include('repair::repair.partials.security_modal')
@include('repair::repair.partials.checklist_modal')

<style type="text/css">
    #product_category_div,
    #feature_product_div,
    #product_brand_div {
        display: none !important;
    }
</style>
