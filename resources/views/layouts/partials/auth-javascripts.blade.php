@php
    $locale = session()->get('user.language', config('app.locale'));
    $businessDateFormat = session('business.date_format', config('constants.default_date_format'));
    $datepickerDateFormat = str_replace(['d', 'm', 'Y'], ['dd', 'mm', 'yyyy'], $businessDateFormat);

    $langPath = 'js/lang/' . $locale . '.js';
    $langUrl = frontend_asset(frontend_asset_exists($langPath) ? $langPath : 'js/lang/en.js');
    $assetVersion = $asset_v ?? time();

    $select2LocalePath = 'plugins/select2/lang/' . $locale . '.js';
    $validationLang = 'messages_' . $locale . '.js';
    $validationPath = 'js/jquery-validation-1.16.0/src/localization/' . $validationLang;
@endphp

<script type="text/javascript">
    base_path = "{{ url('/') }}";
    var datepicker_date_format = "{{ $datepickerDateFormat }}";
    var app_locale = "{{ $locale }}";
</script>

<script type="text/javascript">
    (function() {
        function buildLanguageUrl(langCode) {
            if (!langCode) {
                return null;
            }

            try {
                var parsedUrl = new URL(window.location.href);
                parsedUrl.searchParams.set('lang', langCode);
                return parsedUrl.toString();
            } catch (error) {
                var rawUrl = window.location.href;
                var hashIndex = rawUrl.indexOf('#');
                var hash = hashIndex >= 0 ? rawUrl.slice(hashIndex) : '';
                var cleanUrl = hashIndex >= 0 ? rawUrl.slice(0, hashIndex) : rawUrl;
                var queryIndex = cleanUrl.indexOf('?');
                var baseUrl = queryIndex >= 0 ? cleanUrl.slice(0, queryIndex) : cleanUrl;
                var queryString = queryIndex >= 0 ? cleanUrl.slice(queryIndex + 1) : '';
                var params = new URLSearchParams(queryString);

                params.set('lang', langCode);

                var serializedParams = params.toString();

                return baseUrl + (serializedParams ? ('?' + serializedParams) : '') + hash;
            }
        }

        function bindLanguageSelector() {
            var languageSelector = document.getElementById('change_lang');

            if (!languageSelector || languageSelector.dataset.langBound === '1') {
                return;
            }

            languageSelector.dataset.langBound = '1';
            languageSelector.addEventListener('change', function(event) {
                var targetUrl = buildLanguageUrl(event.target.value);

                if (targetUrl) {
                    window.location.href = targetUrl;
                }
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', bindLanguageSelector);
        } else {
            bindLanguageSelector();
        }

        window.bindLanguageSelector = bindLanguageSelector;
    })();
</script>

<script src="{{ frontend_asset('js/auth-vendor.js') }}"></script>
<script src="{{ $langUrl . '?v=' . $assetVersion }}"></script>

<script type="text/javascript">
    (function() {
        if (typeof window.$ === 'undefined') {
            return;
        }

        $.ajaxSetup({
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            beforeSend: function(jqXHR, settings) {
                if (settings.url.indexOf('http') === -1 && settings.url.indexOf(base_path) !== 0) {
                    settings.url = base_path + settings.url;
                }

                jqXHR.setRequestHeader('X-CSRF-TOKEN', $('meta[name="csrf-token"]').attr('content'));
            }
        });

        if ($.fn.datepicker && $.fn.datepicker.defaults) {
            $.fn.datepicker.defaults.todayHighlight = true;
            $.fn.datepicker.defaults.autoclose = true;
            $.fn.datepicker.defaults.format = datepicker_date_format;
        }

        if (typeof window.toastr !== 'undefined') {
            toastr.options.preventDuplicates = true;
            // El hover táctil puede quedar activo y cancelar el temporizador de Toastr.
            toastr.options.closeOnHover = false;
            toastr.options.timeOut = 3000;
            toastr.options.hideDuration = 200;
            toastr.options.closeButton = true;
        }

        if (window.jQuery && window.jQuery.validator) {
            jQuery.validator.setDefaults({
                errorPlacement: function(error, element) {
                    if (element.hasClass('select2')) {
                        error.insertAfter(element.next('span.select2-container'));
                    } else if (element.parent('.input-group').length) {
                        error.insertAfter(element.parent());
                    } else {
                        error.insertAfter(element);
                    }
                },
                invalidHandler: function() {
                    if (typeof window.toastr !== 'undefined' && typeof window.LANG !== 'undefined' && LANG.some_error_in_input_field) {
                        toastr.error(LANG.some_error_in_input_field);
                    }
                }
            });
        }

        $(function() {
            if (typeof window.toastr !== 'undefined' && $('#status_span').length) {
                var status = $('#status_span').attr('data-status');
                var message = $('#status_span').attr('data-msg');

                if (status === '1') {
                    toastr.success(message);
                } else if (status === '' || status === '0') {
                    toastr.error(message);
                }
            }
        });
    })();
</script>

@if (frontend_asset_exists($select2LocalePath))
    <script src="{{ frontend_asset($select2LocalePath) }}"></script>
@endif

@if (frontend_asset_exists($validationPath))
    <script src="{{ frontend_asset($validationPath) }}"></script>
@endif

<script src="{{ frontend_asset('js/login.js') }}"></script>

<script type="text/javascript">
    $(document).ready(function() {
        if ($.fn.select2) {
            $('.select2_register').select2();
        }

        if (typeof window.bindLanguageSelector === 'function') {
            window.bindLanguageSelector();
        }
    });
</script>
