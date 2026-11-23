<div class="modal-dialog" role="document">
<form action="{{ action('SellController@updateShipping', [$transaction->id]) }}" method="POST" id="edit_shipping_form">
@method('PUT')
@csrf	<div class="modal-content">
<div class="modal-header">
<h4 class="modal-title fs-5">@lang('lang_v1.edit_shipping') - @if($transaction->type == 'purchase_order') {{$transaction->ref_no}} @else {{$transaction->invoice_no}} @endif</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>

</div>
<div class="modal-body">
<div class="row">
<div class="col-md-6">
<div class="mb-3">
<label for="shipping_details" class="form-label">{{ __('sale.shipping_details') }}:*</label>
<textarea name="shipping_details" id="shipping_details" class="form-control form-control-sm" placeholder="{{ __('sale.shipping_details') }}" required rows="4">{{ !empty($transaction->shipping_details) ? $transaction->shipping_details : '' }}</textarea>
</div>
</div>
<div class="col-md-6">
<div class="mb-3">
<label for="shipping_address" class="form-label">{{ __('lang_v1.shipping_address') }}:</label>
<textarea name="shipping_address" id="shipping_address" class="form-control form-control-sm" placeholder="{{ __('lang_v1.shipping_address') }}" rows="4">{{ !empty($transaction->shipping_address) ? $transaction->shipping_address : '' }}</textarea>
</div>
</div>
<div class="col-md-6">
<div class="mb-3">
<label for="shipping_status" class="form-label">{{ __('lang_v1.shipping_status') }}:</label>
<select name="shipping_status" id="shipping_status" class="form-select form-select-sm">
<option value="">{{ __('messages.please_select') }}</option>
@foreach($shipping_statuses as $key => $status)
<option value="{{ $key }}" {{ !empty($transaction->shipping_status) && $transaction->shipping_status == $key ? 'selected' : '' }}>
{{ $status }}
</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-6">
<div class="mb-3">
<label for="delivered_to" class="form-label">{{ __('lang_v1.delivered_to') }}:</label>
<input type="text" name="delivered_to" id="delivered_to" class="form-control form-control-sm" placeholder="{{ __('lang_v1.delivered_to') }}" value="{{ !empty($transaction->delivered_to) ? $transaction->delivered_to : '' }}">
</div>
</div>
@php
$custom_labels = json_decode(session('business.custom_labels'), true);
$shipping_custom_label_1 = !empty($custom_labels['shipping']['custom_field_1']) ? $custom_labels['shipping']['custom_field_1'] : '';
$is_shipping_custom_field_1_required = !empty($custom_labels['shipping']['is_custom_field_1_required']) && $custom_labels['shipping']['is_custom_field_1_required'] == 1 ? true : false;
$shipping_custom_label_2 = !empty($custom_labels['shipping']['custom_field_2']) ? $custom_labels['shipping']['custom_field_2'] : '';
$is_shipping_custom_field_2_required = !empty($custom_labels['shipping']['is_custom_field_2_required']) && $custom_labels['shipping']['is_custom_field_2_required'] == 1 ? true : false;
$shipping_custom_label_3 = !empty($custom_labels['shipping']['custom_field_3']) ? $custom_labels['shipping']['custom_field_3'] : '';
$is_shipping_custom_field_3_required = !empty($custom_labels['shipping']['is_custom_field_3_required']) && $custom_labels['shipping']['is_custom_field_3_required'] == 1 ? true : false;
$shipping_custom_label_4 = !empty($custom_labels['shipping']['custom_field_4']) ? $custom_labels['shipping']['custom_field_4'] : '';
$is_shipping_custom_field_4_required = !empty($custom_labels['shipping']['is_custom_field_4_required']) && $custom_labels['shipping']['is_custom_field_4_required'] == 1 ? true : false;
$shipping_custom_label_5 = !empty($custom_labels['shipping']['custom_field_5']) ? $custom_labels['shipping']['custom_field_5'] : '';
$is_shipping_custom_field_5_required = !empty($custom_labels['shipping']['is_custom_field_5_required']) && $custom_labels['shipping']['is_custom_field_5_required'] == 1 ? true : false;
@endphp
@if(!empty($shipping_custom_label_1))
@php
$label_1 = $shipping_custom_label_1 . ':';
if($is_shipping_custom_field_1_required) {
$label_1 .= '*';
}
@endphp
<div class="col-md-6">
<div class="mb-3">
<label for="shipping_custom_field_1" class="form-label">{{ $label_1 }}</label>
<input type="text" name="shipping_custom_field_1" id="shipping_custom_field_1" class="form-control form-control-sm" placeholder="{{ $shipping_custom_label_1 }}" value="{{ !empty($transaction->shipping_custom_field_1) ? $transaction->shipping_custom_field_1 : '' }}" required="{{ $is_shipping_custom_field_1_required ? 'required' : '' }}">
</div>
</div>
@endif
@if(!empty($shipping_custom_label_2))
@php
$label_2 = $shipping_custom_label_2 . ':';
if($is_shipping_custom_field_2_required) {
$label_2 .= '*';
}
@endphp
<div class="col-md-6">
<div class="mb-3">
<label for="shipping_custom_field_2" class="form-label">{{ $label_2 }}</label>
<input type="text" name="shipping_custom_field_2" id="shipping_custom_field_2" class="form-control form-control-sm" placeholder="{{ $shipping_custom_label_2 }}" value="{{ !empty($transaction->shipping_custom_field_2) ? $transaction->shipping_custom_field_2 : '' }}" required="{{ $is_shipping_custom_field_2_required ? 'required' : '' }}">
</div>
</div>
@endif
@if(!empty($shipping_custom_label_3))
@php
$label_3 = $shipping_custom_label_3 . ':';
if($is_shipping_custom_field_3_required) {
$label_3 .= '*';
}
@endphp
<div class="col-md-6">
<div class="mb-3">
<label for="shipping_custom_field_3" class="form-label">{{ $label_3 }}</label>
<input type="text" name="shipping_custom_field_3" id="shipping_custom_field_3" class="form-control form-control-sm" placeholder="{{ $shipping_custom_label_3 }}" value="{{ !empty($transaction->shipping_custom_field_3) ? $transaction->shipping_custom_field_3 : '' }}" required="{{ $is_shipping_custom_field_3_required ? 'required' : '' }}">
</div>
</div>
@endif
@if(!empty($shipping_custom_label_4))
@php
$label_4 = $shipping_custom_label_4 . ':';
if($is_shipping_custom_field_4_required) {
$label_4 .= '*';
}
@endphp
<div class="col-md-6">
<div class="mb-3">
<label for="shipping_custom_field_4" class="form-label">{{ $label_4 }}</label>
<input type="text" name="shipping_custom_field_4" id="shipping_custom_field_4" class="form-control form-control-sm" placeholder="{{ $shipping_custom_label_4 }}" value="{{ !empty($transaction->shipping_custom_field_4) ? $transaction->shipping_custom_field_4 : '' }}" required="{{ $is_shipping_custom_field_4_required ? 'required' : '' }}">
</div>
</div>
@endif
@if(!empty($shipping_custom_label_5))
@php
$label_5 = $shipping_custom_label_5 . ':';
if($is_shipping_custom_field_5_required) {
$label_5 .= '*';
}
@endphp
<div class="col-md-6">
<div class="mb-3">
<label for="shipping_custom_field_5" class="form-label">{{ $label_5 }}</label>
<input type="text" name="shipping_custom_field_5" id="shipping_custom_field_5" class="form-control form-control-sm" placeholder="{{ $shipping_custom_label_5 }}" value="{{ !empty($transaction->shipping_custom_field_5) ? $transaction->shipping_custom_field_5 : '' }}" required="{{ $is_shipping_custom_field_5_required ? 'required' : '' }}">
</div>
</div>
@endif
<div class="clearfix"></div>
<div class="col-md-12">
<div class="mb-3">
<label for="shipping_note" class="form-label">{{ __('lang_v1.shipping_note') }}:</label>
<textarea name="shipping_note" id="shipping_note" class="form-control form-control-sm" placeholder="{{ __('lang_v1.shipping_note') }}" rows="4"></textarea>
</div>
</div>
<div class="col-md-12">
<div class="mb-3">
<label for="fileupload" class="form-label">
@lang('lang_v1.shipping_documents'):
</label>
<div class="dropzone" id="shipping_documents_dropzone"></div>
<input type="hidden" id="media_upload_url" value="{{route('attach.medias.to.model')}}">
<input type="hidden" id="model_id" value="{{$transaction->id}}">
<input type="hidden" id="model_type" value="App\Transaction">
<input type="hidden" id="model_media_type" value="shipping_document">
</div>
</div>
<div class="col-md-12">
@php
$medias = $transaction->media->where('model_media_type', 'shipping_document')->all();
@endphp
@include('sell.partials.media_table', ['medias' => $medias, 'delete' => true])
</div>
</div>
@if(!empty($activities))
<div class="row">
<div class="col-md-12">
<strong>{{ __('lang_v1.activities') }}:</strong><br>
@includeIf('activity_log.activities', ['activity_type' => 'sell'])
</div>
</div>
@endif
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">@lang('messages.update')</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.cancel')</button>
</div>
</form>
</div>
</div>
