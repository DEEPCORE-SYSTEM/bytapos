
<div class="pos-tab-content">
    <div class="row">
        
        <div class="col-sm-4">
            <div class="mb-3">
                @php
                    $purchase_prefix = !empty($business->ref_no_prefixes['purchase']) ? $business->ref_no_prefixes['purchase'] : '';
                @endphp
                <label for="ref_no_prefixes_purchase" class="form-label">{{ __('lang_v1.purchase') }}:</label>
                <input type="text" 
                       name="ref_no_prefixes[purchase]" 
                       id="ref_no_prefixes_purchase"
                       class="form-control form-control-sm" 
                       value="{{ $purchase_prefix }}">
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                @php
                    $purchase_return = !empty($business->ref_no_prefixes['purchase_return']) ? $business->ref_no_prefixes['purchase_return'] : '';
                @endphp
                <label for="ref_no_prefixes_purchase_return" class="form-label">{{ __('lang_v1.purchase_return') }}:</label>
                <input type="text" 
                       name="ref_no_prefixes[purchase_return]" 
                       id="ref_no_prefixes_purchase_return"
                       class="form-control form-control-sm" 
                       value="{{ $purchase_return }}">
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                @php
                    $purchase_order_prefix = !empty($business->ref_no_prefixes['purchase_order']) ? $business->ref_no_prefixes['purchase_order'] : '';
                @endphp
                <label for="ref_no_prefixes_purchase_order" class="form-label">{{ __('lang_v1.purchase_order') }}:</label>
                <input type="text" 
                       name="ref_no_prefixes[purchase_order]" 
                       id="ref_no_prefixes_purchase_order"
                       class="form-control form-control-sm" 
                       value="{{ $purchase_order_prefix }}">
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                @php
                    $stock_transfer_prefix = !empty($business->ref_no_prefixes['stock_transfer']) ? $business->ref_no_prefixes['stock_transfer'] : '';
                @endphp
                <label for="ref_no_prefixes_stock_transfer" class="form-label">{{ __('lang_v1.stock_transfer') }}:</label>
                <input type="text" 
                       name="ref_no_prefixes[stock_transfer]" 
                       id="ref_no_prefixes_stock_transfer"
                       class="form-control form-control-sm" 
                       value="{{ $stock_transfer_prefix }}">
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                @php
                    $stock_adjustment_prefix = !empty($business->ref_no_prefixes['stock_adjustment']) ? $business->ref_no_prefixes['stock_adjustment'] : '';
                @endphp
                <label for="ref_no_prefixes_stock_adjustment" class="form-label">{{ __('stock_adjustment.stock_adjustment') }}:</label>
                <input type="text" 
                       name="ref_no_prefixes[stock_adjustment]" 
                       id="ref_no_prefixes_stock_adjustment"
                       class="form-control form-control-sm" 
                       value="{{ $stock_adjustment_prefix }}">
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                @php
                    $sell_return_prefix = !empty($business->ref_no_prefixes['sell_return']) ? $business->ref_no_prefixes['sell_return'] : '';
                @endphp
                <label for="ref_no_prefixes_sell_return" class="form-label">{{ __('lang_v1.sell_return') }}:</label>
                <input type="text" 
                       name="ref_no_prefixes[sell_return]" 
                       id="ref_no_prefixes_sell_return"
                       class="form-control form-control-sm" 
                       value="{{ $sell_return_prefix }}">
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                @php
                    $expenses_prefix = !empty($business->ref_no_prefixes['expense']) ? $business->ref_no_prefixes['expense'] : '';
                @endphp
                <label for="ref_no_prefixes_expense" class="form-label">{{ __('expense.expenses') }}:</label>
                <input type="text" 
                       name="ref_no_prefixes[expense]" 
                       id="ref_no_prefixes_expense"
                       class="form-control form-control-sm" 
                       value="{{ $expenses_prefix }}">
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                @php
                    $contacts_prefix = !empty($business->ref_no_prefixes['contacts']) ? $business->ref_no_prefixes['contacts'] : '';
                @endphp
                <label for="ref_no_prefixes_contacts" class="form-label">{{ __('contact.contacts') }}:</label>
                <input type="text" 
                       name="ref_no_prefixes[contacts]" 
                       id="ref_no_prefixes_contacts"
                       class="form-control form-control-sm" 
                       value="{{ $contacts_prefix }}">
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                @php
                    $purchase_payment = !empty($business->ref_no_prefixes['purchase_payment']) ? $business->ref_no_prefixes['purchase_payment'] : '';
                @endphp
                <label for="ref_no_prefixes_purchase_payment" class="form-label">{{ __('lang_v1.purchase_payment') }}:</label>
                <input type="text" 
                       name="ref_no_prefixes[purchase_payment]" 
                       id="ref_no_prefixes_purchase_payment"
                       class="form-control form-control-sm" 
                       value="{{ $purchase_payment }}">
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                @php
                    $sell_payment = !empty($business->ref_no_prefixes['sell_payment']) ? $business->ref_no_prefixes['sell_payment'] : '';
                @endphp
                <label for="ref_no_prefixes_sell_payment" class="form-label">{{ __('lang_v1.sell_payment') }}:</label>
                <input type="text" 
                       name="ref_no_prefixes[sell_payment]" 
                       id="ref_no_prefixes_sell_payment"
                       class="form-control form-control-sm" 
                       value="{{ $sell_payment }}">
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                @php
                    $expense_payment = !empty($business->ref_no_prefixes['expense_payment']) ? $business->ref_no_prefixes['expense_payment'] : '';
                @endphp
                <label for="ref_no_prefixes_expense_payment" class="form-label">{{ __('lang_v1.expense_payment') }}:</label>
                <input type="text" 
                       name="ref_no_prefixes[expense_payment]" 
                       id="ref_no_prefixes_expense_payment"
                       class="form-control form-control-sm" 
                       value="{{ $expense_payment }}">
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                @php
                    $business_location_prefix = !empty($business->ref_no_prefixes['business_location']) ? $business->ref_no_prefixes['business_location'] : '';
                @endphp
                <label for="ref_no_prefixes_business_location" class="form-label">{{ __('business.business_location') }}:</label>
                <input type="text" 
                       name="ref_no_prefixes[business_location]" 
                       id="ref_no_prefixes_business_location"
                       class="form-control form-control-sm" 
                       value="{{ $business_location_prefix }}">
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                @php
                    $username_prefix = !empty($business->ref_no_prefixes['username']) ? $business->ref_no_prefixes['username'] : '';
                @endphp
                <label for="ref_no_prefixes_username" class="form-label">{{ __('business.username') }}:</label>
                <input type="text" 
                       name="ref_no_prefixes[username]" 
                       id="ref_no_prefixes_username"
                       class="form-control form-control-sm" 
                       value="{{ $username_prefix }}">
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                @php
                    $subscription_prefix = !empty($business->ref_no_prefixes['subscription']) ? $business->ref_no_prefixes['subscription'] : '';
                @endphp
                <label for="ref_no_prefixes_subscription" class="form-label">{{ __('lang_v1.subscription_no') }}:</label>
                <input type="text" 
                       name="ref_no_prefixes[subscription]" 
                       id="ref_no_prefixes_subscription"
                       class="form-control form-control-sm" 
                       value="{{ $subscription_prefix }}">
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                @php
                    $draft_prefix = !empty($business->ref_no_prefixes['draft']) ? $business->ref_no_prefixes['draft'] : '';
                @endphp
                <label for="ref_no_prefixes_draft" class="form-label">{{ __('sale.draft') }}:</label>
                <input type="text" 
                       name="ref_no_prefixes[draft]" 
                       id="ref_no_prefixes_draft"
                       class="form-control form-control-sm" 
                       value="{{ $draft_prefix }}">
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                @php
                    $sales_order_prefix = !empty($business->ref_no_prefixes['sales_order']) ? $business->ref_no_prefixes['sales_order'] : '';
                @endphp
                <label for="ref_no_prefixes_sales_order" class="form-label">{{ __('lang_v1.sales_order') }}:</label>
                <input type="text" 
                       name="ref_no_prefixes[sales_order]" 
                       id="ref_no_prefixes_sales_order"
                       class="form-control form-control-sm" 
                       value="{{ $sales_order_prefix }}">
            </div>
        </div>
    </div>
</div>
