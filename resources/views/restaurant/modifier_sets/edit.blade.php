<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('Restaurant\ModifierSetsController@update', [$modifer_set->id]) }}" method="POST" id="edit_form" data-skip-choices data-settings-form>
@csrf
@method('PUT')
<div class="modal-header">
<h4 class="modal-title fs-5">@lang( 'restaurant.edit_modifier' )</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="row">
<div class="col-sm-12">
<div class="mb-3">
<label for="name" class="form-label">{{ __('restaurant.modifier_set') }}:*</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" required
placeholder="{{ __('lang_v1.name') }}" value="{{ old('name', $modifer_set->name ?? '') }}">
</div>
</div>
<div class="col-sm-12">
<h4 class="fs-6 fw-semibold">@lang( 'restaurant.modifiers' )</h4>
</div>
<div class="col-sm-12">
<table class="table align-middle table-sm" id="add-modifier-table">
<thead>
<tr>
<th>@lang( 'restaurant.modifier')</th>
<th>
@lang( 'lang_v1.price')
@php
$html = '<tr><td>
<div class="mb-3">
<input type="text" name="modifier_name[]"
class="form-control form-control-sm"
placeholder="' . __( 'lang_v1.name' ) . '" required>
</div>
</td>
<td>
<div class="mb-3">
<input type="text" name="modifier_price[]" class="form-control form-control-sm input_number"
placeholder="' . __( 'lang_v1.price' ) . '" required>
</div>
</td>
<td>
<button class="btn btn-danger btn-sm float-end remove-modifier-row" type="button"><i class="fa fa-minus"></i></button>
</td>
</tr>';
@endphp
</th>
<th>&nbsp;</th>
</tr>
</thead>
<tbody>
@foreach($modifer_set->variations as $modifier)
<tr>
<td>
<div class="mb-3">
<input type="text" name="modifier_name_edit[{{$modifier->id}}]"
class="form-control form-control-sm" value="{{$modifier->name}}" placeholder="@lang( 'lang_v1.name' )" required>
</div>
</td>
<td>
<div class="mb-3">
<input type="text" name="modifier_price_edit[{{$modifier->id}}]"
class="form-control form-control-sm input_number" value="{{@num_format($modifier->sell_price_inc_tax)}}" placeholder="@lang( 'lang_v1.price' )" required>
</div>
</td>
<td>
@if(!$loop->first)
<button class="btn btn-danger btn-sm float-end remove-modifier-row" type="button"><i class="fa fa-minus"></i></button>
@else
<button class="btn btn-primary btn-sm float-end add-modifier-row" type="button" data-bs-html="{{ $html }}">
<i class="fa fa-plus"></i>
</button>
@endif
</td>
</tr>
@endforeach
</tbody>
</table>
</div>
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">@lang( 'messages.update' )</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang( 'messages.close' )</button>
</div>
</form>
</div>
</div>
