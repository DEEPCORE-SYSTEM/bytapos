
<div class="modal-dialog" role="document">
    <div class="modal-content edit-subscription-modal">
        <form action="{{ action('\Modules\Superadmin\Http\Controllers\SuperadminSubscriptionsController@updateSubscription') }}" method="POST" id="edit_subscription_form">
            @csrf
            <input type="hidden" name="subscription_id" value="{{ $subscription->id }}">

            <div class="modal-header">
                <h4 class="modal-title fs-5" id="myModalLabel">@lang("superadmin::lang.edit_subscription")</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="mb-3">
                    <label for="start_date" class="form-label">@lang("superadmin::lang.start_date")</label>
                    <input type="text" name="start_date" id="start_date" class="form-control form-control-sm datepicker" value="{{ !empty($subscription->start_date) ? format_date($subscription->start_date) : '' }}" readonly>
                </div>

                <div class="mb-3">
                    <label for="end_date" class="form-label">@lang("superadmin::lang.end_date")</label>
                    <input type="text" name="end_date" id="end_date" class="form-control form-control-sm datepicker" value="{{ !empty($subscription->end_date) ? format_date($subscription->end_date) : '' }}" readonly>
                </div>

                <div class="mb-3">
                    <label for="trial_end_date" class="form-label">@lang("superadmin::lang.trial_end_date")</label>
                    <input type="text" name="trial_end_date" id="trial_end_date" class="form-control form-control-sm datepicker" value="{{ !empty($subscription->trial_end_date) ? format_date($subscription->trial_end_date) : '' }}" readonly>
                </div>
            </div>

            <div class="modal-footer">
                <button type="submit" class="btn btn-sm btn-primary">@lang("superadmin::lang.update")</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang("superadmin::lang.close")</button>
            </div>
        </form>
    </div>
</div>
