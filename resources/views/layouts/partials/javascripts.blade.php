@php
    $user = Auth::user();
    $locale = session()->get('user.language', config('app.locale'));

    // Formatos
    $businessDateFormat = session('business.date_format', config('constants.default_date_format'));
    $businessTimeFormat = session('business.time_format');

    $datepickerDateFormat = str_replace(['d', 'm', 'Y'], ['dd', 'mm', 'yyyy'], $businessDateFormat);
    $momentDateFormat = str_replace(['d', 'm', 'Y'], ['DD', 'MM', 'YYYY'], $businessDateFormat);
    $momentTimeFormat = $businessTimeFormat == 12 ? 'hh:mm A' : 'HH:mm';

    // Configuración
    $commonSettings = session('business.common_settings', []);
    $defaultPageEntries = $commonSettings['default_datatable_page_entries'] ?? 25;
    $notifyInterval = config('constants.new_notification_count_interval', 60) . '000';

    // Assets
    $langPath = 'js/lang/' . $locale . '.js';
    $langPath = frontend_asset_exists($langPath) ? $langPath : 'js/lang/en.js';
    $langUrl = frontend_asset($langPath);
    $assetVersion = $asset_v ?? time();
    $requiresFullcalendar = request()->routeIs('calendar', 'bookings.*') || request()->is('essentials/reminder*');
@endphp


<script type="text/javascript">
    // Variable global crítica
    base_path = "{{ url('/') }}";

    // Objeto APP
    APP = {
        PUSHER_APP_KEY: '{{ config('broadcasting.connections.pusher.key') }}',
        PUSHER_APP_CLUSTER: '{{ config('broadcasting.connections.pusher.options.cluster') }}',
        INVOICE_SCHEME_SEPARATOR: '{{ config('constants.invoice_scheme_separator') }}',
        PUSHER_ENABLED: '{{ $__is_pusher_enabled ?? false }}',
        USER_ID: "{{ optional($user)->id }}",
        SITE_URL: "{{ url('/') }}"
    };
    window.FRONTEND_ASSETS = Object.assign(window.FRONTEND_ASSETS || {}, {
        calculatorJs: "{{ frontend_asset('plugins/calculator/calculator.js') }}",
        calculatorCss: "{{ frontend_asset('plugins/calculator/calculator.css') }}",
        dropzoneJs: "{{ frontend_asset('plugins/dropzone/dropzone.js') }}",
        onscanJs: "{{ frontend_asset('plugins/onscan/onscan.min.js') }}"
    });
    window.loadFrontendScriptOnce = window.loadFrontendScriptOnce || function(url, marker) {
        return new Promise(function(resolve, reject) {
            if (!url) {
                reject(new Error('Missing asset url for ' + marker));
                return;
            }

            var existingScript = document.querySelector('script[data-asset-marker="' + marker + '"]');
            if (existingScript) {
                if (existingScript.dataset.loaded === 'true') {
                    resolve(existingScript);
                    return;
                }

                existingScript.addEventListener('load', function() {
                    resolve(existingScript);
                }, {
                    once: true
                });
                existingScript.addEventListener('error', function() {
                    reject(new Error('Failed to load ' + marker));
                }, {
                    once: true
                });
                return;
            }

            var script = document.createElement('script');
            script.src = url;
            script.async = true;
            script.dataset.assetMarker = marker;
            script.onload = function() {
                script.dataset.loaded = 'true';
                resolve(script);
            };
            script.onerror = function() {
                reject(new Error('Failed to load ' + marker));
            };
            document.head.appendChild(script);
        });
    };
    window.loadFrontendStylesheetOnce = window.loadFrontendStylesheetOnce || function(url, marker) {
        return new Promise(function(resolve, reject) {
            if (!url) {
                reject(new Error('Missing asset url for ' + marker));
                return;
            }

            var existingLink = document.querySelector('link[data-asset-marker="' + marker + '"]');
            if (existingLink) {
                resolve(existingLink);
                return;
            }

            var link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = url;
            link.dataset.assetMarker = marker;
            link.onload = function() {
                resolve(link);
            };
            link.onerror = function() {
                reject(new Error('Failed to load ' + marker));
            };
            document.head.appendChild(link);
        });
    };
    window.ensureDropzoneAssets = window.ensureDropzoneAssets || function() {
        if (typeof window.Dropzone !== 'undefined' && window.jQuery && window.jQuery.fn && typeof window.jQuery.fn
            .dropzone !== 'undefined') {
            return Promise.resolve(window.Dropzone);
        }

        if (!window.FRONTEND_ASSETS || typeof window.loadFrontendScriptOnce !== 'function') {
            return Promise.reject(new Error('Dropzone asset loader is not available'));
        }

        if (!window.__dropzoneAssetsPromise) {
            window.__dropzoneAssetsPromise = window
                .loadFrontendScriptOnce(window.FRONTEND_ASSETS.dropzoneJs, 'dropzone-js')
                .then(function() {
                    if (typeof window.Dropzone === 'undefined') {
                        throw new Error('Dropzone was not initialized');
                    }

                    return window.Dropzone;
                })
                .catch(function(error) {
                    window.__dropzoneAssetsPromise = null;
                    throw error;
                });
        }

        return window.__dropzoneAssetsPromise;
    };

    // Variables globales para plugins
    var datepicker_date_format = "{{ $datepickerDateFormat }}";
    var moment_date_format = "{{ $momentDateFormat }}";
    var moment_time_format = "{{ $momentTimeFormat }}";
    var app_locale = "{{ $locale }}";
    var __default_datatable_page_entries = "{{ $defaultPageEntries }}";
    var __new_notification_count_interval = "{{ $notifyInterval }}";

    var non_utf8_languages = [
        @foreach (config('constants.non_utf8_languages') as $const)
            "{{ $const }}",
        @endforeach
    ];
