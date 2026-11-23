<div class="tab-pane
@if(!empty($view_type) &&  $view_type == 'subscriptions')
active
@else
''
@endif"
id="subscriptions_tab">
<div class="row">
<div class="col-md-12">
@component('components.widget')
<div class="col-md-3">
<div class="mb-3">
<label for="subscriptions_filter_date_range" class="form-label">@lang('report.date_range'):</label>
<input type="text" name="subscriptions_filter_date_range" id="subscriptions_filter_date_range"
class="form-control form-control-sm" placeholder="@lang('lang_v1.select_a_date_range')" readonly>
</div>
</div>
@endcomponent
</div>
</div>
<div class="row">
<div class="col-md-12">
@include('sale_pos.partials.subscriptions_table')
</div>
</div>
</div>
