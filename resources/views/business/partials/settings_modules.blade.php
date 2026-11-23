
<div class="pos-tab-content">
    <div class="row">
        @if(!empty($modules))
            <h4 class="fs-6 fw-semibold">{{ __('lang_v1.enable_disable_modules') }}</h4>

            @foreach($modules as $key => $module)
                <div class="col-sm-4">
                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" name="enabled_modules[]" id="enabled_module_{{ $key }}" value="{{ $key }}"
                                   {{ in_array($key, $enabled_modules) ? 'checked' : '' }}
                                   class="form-check-input input-icheck">
                            <label class="form-check-label" for="enabled_module_{{ $key }}">{{ $module['name'] }}</label>

                            
                            @if(!empty($module['tooltip'])) 
                                @show_tooltip($module['tooltip']) 
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        @endif
    </div>
</div>
