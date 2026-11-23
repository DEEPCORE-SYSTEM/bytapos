<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('ExpenseCategoryController@update', [$expense_category->id]) }}" method="POST"
id="expense_category_add_form">
@csrf
@method('PUT')
<div class="modal-header">
<h5 class="modal-title">@lang('expense.edit_expense_category')</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="mb-3">
<label for="name" class="form-label">@lang('expense.category_name'):</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" required
placeholder="@lang('expense.category_name')" value="{{ $expense_category->name }}">
</div>
<div class="mb-3">
<label for="code" class="form-label">@lang('expense.category_code'):</label>
<input type="text" name="code" id="code" class="form-control form-control-sm"
placeholder="@lang('expense.category_code')" value="{{ $expense_category->code }}">
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">@lang('messages.update')</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
</div>
</form>
</div>
</div>
