<div class="modal-dialog" role="document">
<div class="modal-content">
<form action="{{ action('ExpenseCategoryController@store') }}" method="POST" id="expense_category_add_form">
@csrf
<div class="modal-header">
<h5 class="modal-title">{{ __('expense.add_expense_category') }}</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div class="mb-3">
<label for="name" class="form-label">{{ __('expense.category_name') }}:*</label>
<input type="text" name="name" id="name" class="form-control form-control-sm" required
placeholder="{{ __('expense.category_name') }}">
</div>
<div class="mb-3">
<label for="code" class="form-label">{{ __('expense.category_code') }}:</label>
<input type="text" name="code" id="code" class="form-control form-control-sm"
placeholder="{{ __('expense.category_code') }}">
</div>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary">{{ __('messages.save') }}</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.close') }}</button>
</div>
</form>
</div>
</div>
