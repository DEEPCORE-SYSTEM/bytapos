@extends('layouts.app')
@section('title', __('expense.expense_categories'))
@section('content')
<section class="app-content-header">
<div class="container-fluid">
<h1 class="mb-0 fs-3">@lang( 'expense.expense_categories' )</h1>
<p class="text-body-secondary mb-0">@lang( 'expense.manage_your_expense_categories' )</p>
</div>
</section>
<section class="app-content">
<div class="container-fluid">
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __( 'expense.all_your_expense_categories' )])
@slot('tool')
<div class="card-tools">
<button type="button" class="btn btn-sm btn-primary btn-modal"
data-href="{{action('ExpenseCategoryController@create')}}"
data-container=".expense_category_modal">
<i class="fa fa-plus"></i> @lang( 'messages.add' )</button>
</div>
@endslot
<div class="table-responsive">
<table class="table table-sm table-striped table-hover align-middle" id="expense_category_table">
<thead>
<tr>
<th>@lang( 'expense.category_name' )</th>
<th>@lang( 'expense.category_code' )</th>
<th>@lang( 'messages.action' )</th>
</tr>
</thead>
</table>
</div>
@endcomponent
<div class="modal fade expense_category_modal" tabindex="-1" role="dialog"
aria-labelledby="gridSystemModalLabel">
</div>
</div>
</section>
@endsection
