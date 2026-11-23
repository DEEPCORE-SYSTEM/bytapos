<div class="table-responsive">
<table class="table table-sm align-middle table-striped table-hover table-text-center w-100" id="profit_by_day_table">
<thead>
<tr>
<th>@lang('lang_v1.days')</th>
<th>@lang('lang_v1.gross_profit')</th>
</tr>
</thead>
<tbody>
@foreach($days as $day)
<tr>
<td>@lang('lang_v1.' . $day)</td>
<td><span class="display_currency gross-profit" data-currency_symbol="true" data-orig-value="{{$profits[$day] ?? 0}}">{{$profits[$day] ?? 0}}</span></td>
</tr>
@endforeach
</tbody>
<tfoot>
<tr class="bg-body-secondary fs-6 footer-total">
<td><strong>@lang('sale.total'):</strong></td>
<td><span class="display_currency footer_total" data-currency_symbol ="true"></span></td>
</tr>
</tfoot>
</table>
</div>