</script>

{{--
    ==========================================================================
    3. CARGA DE LIBRERÍAS (VENDOR)
    ==========================================================================
    Cargamos primero las librerías para que 'moment' y 'jquery' existan.
--}}
<script src="{{ frontend_asset('js/vendor.js') }}"></script>
@include('layouts.partials.toastr')
@if (!in_array($langPath, ['js/lang/en.js', 'js/lang/es.js'], true))
    <script src="{{ frontend_asset('js/lang/en.js') . '?v=' . $assetVersion }}"></script>
    <script>
        window.LANG_FALLBACK = window.LANG;
    </script>
@endif
<script src="{{ $langUrl . '?v=' . $assetVersion }}"></script>
@if ($requiresFullcalendar)
    <script src="{{ frontend_asset('plugins/fullcalendar/fullcalendar.min.js') }}"></script>
@endif

{{--
    ==========================================================================
    4. CONFIGURACIÓN DEPENDIENTE (AHORA SÍ FUNCIONA MOMENT)
    ==========================================================================
    Esto se ejecuta DESPUÉS de vendor.js, así que moment() ya existe.
--}}
<script type="text/javascript">
    moment.tz.setDefault(@json(session('business.time_zone', config('app.timezone'))));

    // Definir financial_year usando Moment
    var financial_year = {
        start: moment('{{ Session::get('financial_year.start') }}'),
        end: moment('{{ Session::get('financial_year.end') }}'),
    };

    // 3. Configurar AJAX Header
    $(document).ready(function() {
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            beforeSend: function(jqXHR, settings) {
                // Agregar base_path a URLs relativas
                if (settings.url.indexOf("http") === -1 && settings.url.indexOf(base_path) !== 0) {
                    settings.url = base_path + settings.url;
                }
                // Agregar CSRF token
                jqXHR.setRequestHeader('X-CSRF-TOKEN', $('meta[name="csrf-token"]').attr(
                'content'));
            }
        });

        // Si la licencia bloquea una petición AJAX (403 license_*), avisar al usuario
        // en vez de fallar en silencio. Se limita a un aviso cada 15 s.
        var __lastLicenseNotice = 0;
        $(document).ajaxError(function(event, jqXHR) {
            if (jqXHR.status !== 403) {
                return;
            }
            var data = jqXHR.responseJSON;
            if (!data && jqXHR.responseText) {
                try {
                    data = JSON.parse(jqXHR.responseText);
                } catch (e) {
                    data = null;
                }
            }
            if (!data || typeof data.error !== 'string' || data.error.indexOf('license_') !== 0) {
                return;
            }
            var now = Date.now();
            if (now - __lastLicenseNotice < 15000) {
                return;
            }
            __lastLicenseNotice = now;
            var msg = data.message || 'La licencia Bytahex no permite esta operación.';
            if (typeof window.toastr !== 'undefined') {
                toastr.error(msg +
                    ' <a href="{{ route('license.show') }}" style="text-decoration:underline">Ver licencia</a>',
                    'Licencia restringida', {
                        timeOut: 10000,
                        extendedTimeOut: 5000,
                        escapeHtml: false
                    });
            } else {
                alert(msg);
            }
        });

        // Mostrar un error útil sin reemplazar la pantalla con la alerta técnica de DataTables.
        if (typeof $.fn.dataTable !== 'undefined') {
            $.fn.dataTable.ext.errMode = function(settings, techNote, message) {
                if (window.console && console.error) {
                    console.error('DataTables:', message, 'Technical note:', techNote);
                }
                if (typeof window.toastr !== 'undefined') {
                    toastr.error('No se pudo cargar la tabla. Revisa la conexión o vuelve a intentarlo.');
                }
            };
        }
    });
</script>

{{--
    ==========================================================================
    5. HACK DE PLUGINS (LEGACY FIX)
    ==========================================================================
--}}
<script>
    (function() {
        if (typeof window.$ !== 'undefined' && window.$.fn) {
            window.__jqueryPlugins = {};
            const pluginsToSave = ['select2', 'datepicker', 'fullCalendar', 'popover', 'tooltip', 'modal',
                'dropdown', 'daterangepicker', 'datetimepicker'
            ];

            pluginsToSave.forEach(function(plugin) {
                if (window.$.fn[plugin]) {
                    window.__jqueryPlugins[plugin] = window.$.fn[plugin];
                }
            });

            if (window.$.fn.select2 && window.$.fn.select2.defaults) {
                window.__jqueryPlugins.select2Defaults = window.$.fn.select2.defaults;
            }
        }
    })();
