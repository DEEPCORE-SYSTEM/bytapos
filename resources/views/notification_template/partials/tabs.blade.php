<div class="border rounded bg-body mb-3 overflow-hidden">
<ul class="nav nav-tabs px-3 pt-2 bg-body-tertiary">
@foreach($templates as $key => $value)
<li class="nav-item">
<a href="#cn_{{ $key }}" data-bs-toggle="tab" aria-expanded="true" class="nav-link {{ $loop->first ? 'active' : '' }}">
{{ $value['name'] }}
</a>
</li>
@endforeach
</ul>
<div class="tab-content p-3">
@foreach($templates as $key => $value)
<div class="tab-pane {{ $loop->first ? 'active' : '' }}" id="cn_{{ $key }}">
<div class="row">
<div class="col-md-12">
@if(!empty($value['extra_tags']))
<strong>@lang('lang_v1.available_tags'):</strong>
<p class="text-primary">{{ implode(', ', $value['extra_tags']) }}</p>
@endif
@if(!empty($value['help_text']))
<p class="form-text">{{ $value['help_text'] }}</p>
@endif
</div>
<div class="col-md-12">
<div class="mb-3">
<label for="{{ $key }}_subject" class="form-label">@lang('lang_v1.email_subject'):</label>
<input type="text" name="template_data[{{ $key }}][subject]"
class="form-control form-control-sm" id="{{ $key }}_subject"
placeholder="@lang('lang_v1.email_subject')"
value="{{ $value['subject'] }}">
</div>
</div>
<div class="col-md-6">
<div class="mb-3">
<label for="{{ $key }}_cc" class="form-label">CC:</label>
<input type="email" name="template_data[{{ $key }}][cc]"
class="form-control form-control-sm" id="{{ $key }}_cc"
placeholder="CC" value="{{ $value['cc'] }}">
</div>
</div>
<div class="col-md-6">
<div class="mb-3">
<label for="{{ $key }}_bcc" class="form-label">BCC:</label>
<input type="email" name="template_data[{{ $key }}][bcc]"
class="form-control form-control-sm" id="{{ $key }}_bcc"
placeholder="BCC" value="{{ $value['bcc'] }}">
</div>
</div>
<div class="col-md-12">
<div class="mb-3">
<label for="{{ $key }}_email_body" class="form-label">@lang('lang_v1.email_body'):</label>
<textarea name="template_data[{{ $key }}][email_body]"
class="form-control form-control-sm ckeditor" id="{{ $key }}_email_body"
placeholder="@lang('lang_v1.email_body')" rows="6">{{ $value['email_body'] }}</textarea>
</div>
</div>
<div class="col-md-12 {{ $key == 'send_ledger' ? 'd-none' : '' }}">
<div class="mb-3">
<label for="{{ $key }}_sms_body" class="form-label">@lang('lang_v1.sms_body'):</label>
<textarea name="template_data[{{ $key }}][sms_body]"
class="form-control form-control-sm" id="{{ $key }}_sms_body"
placeholder="@lang('lang_v1.sms_body')" rows="6">{{ $value['sms_body'] }}</textarea>
</div>
</div>
<div class="col-md-12 {{ $key == 'send_ledger' ? 'd-none' : '' }}">
<div class="mb-3">
<label for="{{ $key }}_whatsapp_text" class="form-label">@lang('lang_v1.whatsapp_text'):</label>
<textarea name="template_data[{{ $key }}][whatsapp_text]"
class="form-control form-control-sm" id="{{ $key }}_whatsapp_text"
placeholder="@lang('lang_v1.whatsapp_text')" rows="6">{{ $value['whatsapp_text'] }}</textarea>
</div>
</div>
@if($key == 'new_sale')
<div class="col-md-12">
<div class="mb-3">
<div class="form-check form-check-inline">
<input type="checkbox" name="template_data[{{ $key }}][auto_send]" id="{{ $key }}_auto_send"
class="form-check-input input-icheck" value="1"
{{ $value['auto_send'] ? 'checked' : '' }}>
<label class="form-check-label" for="{{ $key }}_auto_send">@lang('lang_v1.autosend_email')</label>
</div>
<div class="form-check form-check-inline">
<input type="checkbox" name="template_data[{{ $key }}][auto_send_sms]" id="{{ $key }}_auto_send_sms"
class="form-check-input input-icheck" value="1"
{{ $value['auto_send_sms'] ? 'checked' : '' }}>
<label class="form-check-label" for="{{ $key }}_auto_send_sms">@lang('lang_v1.autosend_sms')</label>
</div>
<div class="form-check form-check-inline">
<input type="checkbox" name="template_data[{{ $key }}][auto_send_wa_notif]" id="{{ $key }}_auto_send_wa_notif"
class="form-check-input input-icheck" value="1"
{{ $value['auto_send_wa_notif'] ? 'checked' : '' }}>
<label class="form-check-label" for="{{ $key }}_auto_send_wa_notif">@lang('lang_v1.auto_send_wa_notif')</label>
</div>
</div>
</div>
@endif
</div>
</div>
@endforeach
</div>
</div>
