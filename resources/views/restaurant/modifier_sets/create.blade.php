<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('Restaurant\ModifierSetsController@store') }}" method="POST" id="table_add_form" data-skip-choices data-settings-form>
@csrf
<div class="modal-header">
<h4 class="modal-title fs-5">{{ __('restaurant.add_modifier') }}</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="row">
<div class="col-sm-12">
<div class="mb-3">
<label for="name" class="form-label">{{ __('restaurant.modifier_set') }}:*</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" required placeholder="{{ __('lang_v1.name') }}">
</div>
</div>
<div class="col-sm-12">
<h4 class="fs-6 fw-semibold">{{ __('restaurant.modifiers') }}</h4>
</div>
<div class="col-sm-12">
<table class="table align-middle table-sm" id="add-modifier-table">
<thead>
<tr>
<th>{{ __('restaurant.modifier') }}</th>
<th>
{{ __('lang_v1.price') }}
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
</td>';
$html_other_row = $html . '<td>
<button class="btn btn-danger btn-sm float-end remove-modifier-row" type="button"><i class="fa fa-minus"></i></button>
</td>
</tr>';
$html_first_row = $html . "<td>
<button class='btn btn-primary btn-sm float-end add-modifier-row' type='button'
data-bs-html='{{ $html_other_row }}'>
<i class='fa fa-plus'></i></button>
</td>
</tr>";
@endphp
</th>
<th>&nbsp;</th>
</tr>
</thead>
<tbody>
{!! $html_first_row !!}
</tbody>
</table>
</div>
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">{{ __('messages.save') }}</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.close') }}</button>
</div>
</form>
</div>
</div>
