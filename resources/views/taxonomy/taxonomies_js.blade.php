<script type="text/javascript">
$(document).ready( function() {
function getTaxonomiesIndexPage () {
var data = {category_type : $('#category_type').val()};
$.ajax({
method: "GET",
dataType: "html",
url: '/taxonomies-ajax-index-page',
data: data,
async: false,
success: function(result){
$('.taxonomy_body').html(result);
}
});
}
function initializeTaxonomyDataTable() {
if ($('#category_table').length) {
var category_type = $('#category_type').val();
category_table = $('#category_table').DataTable({
processing: true,
serverSide: true,
ajax: '/taxonomies?type=' + category_type,
columns: [
{ data: 'name', name: 'name' },
@if($cat_code_enabled)
{ data: 'short_code', name: 'short_code' },
@endif
{ data: 'description', name: 'description' },
{ data: 'action', name: 'action', orderable: false, searchable: false},
],
});
}
}
@if(empty(request()->get('type')))
getTaxonomiesIndexPage();
@endif
initializeTaxonomyDataTable();
});
$(document).on('submit', 'form#category_add_form', function(e) {
e.preventDefault();
var form = $(this);
var data = form.serialize();
$.ajax({
method: 'POST',
url: $(this).attr('action'),
dataType: 'json',
data: data,
beforeSend: function(xhr) {
__disable_submit_button(form.find('button[type="submit"]'));
},
success: function(result) {
if (result.success === true) {
window.hideBootstrapModal($('div.category_modal'));
toastr.success(result.msg);
category_table.ajax.reload();
} else {
toastr.error(result.msg);
}
},
error: function(xhr) {
toastr.error(xhr.responseJSON && xhr.responseJSON.message
? xhr.responseJSON.message
: 'No se pudo guardar la categoría.');
},
complete: function() {
form.find('button[type="submit"]').prop('disabled', false);
},
});
});
$(document).on('click', 'button.edit_category_button', function() {
$('div.category_modal').load($(this).data('href'), function() {
window.showBootstrapModal($(this));
$('form#category_edit_form').submit(function(e) {
e.preventDefault();
var form = $(this);
var data = form.serialize();
$.ajax({
method: 'POST',
url: $(this).attr('action'),
dataType: 'json',
data: data,
beforeSend: function(xhr) {
__disable_submit_button(form.find('button[type="submit"]'));
},
success: function(result) {
if (result.success === true) {
window.hideBootstrapModal($('div.category_modal'));
toastr.success(result.msg);
category_table.ajax.reload();
} else {
toastr.error(result.msg);
}
},
error: function(xhr) {
toastr.error(xhr.responseJSON && xhr.responseJSON.message
? xhr.responseJSON.message
: 'No se pudo actualizar la categoría.');
},
complete: function() {
form.find('button[type="submit"]').prop('disabled', false);
},
});
});
});
});
$(document).on('click', 'button.delete_category_button', function() {
swal({
title: LANG.sure,
icon: 'warning',
buttons: true,
dangerMode: true,
}).then(willDelete => {
if (willDelete) {
var href = $(this).data('href');
var data = $(this).serialize();
$.ajax({
method: 'DELETE',
url: href,
dataType: 'json',
data: data,
success: function(result) {
if (result.success === true) {
toastr.success(result.msg);
category_table.ajax.reload();
} else {
toastr.error(result.msg);
}
},
error: function(xhr) {
toastr.error(xhr.responseJSON && xhr.responseJSON.message
? xhr.responseJSON.message
: 'No se pudo eliminar la categoría.');
},
});
}
});
});
</script>
