@php
    $sms_service = isset($sms_settings['sms_service']) ? $sms_settings['sms_service'] : 'other';
@endphp


<div class="pos-tab-content">
    <div class="row">
        
        <div class="col-3">
            <div class="mb-3">
                <label for="sms_service" class="form-label">{{ __('lang_v1.sms_service') }}:</label>
                <select name="sms_settings[sms_service]" 
                        id="sms_service" 
                        class="form-select form-select-sm">
                    <option value="nexmo" {{ $sms_service == 'nexmo' ? 'selected' : '' }}>Nexmo</option>
                    <option value="twilio" {{ $sms_service == 'twilio' ? 'selected' : '' }}>Twilio</option>
                    <option value="other" {{ $sms_service == 'other' ? 'selected' : '' }}>{{ __('lang_v1.other') }}</option>
                </select>
            </div>
        </div>
    </div>

    
    <div class="row sms_service_settings @if($sms_service != 'nexmo') d-none @endif" data-service="nexmo">
        <div class="col-3">
            <div class="mb-3">
                <label for="nexmo_key" class="form-label">{{ __('lang_v1.nexmo_key') }}:</label>
                <input type="text" 
                       name="sms_settings[nexmo_key]" 
                       id="nexmo_key"
                       class="form-control form-control-sm"
                       placeholder="{{ __('lang_v1.nexmo_key') }}"
                       value="{{ !empty($sms_settings['nexmo_key']) ? $sms_settings['nexmo_key'] : null }}">
            </div>
        </div>
        <div class="col-3">
            <div class="mb-3">
                <label for="nexmo_secret" class="form-label">{{ __('lang_v1.nexmo_secret') }}:</label>
                <input type="text" 
                       name="sms_settings[nexmo_secret]" 
                       id="nexmo_secret"
                       class="form-control form-control-sm"
                       placeholder="{{ __('lang_v1.nexmo_secret') }}"
                       value="{{ !empty($sms_settings['nexmo_secret']) ? $sms_settings['nexmo_secret'] : null }}">
            </div>
        </div>
        <div class="col-3">
            <div class="mb-3">
                <label for="nexmo_from" class="form-label">{{ __('account.from') }}:</label>
                <input type="text" 
                       name="sms_settings[nexmo_from]" 
                       id="nexmo_from"
                       class="form-control form-control-sm"
                       placeholder="{{ __('account.from') }}"
                       value="{{ !empty($sms_settings['nexmo_from']) ? $sms_settings['nexmo_from'] : null }}">
            </div>
        </div>
    </div>

    
    <div class="row sms_service_settings @if($sms_service != 'twilio') d-none @endif" data-service="twilio">
        <div class="col-3">
            <div class="mb-3">
                <label for="twilio_sid" class="form-label">{{ __('lang_v1.twilio_sid') }}:</label>
                <input type="text" 
                       name="sms_settings[twilio_sid]" 
                       id="twilio_sid"
                       class="form-control form-control-sm"
                       placeholder="{{ __('lang_v1.twilio_sid') }}"
                       value="{{ !empty($sms_settings['twilio_sid']) ? $sms_settings['twilio_sid'] : null }}">
            </div>
        </div>
        <div class="col-3">
            <div class="mb-3">
                <label for="twilio_token" class="form-label">{{ __('lang_v1.twilio_token') }}:</label>
                <input type="text" 
                       name="sms_settings[twilio_token]" 
                       id="twilio_token"
                       class="form-control form-control-sm"
                       placeholder="{{ __('lang_v1.twilio_token') }}"
                       value="{{ !empty($sms_settings['twilio_token']) ? $sms_settings['twilio_token'] : null }}">
            </div>
        </div>
        <div class="col-3">
            <div class="mb-3">
                <label for="twilio_from" class="form-label">{{ __('account.from') }}:</label>
                <input type="text" 
                       name="sms_settings[twilio_from]" 
                       id="twilio_from"
                       class="form-control form-control-sm"
                       placeholder="{{ __('account.from') }}"
                       value="{{ !empty($sms_settings['twilio_from']) ? $sms_settings['twilio_from'] : null }}">
            </div>
        </div>
    </div>

    
    <div class="row sms_service_settings @if($sms_service != 'other') d-none @endif" data-service="other">
        
        <div class="col-3">
            <div class="mb-3">
                <label for="sms_settings_url" class="form-label">URL:</label>
                <input type="text" 
                       name="sms_settings[url]" 
                       id="sms_settings_url"
                       class="form-control form-control-sm"
                       placeholder="URL"
                       value="{{ $sms_settings['url'] }}">
            </div>
        </div>
        <div class="col-3">
            <div class="mb-3">
                <label for="send_to_param_name" class="form-label">{{ __('lang_v1.send_to_param_name') }}:</label>
                <input type="text" 
                       name="sms_settings[send_to_param_name]" 
                       id="send_to_param_name"
                       class="form-control form-control-sm"
                       placeholder="{{ __('lang_v1.send_to_param_name') }}"
                       value="{{ $sms_settings['send_to_param_name'] }}">
            </div>
        </div>
        <div class="col-3">
            <div class="mb-3">
                <label for="msg_param_name" class="form-label">{{ __('lang_v1.msg_param_name') }}:</label>
                <input type="text" 
                       name="sms_settings[msg_param_name]" 
                       id="msg_param_name"
                       class="form-control form-control-sm"
                       placeholder="{{ __('lang_v1.msg_param_name') }}"
                       value="{{ $sms_settings['msg_param_name'] }}">
            </div>
        </div>
        <div class="col-3">
            <div class="mb-3">
                <label for="request_method" class="form-label">{{ __('lang_v1.request_method') }}:</label>
                <select name="sms_settings[request_method]" 
                        id="request_method" 
                        class="form-select form-select-sm">
                    <option value="get" {{ $sms_settings['request_method'] == 'get' ? 'selected' : '' }}>GET</option>
                    <option value="post" {{ $sms_settings['request_method'] == 'post' ? 'selected' : '' }}>POST</option>
                </select>
            </div>
        </div>

        <div class="clearfix"></div>
        <hr>

        
        @for($i = 1; $i <= 3; $i++)
            <div class="col-4">
                <div class="mb-3">
                    <label for="sms_settings_header_key{{ $i }}" class="form-label">{{ __('lang_v1.sms_settings_header_key', ['number' => $i]) }}:</label>
                    <input type="text" 
                           name="sms_settings[header_{{ $i }}]" 
                           id="sms_settings_header_key{{ $i }}"
                           class="form-control form-control-sm"
                           placeholder="{{ __('lang_v1.sms_settings_header_key', ['number' => $i]) }}"
                           value="{{ $sms_settings['header_'.$i] ?? null }}">
                </div>
            </div>
            <div class="col-4">
                <div class="mb-3">
                    <label for="sms_settings_header_val{{ $i }}" class="form-label">{{ __('lang_v1.sms_settings_header_val', ['number' => $i]) }}:</label>
                    <input type="text" 
                           name="sms_settings[header_val_{{ $i }}]" 
                           id="sms_settings_header_val{{ $i }}"
                           class="form-control form-control-sm"
                           placeholder="{{ __('lang_v1.sms_settings_header_val', ['number' => $i]) }}"
                           value="{{ $sms_settings['header_val_'.$i] ?? null }}">
                </div>
            </div>
            <div class="clearfix"></div>
        @endfor

        <hr>

        
        @for($i = 1; $i <= 10; $i++)
            <div class="col-4">
                <div class="mb-3">
                    <label for="sms_settings_param_key{{ $i }}" class="form-label">{{ __('lang_v1.sms_settings_param_key', ['number' => $i]) }}:</label>
                    <input type="text" 
                           name="sms_settings[param_{{ $i }}]" 
                           id="sms_settings_param_key{{ $i }}"
                           class="form-control form-control-sm"
                           placeholder="{{ __('lang_v1.sms_settings_param_val', ['number' => $i]) }}"
                           value="{{ !empty($sms_settings['param_'.$i]) ? $sms_settings['param_'.$i] : null }}">
                </div>
            </div>
            <div class="col-4">
                <div class="mb-3">
                    <label for="sms_settings_param_val{{ $i }}" class="form-label">{{ __('lang_v1.sms_settings_param_val', ['number' => $i]) }}:</label>
                    <input type="text" 
                           name="sms_settings[param_val_{{ $i }}]" 
                           id="sms_settings_param_val{{ $i }}"
                           class="form-control form-control-sm"
                           placeholder="{{ __('lang_v1.sms_settings_param_val', ['number' => $i]) }}"
                           value="{{ !empty($sms_settings['param_val_'.$i]) ? $sms_settings['param_val_'.$i] : null }}">
                </div>
            </div>
            <div class="clearfix"></div>
        @endfor

        <hr>

        
        <div class="col-md-8 col-12">
            <div class="mb-3">
                <div class="input-group input-group-sm">
                    <input type="text" 
                           name="test_number" 
                           id="test_number"
                           class="form-control form-control-sm"
                           placeholder="{{ __('lang_v1.test_number') }}">
                    <button type="button" class="btn btn-sm btn-success float-end" id="test_sms_btn">
                            @lang('lang_v1.test_sms_configuration')
                        </button>
                </div>
            </div>
        </div>
    </div>
</div>
