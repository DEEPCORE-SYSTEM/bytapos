<div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
    <div class="modal-content">
        <div class="modal-header py-2">
            <h4 class="modal-title fs-5">@lang('lang_v1.suspended_sales')</h4>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
            <div class="row g-3">
                @php
                    $subtype = '';
                    if (!empty($transaction_sub_type)) {
                        $subtype = '?sub_type='.$transaction_sub_type;
                    }
                @endphp
                @forelse($sales as $sale)
                    @if($sale->is_suspend)
                        <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                            <div class="card h-100 border-warning shadow-sm">
                                <div class="card-header bg-warning-subtle py-2 text-center">
                                    <strong>{{$sale->invoice_no}}</strong>
                                    <div class="small text-body-secondary">{{@format_date($sale->transaction_date)}}</div>
                                </div>
                                <div class="card-body p-3">
                                    @if(!empty($sale->additional_notes))
                                        <p class="small text-body-secondary mb-2"><i class="fa fa-edit me-1"></i>{{$sale->additional_notes}}</p>
                                    @endif
                                    <dl class="row gx-2 gy-1 small mb-0">
                                        <dt class="col-5"><i class="fa fa-user me-1"></i>@lang('contact.customer')</dt>
                                        <dd class="col-7 mb-0 text-break">{{$sale->name}}</dd>
                                        <dt class="col-5"><i class="fa fa-cubes me-1"></i>@lang('lang_v1.total_items')</dt>
                                        <dd class="col-7 mb-0">{{count($sale->sell_lines)}}</dd>
                                        <dt class="col-5"><i class="fas fa-money-bill-alt me-1"></i>@lang('sale.total')</dt>
                                        <dd class="col-7 mb-0 fw-semibold"><span class="display_currency" data-currency_symbol=true>{{$sale->final_total}}</span></dd>
                                        @if($is_tables_enabled && !empty($sale->table->name))
                                            <dt class="col-5">@lang('restaurant.table')</dt>
                                            <dd class="col-7 mb-0">{{$sale->table->name}}</dd>
                                        @endif
                                        @if($is_service_staff_enabled && !empty($sale->service_staff))
                                            <dt class="col-5">@lang('restaurant.service_staff')</dt>
                                            <dd class="col-7 mb-0 text-break">{{$sale->service_staff->user_full_name}}</dd>
                                        @endif
                                    </dl>
                                </div>
                                <div class="card-footer bg-body-tertiary p-2 d-flex gap-2">
                                    <a href="{{action('SellPosController@edit', ['id' => $sale->id]).$subtype}}" class="btn btn-sm btn-primary flex-fill">
                                        <i class="fas fa-pen me-1"></i>@lang('sale.edit_sale')
                                    </a>
                                    <a href="{{action('SellPosController@destroy', ['id' => $sale->id])}}" class="btn btn-sm btn-danger flex-fill delete-sale is_suspended">
                                        <i class="fas fa-trash me-1"></i>@lang('messages.delete')
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endif
                @empty
                    <div class="col-12">
                        <div class="alert alert-light border text-center mb-0" role="status">@lang('purchase.no_records_found')</div>
                    </div>
                @endforelse
            </div>
        </div>
        <div class="modal-footer py-2">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
        </div>
    </div>
</div>
