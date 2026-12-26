@extends('layouts.app')
@section('title', __('cash_register.open_cash_register'))
@section('content')
<style type="text/css">
</style>
<section class="app-content-header">
<h1 class="mb-0 fs-3">@lang('cash_register.open_cash_register')</h1>
</section>
<section class="app-content">
<form action="{{ action('CashRegisterController@store') }}" method="POST" id="add_cash_register_form">
@csrf
<div class="card">
<div class="card-body">
<br><br><br>
<input type="hidden" name="sub_type" value="{{ $sub_type }}">
<input type="hidden" name="job_sheet_id" value="{{ $job_sheet_id }}">
<div class="row">
@if ($business_locations->count() > 0)
<div class="col-sm-8 offset-sm-2">
<div class="mb-3">
<label for="amount" class="form-label">@lang('cash_register.cash_in_hand') *</label>
<input type="text" name="amount" id="amount" class="form-control form-control-sm input_number"
placeholder="@lang('cash_register.enter_amount')" required>
</div>
</div>
@if (count($business_locations) > 1)
<div class="clearfix"></div>
<div class="col-sm-8 offset-sm-2">
<div class="mb-3">
<label for="location_id" class="form-label">@lang('business.business_location') *</label>
<select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100" required>
<option value="">@lang('lang_v1.select_location')</option>
@foreach ($business_locations as $id => $location)
<option value="{{ $id }}" @selected($id == $location_id)>{{ $location }}</option>
@endforeach
</select>
</div>
</div>
@else
<input type="hidden" name="location_id"
value="{{ array_key_first($business_locations->toArray()) }}">
@endif
<div class="col-sm-8 offset-sm-2">
<button type="submit" class="btn btn-sm btn-primary float-end">@lang('cash_register.open_register')</button>
</div>
@else
<div class="col-sm-8 offset-sm-2 text-center">
<h3 class="fs-5 fw-semibold">@lang('lang_v1.no_location_access_found')</h3>
</div>
@endif
</div>
<br><br><br>
</div>
</div>
</form>
</section>
@endsection
