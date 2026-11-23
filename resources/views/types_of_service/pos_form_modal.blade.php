<div class="modal-dialog" role="document">
<div class="modal-content">
<div class="modal-header">
<h5 class="modal-title">{{ $types_of_service->name }}</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="row g-3">
<div class="col-12">
@php
$packing_charge = !empty($transaction) ? $transaction->packing_charge : $types_of_service->packing_charge;
$packing_charge_type = !empty($transaction) ? $transaction->packing_charge_type : $types_of_service->packing_charge_type;
@endphp
<label for="packing_charge" class="form-label">{{ __('lang_v1.packing_charge') }}:</label>
<div class="input-group input-group-sm">
<input type="text" name="packing_charge" id="packing_charge"
class="form-control form-control-sm input_number"
placeholder="{{ __('lang_v1.packing_charge') }}"
value="{{ @num_format($packing_charge) }}">
@if($packing_charge_type == 'percent')
<span class="input-group-text">%</span>
@endif
<input type="hidden" name="packing_charge_type" id="packing_charge_type" value="{{ $packing_charge_type }}">
</div>
</div>
@if($types_of_service->enable_custom_fields == 1)
@php
$custom_labels = json_decode(session('business.custom_labels'), true);
$service_custom_field_1 = $custom_labels['types_of_service']['custom_field_1'] ?? __('lang_v1.service_custom_field_1');
$service_custom_field_2 = $custom_labels['types_of_service']['custom_field_2'] ?? __('lang_v1.service_custom_field_2');
$service_custom_field_3 = $custom_labels['types_of_service']['custom_field_3'] ?? __('lang_v1.service_custom_field_3');
$service_custom_field_4 = $custom_labels['types_of_service']['custom_field_4'] ?? __('lang_v1.service_custom_field_4');
$service_custom_field_5 = $custom_labels['types_of_service']['custom_field_5'] ?? __('lang_v1.custom_field', ['number' => 5]);
$service_custom_field_6 = $custom_labels['types_of_service']['custom_field_6'] ?? __('lang_v1.custom_field', ['number' => 6]);
@endphp
<div class="col-md-6">
<label for="service_custom_field_1" class="form-label">{{ $service_custom_field_1 }}:</label>
<input type="text" name="service_custom_field_1" id="service_custom_field_1"
class="form-control form-control-sm" placeholder="{{ $service_custom_field_1 }}"
value="{{ old('service_custom_field_1', $transaction->service_custom_field_1 ?? '') }}">
</div>
<div class="col-md-6">
<label for="service_custom_field_2" class="form-label">{{ $service_custom_field_2 }}:</label>
<input type="text" name="service_custom_field_2" id="service_custom_field_2"
class="form-control form-control-sm" placeholder="{{ $service_custom_field_2 }}"
value="{{ old('service_custom_field_2', $transaction->service_custom_field_2 ?? '') }}">
</div>
<div class="col-md-6">
<label for="service_custom_field_3" class="form-label">{{ $service_custom_field_3 }}:</label>
<input type="text" name="service_custom_field_3" id="service_custom_field_3"
class="form-control form-control-sm" placeholder="{{ $service_custom_field_3 }}"
value="{{ old('service_custom_field_3', $transaction->service_custom_field_3 ?? '') }}">
</div>
<div class="col-md-6">
<label for="service_custom_field_4" class="form-label">{{ $service_custom_field_4 }}:</label>
<input type="text" name="service_custom_field_4" id="service_custom_field_4"
class="form-control form-control-sm" placeholder="{{ $service_custom_field_4 }}"
value="{{ old('service_custom_field_4', $transaction->service_custom_field_4 ?? '') }}">
</div>
<div class="col-md-6">
<label for="service_custom_field_5" class="form-label">{{ $service_custom_field_5 }}:</label>
<input type="text" name="service_custom_field_5" id="service_custom_field_5"
class="form-control form-control-sm" placeholder="{{ $service_custom_field_5 }}"
value="{{ old('service_custom_field_5', $transaction->service_custom_field_5 ?? '') }}">
</div>
<div class="col-md-6">
<label for="service_custom_field_6" class="form-label">{{ $service_custom_field_6 }}:</label>
<input type="text" name="service_custom_field_6" id="service_custom_field_6"
class="form-control form-control-sm" placeholder="{{ $service_custom_field_6 }}"
value="{{ old('service_custom_field_6', $transaction->service_custom_field_6 ?? '') }}">
</div>
@endif
</div>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.close') }}</button>
</div>
</div>
</div>
