
<div class="pos-tab-content">
    <div class="row">
        <div class="col-sm-4">
            <div class="mb-3">
                <label class="form-label" for="theme_color">{{ __('lang_v1.theme_color') }}</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="fas fa-palette"></i></span>
                    <select name="theme_color" id="theme_color" class="form-select form-select-sm">
                        @foreach(['blue' => 'Azul', 'black' => 'Negro', 'green' => 'Verde', 'red' => 'Rojo', 'cyan' => 'Celeste', 'gray' => 'Gris'] as $color => $label)
                            <option value="{{ $color }}" {{ ($business->theme_color ?? 'blue') === $color ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="mb-3">
                @php
                    $page_entries = [25 => 25, 50 => 50, 100 => 100, 200 => 200, 500 => 500, 1000 => 1000, -1 => __('lang_v1.all')];
                @endphp
                <label class="form-label" for="default_datatable_page_entries">{{ __('lang_v1.default_datatable_page_entries') }}</label>
                <select name="common_settings[default_datatable_page_entries]" 
                        id="default_datatable_page_entries"
                        class="form-select form-select-sm">
                    @foreach($page_entries as $key => $value)
                        <option value="{{ $key }}" {{ (!empty($common_settings['default_datatable_page_entries']) ? $common_settings['default_datatable_page_entries'] : 25) == $key ? 'selected' : '' }}>
                            {{ $value }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        
        <div class="col-sm-4">
            <div class="form-check mt-4 mb-3">
                <input type="checkbox"
                       name="enable_tooltip"
                       id="enable_tooltip"
                       value="1"
                       class="form-check-input"
                       {{ $business->enable_tooltip ? 'checked' : '' }}>
                <label class="form-check-label" for="enable_tooltip">
                    {{ __('business.show_help_text') }}
                </label>
            </div>
        </div>
    </div>
</div>
