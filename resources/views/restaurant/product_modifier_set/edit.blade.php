<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('Restaurant\ProductModifierSetController@update', [$modifer_set->id]) }}" method="POST" id="table_add_form">
@csrf
<div class="modal-header">
<h4 class="modal-title fs-5">@lang( 'restaurant.products_for_modifier' ): <span class="text-success">{{$modifer_set->name}}</span>
</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="row">
<div class="col-sm-12">
<div class="mb-3">
<input type="text" name="name" id="search_product" class="form-control form-control-sm" placeholder="{{ __('lang_v1.search_product_placeholder') }}">
</div>
</div>
<div class="col-sm-12">
<table class="table align-middle table-sm" id="add-modifier-table">
<thead>
<tr>
<th>@lang( 'restaurant.products')</th>
<th>&nbsp;</th>
</tr>
</thead>
<tbody>
@foreach($modifer_set->modifier_products as $product)
<tr>
<td>{{$product->name}} ({{$product->sku}})</td>
<input type="hidden" name="products[]" value="{{$product->id}}">
<td><button type="button" class="btn btn-danger btn-sm remove_modifier_product"><i class="fa fa-times"></i></button></td>
</tr>
@endforeach
</tbody>
</table>
</div>
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">@lang( 'messages.save' )</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang( 'messages.close' )</button>
</div>
</form>
</div>
</div>
<script type="text/javascript">
$(document).ready(function(){
$( "#search_product" ).autocomplete({
source: function(request, response) {
$.getJSON("/products/list-no-variation", { term: request.term }, response);
},
minLength: 2,
appendTo: "#table_add_form",
response: function(event,ui) {
if (ui.content.length == 1)
{
ui.item = ui.content[0];
if(ui.item.qty_available > 0){
$(this).data('ui-autocomplete')._trigger('select', 'autocompleteselect', ui);
$(this).autocomplete('close');
}
} else if (ui.content.length == 0) {
swal(LANG.no_products_found)
.then((value) => {
$('input#search_product').select();
});
}
},
select: function( event, ui ) {
add_product_row(ui.item.product_id);
}
})
.autocomplete( "instance" )._renderItem = function( ul, item ) {
var string =  "<div>" + item.name;
string += ' (' + item.sku + ')' + "</div>";
return $( "<li>" ).append(string).appendTo( ul );
};
});
function add_product_row(product_id){
$.ajax({
method: "GET",
url: '/modules/product-modifiers/product-row/' + product_id,
dataType: "html",
success: function(result){
$('table#add-modifier-table').append(result);
}
});
}
</script>
