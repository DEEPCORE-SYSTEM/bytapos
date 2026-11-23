
<div class="modal-dialog" role="document">
    <div class="modal-content">
        <form action="{{ action('\Modules\Superadmin\Http\Controllers\SuperadminSubscriptionsController@update', $subscription->id) }}" method="POST" id="status_change_form">
            @csrf
            @method('PUT')

            <div class="modal-header">
                <h4 class="modal-title fs-5" id="myModalLabel">@lang("superadmin::lang.subscription_status")</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="mb-3">
                    <label for="status" class="form-label">@lang("superadmin::lang.status")</label>
                    <select name="status" id="status" class="form-select form-select-sm">
                        @foreach($status as $key => $value)
                            <option value="{{ $key }}" {{ $subscription->status == $key ? 'selected' : '' }}>{{ $value }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="payment_transaction_id" class="form-label">@lang("superadmin::lang.payment_transaction_id")</label>
                    <input type="text" name="payment_transaction_id" id="payment_transaction_id" class="form-control form-control-sm" value="{{ $subscription->payment_transaction_id }}">
                </div>
            </div>

            <div class="modal-footer">
                <button type="submit" class="btn btn-sm btn-primary">@lang("superadmin::lang.update")</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang("superadmin::lang.close")</button>
            </div>
        </form>
    </div>
</div>
