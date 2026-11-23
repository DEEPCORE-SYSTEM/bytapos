<style type="text/css">
.modal {
overflow-y: auto;
}
</style>
<div class="modal-dialog" role="document">
<div class="modal-content">
<form
action="{{ $notification_template['template_for'] == 'send_ledger' ? route('contact.sendLedger') : route('notification.send') }}"
method="POST"
id="send_notification_form">
@csrf
<div class="modal-header">
<h4 class="modal-title fs-5">@lang( 'lang_v1.send_notification' ) - {{$template_name}}</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<div>
<strong>@lang('lang_v1.available_tags'):</strong>
<p class="form-text">{{implode(', ', $tags)}}</p>
</div>
<div class="accordion" id="accordion">
<div class="card mb-2">
<div class="card-header">
<h4 class="card-title fs-6 fw-semibold">
<a data-bs-toggle="collapse" data-bs-parent="#accordion" href="#email_collapse"
aria-expanded="true">
@lang('lang_v1.send_email')
</a>
</h4>
</div>
<div id="email_collapse" class="collapse show" aria-expanded="true">
<div class="card-body">
<div
class="mb-3 form-check @if($notification_template['template_for'] == 'send_ledger') d-none @endif">
<input type="checkbox" name="notification_type[]" id="notification_email" value="email"
class="form-check-input input-icheck notification_type" checked>
<label class="form-check-label" for="notification_email">{{ __('lang_v1.send_email') }}</label>
</div>
<div id="email_div">
<div class="mb-3">
<label for="to_email" class="form-label">{{ __('lang_v1.to') }}:</label>
@show_tooltip(__('lang_v1.notification_email_tooltip'))
<input type="text" id="to_email" name="to_email" value="{{ $contact->email }}"
class="form-control form-control-sm" placeholder="{{ __('lang_v1.to') }}">
</div>
<div class="mb-3">
<label for="subject" class="form-label">{{ __('lang_v1.email_subject') }}:</label>
<input type="text" id="subject" name="subject" value="{{ $notification_template['subject'] }}"
class="form-control form-control-sm" placeholder="{{ __('lang_v1.email_subject') }}">
</div>
<div class="mb-3">
<label for="cc" class="form-label">CC:</label>
<input type="email" id="cc" name="cc" value="{{ $notification_template['cc'] ?? '' }}"
class="form-control form-control-sm" placeholder="CC">
</div>
<div class="mb-3">
<label for="bcc" class="form-label">BCC:</label>
<input type="email" id="bcc" name="bcc" value="{{ $notification_template['bcc'] ?? '' }}"
class="form-control form-control-sm" placeholder="BCC">
</div>
<div class="mb-3">
<label for="email_body" class="form-label">{{ __('lang_v1.email_body') }}:</label>
<textarea id="email_body" name="email_body" class="form-control form-control-sm"
placeholder="{{ __('lang_v1.email_body') }}" rows="6">{{ $notification_template['email_body'] ?? '' }}</textarea>
</div>
@if(config('constants.enable_download_pdf') && $notification_template['template_for'] ==
'new_sale')
<div class="form-check mb-3">
<input type="checkbox" id="attach_pdf" name="attach_pdf" value="1" class="form-check-input input-icheck notification_type">
<label for="attach_pdf" class="form-check-label">@lang('lang_v1.attach_pdf_in_email')</label>
</div>
@endif
@if($notification_template['template_for'] == 'send_ledger')
<p class="form-text">*@lang('lang_v1.ledger_attacment_help')</p>
@endif
</div>
</div>
</div>
</div>
@if($notification_template['template_for'] != 'send_ledger')
<div class="card mb-2">
<div class="card-header">
<h5 class="card-title">
<a data-bs-toggle="collapse" data-bs-parent="#accordion" href="#sms_collapse" class="collapsed"
aria-expanded="false">
@lang('lang_v1.send_sms_whatsapp_notification')
</a>
</h5>
</div>
<div id="sms_collapse" class="collapse" aria-expanded="false">
<div class="card-body">
<div
class="mb-3 @if($notification_template['template_for'] == 'send_ledger') d-none @endif">
<div class="form-check form-check-inline">
<input type="checkbox" id="notification_sms" name="notification_type[]" value="sms" class="form-check-input input-icheck notification_type">
<label for="notification_sms" class="form-check-label">{{ __('lang_v1.send_sms') }}</label>
</div>
<div class="form-check form-check-inline">
<input type="checkbox" id="notification_whatsapp" name="notification_type[]" value="whatsapp" class="form-check-input input-icheck notification_type">
<label for="notification_whatsapp" class="form-check-label">{{ __('lang_v1.send_whatsapp') }}</label>
</div>
</div>
<div class="mb-3">
<label for="mobile_number" class="form-label">{{ __('lang_v1.mobile_number') }}:</label>
<input type="text" id="mobile_number" name="mobile_number" value="{{ $contact->mobile }}" class="form-control form-control-sm" placeholder="{{ __('lang_v1.mobile_number') }}">
</div>
<div id="sms_div" class="d-none">
<div class="mb-3">
<label for="sms_body" class="form-label">{{ __('lang_v1.sms_body') }}:</label>
<textarea id="sms_body" name="sms_body" class="form-control form-control-sm" placeholder="{{ __('lang_v1.sms_body') }}" rows="6">{{ $notification_template['sms_body'] }}</textarea>
</div>
</div>
<div id="whatsapp_div" class="d-none">
<label for="whatsapp_text" class="form-label">{{ __('lang_v1.whatsapp_text') }}:</label>
<textarea id="whatsapp_text" name="whatsapp_text" class="form-control form-control-sm" placeholder="{{ __('lang_v1.whatsapp_text') }}" rows="6">{{ $notification_template['whatsapp_text'] }}</textarea>
</div>
</div>
</div>
</div>
@endif
</div>
@if(!empty($transaction))
<input type="hidden" name="transaction_id" value="{{ $transaction->id }}">
@endif
@if($notification_template['template_for'] == 'send_ledger')
<input type="hidden" name="contact_id" value="{{ $contact->id }}">
<input type="hidden" name="start_date" value="{{ $start_date }}">
<input type="hidden" name="end_date" value="{{ $end_date }}">
@endif
<input type="hidden" name="template_for" value="{{ $notification_template['template_for'] }}">
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-sm btn-primary" id="send_notification_btn">@lang('lang_v1.send')</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
</div>
</form>
</div>
</div>
<script type="text/javascript">
if (_.isNull(tinyMCE.activeEditor)) {
tinymce.init({
selector: 'textarea#email_body',
});
}
$(document).on('change', '.notification_type', function() {
var notification_type = $(this).val();
if (notification_type == 'email') {
if ($(this).is(':checked')) {
$('div#email_div').removeClass('d-none');
} else {
$('div#email_div').addClass('d-none');
}
} else if (notification_type == 'sms') {
if ($(this).is(':checked')) {
$('div#sms_div').removeClass('d-none');
} else {
$('div#sms_div').addClass('d-none');
}
} else if (notification_type == 'whatsapp') {
if ($(this).is(':checked')) {
$('div#whatsapp_div').removeClass('d-none');
} else {
$('div#whatsapp_div').addClass('d-none');
}
}
});
$('#send_notification_form').submit(function(e) {
e.preventDefault();
tinyMCE.triggerSave();
var data = $(this).serialize();
var btn = $('#send_notification_btn');
btn.text("@lang('lang_v1.sending')...");
btn.attr('disabled', 'disabled');
$.ajax({
method: "POST",
url: $(this).attr("action"),
dataType: "json",
data: $(this).serialize(),
beforeSend: function(xhr) {
__disable_submit_button(btn);
},
success: function(result) {
if (result.success == true) {
if (result.whatsapp_link) {
window.open(result.whatsapp_link);
}
window.hideBootstrapModal($('div.view_modal'));
toastr.success(result.msg);
} else {
toastr.error(result.msg);
}
$('#send_notification_btn').text("@lang('lang_v1.send')");
$('#send_notification_btn').removeAttr('disabled');
}
});
});
</script>
