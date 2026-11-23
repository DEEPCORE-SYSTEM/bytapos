<div class="row mt-3">
    <div class="col-md-12">
        <div class="mb-3">
            <label for="status_id_modal" class="form-label">@lang('sale.status'):</label>
            <select name="status_id" id="status_id_modal" class="form-select form-select-sm select2 w-100" required style="width:100%">
                <option value="">{{ __('messages.please_select') }}</option>
                @foreach($status_dropdown['statuses'] as $key => $status)
                    <option value="{{ $key }}" 
                        {{ (isset($status_update_data['status_id']) ? $status_update_data['status_id'] : $job_sheet->status_id) == $key ? 'selected' : '' }}>
                        {{ $status }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="mb-3">
            <label for="update_note" class="form-label">@lang('repair::lang.update_note'):</label>
            <textarea name="update_note" id="update_note" class="form-control form-control-sm" rows="3" 
                      placeholder="@lang('repair::lang.update_note')">{{ $status_update_data['update_note'] ?? '' }}</textarea>
        </div>
    </div>
</div>

<div class="row">
    
    <div class="col-md-8">
        <div class="mb-3">
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" name="send_sms" value="1" id="send_sms"
                    {{ !empty($status_update_data['send_sms']) ? 'checked' : '' }}>
                <label class="form-check-label" for="send_sms">@lang('repair::lang.send_sms')</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" name="send_email" value="1" id="send_email"
                    {{ !empty($status_update_data['send_email']) ? 'checked' : '' }}>
                <label class="form-check-label" for="send_email">@lang('repair::lang.send_email')</label>
            </div>
        </div>
    </div>

    
    <div class="col-md-12 sms_body" 
        style="{{ empty($status_update_data['send_sms']) ? 'display: none !important;' : '' }}">
        <div class="mb-3">
            <label for="sms_body" class="form-label">@lang('lang_v1.sms_body'):</label>
            <textarea name="sms_body" id="sms_body" class="form-control form-control-sm" rows="4" 
                      placeholder="@lang('lang_v1.sms_body')">{{ $status_update_data['sms_body'] ?? '' }}</textarea>
            <p class="form-text">
                <strong class="d-block">{{ $status_template_tags['help_text'] }}:</strong>
                {{ implode(', ', $status_template_tags['tags']) }}
            </p>
        </div>
    </div>
</div>


<div class="row email_template" 
    style="{{ empty($status_update_data['send_email']) ? 'display: none !important;' : '' }}">
    <div class="col-md-12">
        <div class="mb-3">
            <label for="email_subject" class="form-label">@lang('lang_v1.email_subject'):</label>
            <input type="text" name="email_subject" id="email_subject" class="form-control form-control-sm" 
                   placeholder="@lang('lang_v1.email_subject')" 
                   value="{{ $status_update_data['email_subject'] ?? '' }}">
        </div>
    </div>
    <div class="col-md-12">
        <div class="mb-3">
            <label for="email_body" class="form-label">@lang('lang_v1.email_body'):</label>
            <textarea name="email_body" id="email_body" class="form-control form-control-sm" rows="5" 
                      placeholder="@lang('lang_v1.email_body')">{{ $status_update_data['email_body'] ?? '' }}</textarea>
            <p class="form-text">
                <strong class="d-block">{{ $status_template_tags['help_text'] }}:</strong>
                {{ implode(', ', $status_template_tags['tags']) }}
            </p>
        </div>
    </div>
</div>