</script>

{{--
    ==========================================================================
    6. SCRIPTS DE APLICACIÓN
    ==========================================================================
--}}
<script src="{{ frontend_asset('js/functions.js') }}"></script>

{{-- Restaurar Plugins --}}
<script>
    (function() {
        if (typeof window.__jqueryPlugins !== 'undefined' && typeof window.$ !== 'undefined') {
            Object.keys(window.__jqueryPlugins).forEach(function(plugin) {
                if (plugin.endsWith('Defaults')) return;
                if (!window.$.fn[plugin] && window.__jqueryPlugins[plugin]) {
                    window.$.fn[plugin] = window.__jqueryPlugins[plugin];
                }
            });
            // Restaurar validator
            if (window.__jqueryPlugins.validator) {
                if (window.jQuery && !window.jQuery.validator) window.jQuery.validator = window.__jqueryPlugins
                    .validator;
                if (window.$ && !window.$.validator) window.$.validator = window.__jqueryPlugins.validator;
            }
        }
    })();
</script>

<script src="{{ frontend_asset('js/inline-forms.js') }}"></script>
<script src="{{ frontend_asset('js/common.js') }}"
    data-tinymce-src="{{ app(\Illuminate\Foundation\Vite::class)->isRunningHot()
        ? app(\Illuminate\Foundation\Vite::class)->asset('node_modules/tinymce/tinymce.min.js')
        : asset('build/tinymce/tinymce.min.js') }}">
</script>
<script src="{{ frontend_asset('js/app.js') }}"></script>
<script src="{{ frontend_asset('js/help-tour.js') }}"></script>
<script src="{{ frontend_asset('js/documents_and_note.js') }}"></script>
<script type="module" src="{{ frontend_asset('js/init.js') }}"></script>

{{--
    ==========================================================================
    7. EXTENSIONES FINALES
    ==========================================================================
--}}
@php $select2LocalePath = 'plugins/select2/lang/' . $locale . '.js'; @endphp
@if (frontend_asset_exists($select2LocalePath))
    <script src="{{ frontend_asset($select2LocalePath) }}"></script>
@endif

@php
    $validationLang = 'messages_' . $locale . '.js';
    $validationPath = 'js/jquery-validation-1.16.0/src/localization/' . $validationLang;
    $fullcalendarLocalePath = 'plugins/fullcalendar/locale/' . $locale . '.js';
@endphp
@if (frontend_asset_exists($validationPath))
    <script src="{{ frontend_asset($validationPath) }}"></script>
@endif
@if ($requiresFullcalendar && frontend_asset_exists($fullcalendarLocalePath))
    <script src="{{ frontend_asset($fullcalendarLocalePath) }}"></script>
@endif

@yield('javascript')
<script>
    (function() {
        var openers = new WeakMap();
        document.addEventListener('show.bs.modal', function(event) {
            var opener = event.relatedTarget || document.activeElement;
            if (opener && opener !== document.body && !event.target.contains(opener)) {
                openers.set(event.target, opener);
            }
        });
        // Bootstrap aplica aria-hidden antes de emitir hidden.bs.modal.
        document.addEventListener('hide.bs.modal', function(event) {
            if (!event.defaultPrevented && event.target.contains(document.activeElement)) {
                document.activeElement.blur();
            }
        });
        document.addEventListener('hidden.bs.modal', function(event) {
            var opener = openers.get(event.target);
            openers.delete(event.target);
            if (document.activeElement === document.body && opener && opener.isConnected &&
                !opener.closest('[aria-hidden="true"], [inert]') && opener.getClientRects().length) {
                opener.focus({
                    preventScroll: true
                });
            }
        });
    })();
    $(function() {
        window.InlineForms.initialize();
    });
</script>

@if (Module::has('Essentials'))
    @includeIf('essentials::layouts.partials.footer_part')
@endif

<script type="text/javascript">
    $(document).ready(function() {
        if ($.fn.fullCalendar && $('#calendar').length) {
            $('#calendar').fullCalendar('option', {
                locale: "{{ $locale }}",
                isRTL: @json(in_array($locale, config('constants.langs_rtl')))
            });
        }
    });
</script>
<script type="text/javascript">
    $(document).ready(function() {
        // Marcar item activo según URL
        var currentUrl = window.location.href.split('?')[0].replace(/\/$/, '');
        var $menu = $('.sidebar-menu');

        $menu.find('a').each(function() {
            var href = ($(this).attr('href') || '').split('?')[0].replace(/\/$/, '');
            if (href && href !== '#' && currentUrl === href) {
                var $li = $(this).closest('li');
                $li.addClass('active');

                var $parentMenu = $li.parents('li.nav-item').filter(function() {
                    return $(this).children('ul.nav-treeview').length > 0;
                }).first();

                if ($parentMenu.length) {
                    $parentMenu.addClass('active menu-open');
                    $parentMenu.children('a.nav-link').addClass('active').attr('aria-expanded', 'true');
                }
            }
        });
    });
</script>
