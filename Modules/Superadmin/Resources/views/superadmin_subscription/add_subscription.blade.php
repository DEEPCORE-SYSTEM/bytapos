<div class="modal-dialog" role="document">
  <div class="modal-content">
    <form action="{{ action('\Modules\Superadmin\Http\Controllers\SuperadminSubscriptionsController@store') }}" method="POST" id="superadmin_add_subscription">
      @csrf

      <input type="hidden" name="business_id" value="{{ $business_id }}">

      <div class="modal-header">
        <h4 class="modal-title fs-5">@lang('superadmin::lang.add_subscription')</h4>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body">
        <div class="mb-3">
          <label for="package_id" class="form-label">@lang('superadmin::lang.subscription_packages'):</label>
          <select name="package_id" id="package_id" class="form-select form-select-sm" required>
            <option value="">{{ __('messages.please_select') }}</option>
            @foreach ($packages as $id => $package)
              <option value="{{ $id }}">{{ $package }}</option>
            @endforeach
          </select>
        </div>

        <div class="mb-3">
          <label for="paid_via" class="form-label">@lang('superadmin::lang.paid_via'):</label>
          <select name="paid_via" id="paid_via" class="form-select form-select-sm" required>
            <option value="">{{ __('messages.please_select') }}</option>
            @foreach ($gateways as $id => $gateway)
              <option value="{{ $id }}">{{ $gateway }}</option>
            @endforeach
          </select>
        </div>

        <div class="mb-3">
          <label for="payment_transaction_id" class="form-label">@lang('superadmin::lang.payment_transaction_id'):</label>
          <input type="text" name="payment_transaction_id" id="payment_transaction_id" class="form-control form-control-sm" placeholder="@lang('superadmin::lang.payment_transaction_id')">
        </div>
      </div>

      <div class="modal-footer">
        <button type="submit" class="btn btn-sm btn-primary">@lang('messages.save')</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
      </div>
    </form>
  </div>
</div>
