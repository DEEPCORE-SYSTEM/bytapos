@forelse($line_orders as $order)
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3 line_order_div">
        <div class="card h-100 border shadow-sm">
            <div class="card-header bg-body-tertiary py-2">
                <h5 class="card-title mb-0 text-center w-100">#{{$order->invoice_no}}</h5>
            </div>
            <div class="card-body p-2">
                <div class="table-responsive">
                    <table class="table table-sm align-middle m-0 border-0">
                        <tbody>
                            <tr><th class="text-nowrap">@lang('restaurant.placed_at')</th><td>{{@format_date($order->created_at)}} {{ @format_time($order->created_at)}}</td></tr>
                            <tr>
                                <th class="text-nowrap">@lang('restaurant.order_status')</th>
                                <td><span class="badge @if($order->res_order_status == 'cooked') text-bg-danger @elseif($order->res_order_status == 'served') text-bg-success @else text-bg-info @endif">@lang('restaurant.order_statuses.' . $order->res_line_order_status)</span></td>
                            </tr>
                            <tr><th class="text-nowrap">@lang('contact.customer')</th><td>{{$order->customer_name}}</td></tr>
                            <tr><th class="text-nowrap">@lang('restaurant.table')</th><td>{{$order->table_name}}</td></tr>
                            <tr><th class="text-nowrap">@lang('restaurant.service_staff')</th><td>{{$order->service_staff_name ?? ''}}</td></tr>
                            <tr><th class="text-nowrap">@lang('sale.location')</th><td>{{$order->business_location}}</td></tr>
                            <tr>
                                <th class="text-nowrap">@lang('sale.product')</th>
                                <td>
                                    {{$order->product_name}}
                                    @if($order->product_type == 'variable')
                                        - {{$order->product_variation_name}} - {{$order->variation_name}}
                                    @endif
                                    @if(!empty($order->modifiers) && count($order->modifiers) > 0)
                                        @foreach($order->modifiers as $key => $modifier)
                                            <br>{{$modifier->product->name ?? ''}}
                                            @if(!empty($modifier->variations))
                                                - {{$modifier->variations->name ?? ''}}
                                                @if(!empty($modifier->variations->sub_sku))
                                                    ({{$modifier->variations->sub_sku ?? ''}})
                                                @endif
                                            @endif
                                        @endforeach
                                    @endif
                                </td>
                            </tr>
                            <tr><th class="text-nowrap">@lang('lang_v1.quantity')</th><td>{{$order->quantity}}{{$order->unit}}</td></tr>
                            <tr><th class="text-nowrap">@lang('lang_v1.description')</th><td>{!! nl2br($order->sell_line_note ?? '') !!}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-body-tertiary p-2 d-grid gap-2">
                @if($orders_for == 'kitchen')
                    <a href="#" class="btn btn-sm btn-warning mark_as_cooked_btn" data-href="{{action('Restaurant\KitchenController@markAsCooked', [$order->id])}}"><i class="fa fa-check-square-o"></i> @lang('restaurant.mark_as_cooked')</a>
                @elseif($orders_for == 'waiter' && $order->res_order_status != 'served')
                    <a href="{{action('Restaurant\OrderController@markLineOrderAsServed', [$order->id])}}" class="btn btn-sm btn-warning mark_line_order_as_served"><i class="fa fa-check-square-o"></i> @lang('restaurant.mark_as_served')</a>
                @endif
                <button type="button" class="btn btn-sm btn-success print_line_order cursor-pointer" data-id="{{$order->id}}"><i class="fas fa-print"></i> @lang('messages.print')</button>
            </div>
        </div>
    </div>
@empty
    <div class="col-12">
        <div class="alert alert-light border text-center mb-0" role="status">
            <i class="fas fa-receipt me-1"></i> @lang('restaurant.no_orders_found')
        </div>
    </div>
@endforelse
