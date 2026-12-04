@extends('layouts.app')
@section('title', __('ai::lang.settings'))

@section('content')
    @php
        $supportProvider = old('support_provider', $settings['support_provider']);
        $visionProvider = old('vision_provider', $settings['vision_provider']);
        $savedProviderKeys = [
            'openai' => !empty($settings['openai_api_key']) || (string) config('services.openai.api_key') !== '',
        ];
    @endphp

        <section class="app-content-header">
            <div class="container-fluid d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <span class="text-uppercase text-body-secondary small fw-semibold">
                        <i class="fas fa-sliders-h"></i>
                        {{ __('ai::lang.settings') }}
                    </span>
                    <h1 class="mb-1 fs-3">{{ __('ai::lang.settings') }}</h1>
                    <p class="text-body-secondary mb-2">Conecta el proveedor, prueba la API y guarda el modelo que usaras.</p>

                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge {{ $readiness['support']['completed'] === $readiness['support']['total'] ? 'text-bg-success' : 'text-bg-warning' }}">
                            <i class="fas fa-headset"></i>
                            {{ __('ai::lang.support_readiness') }}:
                            {{ $readiness['support']['completed'] }}/{{ $readiness['support']['total'] }}
                        </span>
                        <span class="badge {{ $readiness['vision']['completed'] === $readiness['vision']['total'] ? 'text-bg-success' : 'text-bg-warning' }}">
                            <i class="fas fa-camera"></i>
                            {{ __('ai::lang.vision_readiness') }}:
                            {{ $readiness['vision']['completed'] }}/{{ $readiness['vision']['total'] }}
                        </span>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('ai.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-chart-line"></i>
                        {{ __('ai::lang.dashboard') }}
                    </a>
                    <a href="{{ route('ai.lab.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-flask"></i>
                        {{ __('ai::lang.lab') }}
                    </a>
                    <a href="{{ route('ai.runs.index') }}" class="btn btn-sm btn-primary">
                        <i class="fas fa-play-circle"></i>
                        {{ __('ai::lang.training_runs') }}
                    </a>
                </div>
            </div>
        </section>

        <section class="app-content">
            <div class="container-fluid">
            @if ($errors->any())
                <div class="alert alert-danger">
                    <strong>{{ __('ai::lang.validation_heading') }}</strong>
                    <ul class="mb-0 mt-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (! ($canSupport && $canVision && $canApiKeys))
                <div class="alert alert-info py-2 small">
                    <i class="fas fa-lock"></i> Las secciones bloqueadas son de solo lectura para su rol. Al guardar se conservan sus valores actuales.
                </div>
            @endif
            <form action="{{ route('ai.settings.update') }}" method="POST" id="ai-settings-form">
                @csrf
                <div class="row">
                    <div class="col-md-8">
                        <fieldset @disabled(! $canSupport)>
                        <div class="card mb-3 ai-provider-panel" data-ai-block="support">
                            <div class="card-header d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ai::lang.support_configuration') }}</h3>
                                    <p class="text-body-secondary small mb-0">Proveedor, API, prueba de conexion y modelo para el asistente.</p>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" id="support_enabled" type="checkbox" name="support_enabled" value="1" {{ !empty($settings['support_enabled']) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="support_enabled">
                                    {{ __('ai::lang.enable_support') }}
                                    </label>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label" for="support_provider">{{ __('ai::lang.provider') }}</label>
                                            <select class="form-select form-select-sm ai-provider-select" name="support_provider" id="support_provider">
                                                @foreach ($providerOptions as $value => $label)
                                                    <option value="{{ $value }}" {{ $supportProvider === $value ? 'selected' : '' }}>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    @if ($canApiKeys)
                                    <div class="col-md-5">
                                        <div class="mb-3">
                                            <label class="form-label" for="support_api_key">API key</label>
                                            <input type="password" class="form-control form-control-sm ai-api-key"  id="support_api_key" name="support_api_key" autocomplete="new-password">
                                            <small class="text-muted ai-key-status"></small>
                                        </div>
                                    </div>
                                    @endif
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <span class="form-label d-block" aria-hidden="true">&nbsp;</span>
                                            <button type="button" class="btn btn-sm btn-outline-secondary w-100 ai-test-provider">
                                                <i class="fas fa-plug"></i>
                                                Probar
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" for="support_model">{{ __('ai::lang.model') }}</label>
                                    <select class="form-select form-select-sm ai-model-input"  id="support_model" name="support_model" data-dynamic-options="true">
                                        <option value="">Prueba la conexión para cargar modelos</option>
                                    </select>
                                    <small class="text-muted ai-test-status">Pulsa Probar para consultar los modelos disponibles en OpenAI.</small>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" for="support_prompt">{{ __('ai::lang.support_prompt') }}</label>
                                    <textarea class="form-control form-control-sm"  id="support_prompt" name="support_prompt" rows="4" placeholder="{{ __('ai::lang.support_prompt_placeholder') }}">{{ old('support_prompt', $settings['support_prompt']) }}</textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="support_scope">{{ __('ai::lang.support_scope') }}</label>
                                    <textarea class="form-control form-control-sm"  id="support_scope" name="support_scope" rows="3" placeholder="{{ __('ai::lang.support_scope_placeholder') }}">{{ old('support_scope', $settings['support_scope']) }}</textarea>
                                </div>
                                <div>
                                    <label class="form-label" for="support_handoff_channel">{{ __('ai::lang.handoff_channel') }}</label>
                                    <input type="text" class="form-control form-control-sm"  id="support_handoff_channel" name="support_handoff_channel"
                                        value="{{ old('support_handoff_channel', $settings['support_handoff_channel']) }}"
                                        placeholder="{{ __('ai::lang.handoff_channel_placeholder') }}">
                                </div>
                            </div>
                        </div>
                        </fieldset>

                        <fieldset @disabled(! $canVision)>
                        <div class="card mb-3 ai-provider-panel" data-ai-block="vision">
                            <div class="card-header d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ai::lang.vision_configuration') }}</h3>
                                    <p class="text-body-secondary small mb-0">Proveedor, API, prueba de conexion y modelo para analizar imagenes.</p>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" id="vision_enabled" type="checkbox" name="vision_enabled" value="1" {{ !empty($settings['vision_enabled']) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="vision_enabled">
                                    {{ __('ai::lang.enable_vision') }}
                                    </label>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label" for="vision_provider">{{ __('ai::lang.provider') }}</label>
                                            <select class="form-select form-select-sm ai-provider-select" name="vision_provider" id="vision_provider">
                                                @foreach ($providerOptions as $value => $label)
                                                    <option value="{{ $value }}" {{ $visionProvider === $value ? 'selected' : '' }}>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    @if ($canApiKeys)
                                    <div class="col-md-5">
                                        <div class="mb-3">
                                            <label class="form-label" for="vision_api_key">API key</label>
                                            <input type="password" class="form-control form-control-sm ai-api-key"  id="vision_api_key" name="vision_api_key" autocomplete="new-password">
                                            <small class="text-muted ai-key-status"></small>
                                        </div>
                                    </div>
                                    @endif
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <span class="form-label d-block" aria-hidden="true">&nbsp;</span>
                                            <button type="button" class="btn btn-sm btn-outline-secondary w-100 ai-test-provider">
                                                <i class="fas fa-plug"></i>
                                                Probar
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" for="vision_model">{{ __('ai::lang.model') }}</label>
                                    <select class="form-select form-select-sm ai-model-input"  id="vision_model" name="vision_model" data-dynamic-options="true">
                                        <option value="">Prueba la conexión para cargar modelos</option>
                                    </select>
                                    <small class="text-muted ai-test-status">Pulsa Probar para consultar los modelos disponibles en OpenAI.</small>
                                </div>

                                <div>
                                    <label class="form-label" for="vision_use_cases">{{ __('ai::lang.vision_use_cases') }}</label>
                                    <textarea class="form-control form-control-sm"  id="vision_use_cases" name="vision_use_cases" rows="4" placeholder="{{ __('ai::lang.vision_use_cases_placeholder') }}">{{ old('vision_use_cases', $settings['vision_use_cases']) }}</textarea>
                                </div>
                            </div>
                        </div>
                        </fieldset>

                    </div>

                    <div class="col-md-4">
                        <fieldset @disabled(! $canApiKeys)>
                        <div class="card mb-3">
                            <div class="card-header">
                                <div>
                                    <h3 class="card-title fs-6 fw-semibold mb-0">Opciones avanzadas</h3>
                                    <p class="text-body-secondary small mb-0">Usalas solo si conectas un endpoint propio o runtime Python.</p>
                                </div>
                            </div>
                            <div class="card-body">
                                <details>
                                    <summary class="fw-semibold">Endpoints y entrenamiento</summary>
                                    <div class="mt-3">
                                        <div class="mb-3">
                                            <label class="form-label" for="support_endpoint">{{ __('ai::lang.support_endpoint') }}</label>
                                            <input type="text" class="form-control form-control-sm"  id="support_endpoint" name="support_endpoint" value="{{ old('support_endpoint', $settings['support_endpoint']) }}" placeholder="{{ __('ai::lang.support_endpoint_placeholder') }}">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" for="vision_endpoint">{{ __('ai::lang.inference_endpoint') }}</label>
                                            <input type="text" class="form-control form-control-sm"  id="vision_endpoint" name="vision_endpoint" value="{{ old('vision_endpoint', $settings['vision_endpoint']) }}" placeholder="{{ __('ai::lang.inference_endpoint_placeholder') }}">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" for="runtime_base_url">{{ __('ai::lang.runtime_base_url') }}</label>
                                            <input type="text" class="form-control form-control-sm"  id="runtime_base_url" name="runtime_base_url" value="{{ old('runtime_base_url', $settings['runtime_base_url']) }}" placeholder="{{ __('ai::lang.runtime_base_url_placeholder') }}">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" for="training_device">{{ __('ai::lang.training_device') }}</label>
                                            <input type="text" class="form-control form-control-sm"  id="training_device" name="training_device" value="{{ old('training_device', $settings['training_device']) }}" placeholder="{{ __('ai::lang.training_device_placeholder') }}">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" for="training_stack">{{ __('ai::lang.recommended_stack') }}</label>
                                            <select class="form-select form-select-sm"  id="training_stack" name="training_stack">
                                                @foreach ($trainingStackOptions as $value => $label)
                                                    <option value="{{ $value }}" {{ old('training_stack', $settings['training_stack']) === $value ? 'selected' : '' }}>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="form-label" for="dataset_notes">{{ __('ai::lang.dataset_notes') }}</label>
                                            <textarea class="form-control form-control-sm"  id="dataset_notes" name="dataset_notes" rows="5" placeholder="{{ __('ai::lang.dataset_notes_placeholder') }}">{{ old('dataset_notes', $settings['dataset_notes']) }}</textarea>
                                        </div>
                                    </div>
                                </details>
                            </div>
                        </div>
                        </fieldset>

                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-sm btn-primary">
                                <i class="fas fa-save"></i>
                                {{ __('ai::lang.save_settings') }}
                            </button>
                        </div>
                    </div>
                </div>
            </form>
            </div>
        </section>

    <script>
    (function () {
        const testUrl = @json(route('ai.settings.provider_models'));
        const csrfToken = @json(csrf_token());
        const savedProviderKeys = @json($savedProviderKeys);
        const providerPlaceholders = {
            openai: 'sk-...',
            custom: 'No requerido para endpoint custom'
        };
        function refreshProviderUi() {
            document.querySelectorAll('.ai-provider-panel').forEach((panel) => {
                const provider = panel.querySelector('.ai-provider-select').value;
                const apiInput = panel.querySelector('.ai-api-key');
                const status = panel.querySelector('.ai-key-status');
                // Sin permiso de API keys el campo no se renderiza.
                if (!apiInput || !status) {
                    return;
                }

                apiInput.disabled = provider === 'custom';
                apiInput.placeholder = providerPlaceholders[provider] || 'API key';
                status.textContent = savedProviderKeys[provider]
                    ? 'Clave guardada. Dejalo vacio para conservarla.'
                    : (provider === 'custom' ? 'Usa el endpoint avanzado.' : 'Pega una clave para este proveedor.');
            });
        }

        function fillModels(panel, models) {
            const el = panel.querySelector('.ai-model-input');
            if (!el) return;

            if (el.tagName === 'INPUT') {
                if (!el.value && models.length) {
                    el.value = models[0];
                }
                let dl = panel.querySelector('.ai-model-datalist');
                if (!dl) {
                    dl = document.createElement('datalist');
                    dl.id = 'dl_' + Math.random().toString(36).slice(2);
                    dl.className = 'ai-model-datalist';
                    el.setAttribute('list', dl.id);
                    el.parentNode.insertBefore(dl, el.nextSibling);
                }
                dl.innerHTML = '';
                models.forEach((model) => {
                    const opt = document.createElement('option');
                    opt.value = model;
                    dl.appendChild(opt);
                });
                return;
            }

            const currentValue = el.value;
            el.innerHTML = '';
            if (!models.length) {
                const option = document.createElement('option');
                option.value = currentValue || '';
                option.textContent = currentValue || 'El proveedor no devolvio modelos';
                el.appendChild(option);
                return;
            }
            models.forEach((model) => {
                const option = document.createElement('option');
                option.value = model;
                option.textContent = model;
                el.appendChild(option);
            });
            el.value = models.includes(currentValue) ? currentValue : models[0];
        }

        document.querySelectorAll('.ai-provider-select').forEach((select) => {
            select.addEventListener('change', function () {
                const panel = select.closest('.ai-provider-panel');
                const modelEl = panel.querySelector('.ai-model-input');
                if (modelEl && modelEl.tagName === 'INPUT') {
                    modelEl.value = '';
                } else if (modelEl) {
                    modelEl.innerHTML = '<option value="">Automatico: usar primer modelo disponible</option>';
                }
                refreshProviderUi();
            });
        });

        document.querySelectorAll('.ai-test-provider').forEach((button) => {
            button.addEventListener('click', function () {
                const panel = button.closest('.ai-provider-panel');
                const provider = panel.querySelector('.ai-provider-select').value;
                const apiKey = panel.querySelector('.ai-api-key')?.value || '';
                const status = panel.querySelector('.ai-test-status');
                status.className = 'text-muted ai-test-status';
                status.textContent = 'Probando conexion...';
                button.disabled = true;

                fetch(testUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        provider: provider,
                        api_key: apiKey
                    })
                })
                    .then(async (response) => {
                        const contentType = response.headers.get('content-type') || '';
                        const payload = contentType.includes('application/json')
                            ? await response.json()
                            : { message: await response.text() };
                        if (!response.ok) {
                            if (response.status === 401 || response.status === 419) {
                                throw new Error('Tu sesion expiro. Recarga la pagina e inicia sesion otra vez.');
                            }
                            throw new Error(payload.message || 'No se pudo conectar.');
                        }
                        return payload;
                    })
                    .then((payload) => {
                        const models = payload.models || [];
                        fillModels(panel, models);
                        status.className = 'text-success ai-test-status';
                        status.textContent = models.length
                            ? 'Conexion lista. Modelos cargados.'
                            : 'Conexion lista, pero el proveedor no devolvio modelos.';
                    })
                    .catch((error) => {
                        status.className = 'text-danger ai-test-status';
                        status.textContent = error.message;
                    })
                    .finally(() => {
                        button.disabled = false;
                    });
            });
        });

        refreshProviderUi();
    })();
    </script>
@endsection
