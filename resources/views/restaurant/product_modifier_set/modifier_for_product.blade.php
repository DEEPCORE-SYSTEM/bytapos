@php
$id = 'modifier_' . $row_count . '_' . time();
@endphp
<div>
<span class="selected_modifiers">
@if(!empty($edit_modifiers) && !empty($product->modifiers) )
@include('restaurant.product_modifier_set.add_selected_modifiers', array('index' => $row_count, 'modifiers' => $product->modifiers ) )
@endif
</span>&nbsp;
<i class="fa fa-external-link-alt cursor-pointer text-primary select-modifiers-btn" title="@lang('restaurant.modifiers_for_product')" data-bs-toggle="modal" data-bs-target="#{{$id}}"></i>
</div>
<div class="modal fade modifier_modal" id="{{$id}}" tabindex="-1" role="dialog">
<div class="modal-dialog" role="document">
<div class="modal-content">
<div class="modal-header">
<h4 class="modal-title fs-5">@lang( 'restaurant.modifiers_for_product' ): <span class="text-success"></span>
</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
@if(!empty($product_ms))
<div class="accordion" id="accordion{{$id}}">
@foreach($product_ms as $modifier_set)
@php
$collapse_id = 'collapse'. $modifier_set->id . $id;
@endphp
<div class="card mb-2">
<div class="card-header" id="heading{{$collapse_id}}">
<h4 class="card-title fs-6 fw-semibold">
<a role="button" data-bs-toggle="collapse" data-bs-parent="#accordion{{$id}}"
href="#{{$collapse_id}}"
aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="{{$collapse_id}}">
{{$modifier_set->name}}
</a>
</h4>
</div>
<input type="hidden" class="modifiers_exist" value="true">
<input type="hidden" class="index" value="{{$row_count}}">
<div id="{{$collapse_id}}" class="collapse @if($loop->index==0) show @endif" aria-labelledby="heading{{$collapse_id}}">
<div class="card-body">
<div class="btn-group" role="group">
@foreach($modifier_set->variations as $modifier)
<input type="checkbox" class="btn-check" id="modifier_{{$id}}_{{$modifier->id}}" autocomplete="off"
value="{{$modifier->id}}" @if(!empty($edit_modifiers) && in_array($modifier->id, $product->modifiers_ids) ) checked @endif>
<label class="btn btn-sm btn-primary" for="modifier_{{$id}}_{{$modifier->id}}">
{{$modifier->name}}
</label>
@endforeach
</div>
</div>
</div>
</div>
@endforeach
</div>
@endif
</div>
<div class="modal-footer">
<button data-url="{{action('Restaurant\ProductModifierSetController@add_selected_modifiers')}}" type="button" class="btn btn-sm btn-primary add_modifier" data-bs-dismiss="modal">
@lang( 'messages.add' )</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang( 'messages.close' )</button>
</div>
</form>
</div>
</div>
</div>
<script type="text/javascript">
if( typeof $ !== 'undefined'){
$(document).ready(function(){
window.showBootstrapModal($('div#{{$id}}'));
});
}
</script>
