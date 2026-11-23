@extends('layouts.app')
@section('title', __('ai::lang.lab'))

@section('content')
        <section class="app-content-header">
            <div class="container-fluid d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <span class="text-uppercase text-body-secondary small fw-semibold">
                        <i class="fas fa-flask"></i>
                        {{ __('ai::lang.lab') }}
                    </span>
                    <h1 class="mb-1 fs-3">{{ __('ai::lang.lab') }}</h1>
                    <p class="text-body-secondary mb-2">Prueba preguntas e imagenes y mira la respuesta al instante.</p>

                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge {{ !empty($settings['support_enabled']) ? 'text-bg-success' : 'text-bg-warning' }}">
                            <i class="fas fa-headset"></i>
                            {{ __('ai::lang.enable_support') }}:
                            {{ !empty($settings['support_enabled']) ? __('ai::lang.enabled') : __('ai::lang.disabled') }}
                        </span>
                        <span class="badge {{ !empty($settings['vision_enabled']) ? 'text-bg-success' : 'text-bg-warning' }}">
                            <i class="fas fa-camera"></i>
                            {{ __('ai::lang.enable_vision') }}:
                            {{ !empty($settings['vision_enabled']) ? __('ai::lang.enabled') : __('ai::lang.disabled') }}
                        </span>
                        <span class="badge {{ !empty($settings['runtime_base_url']) ? 'text-bg-success' : 'text-bg-info' }}">
                            <i class="fas fa-server"></i>
                            {{ __('ai::lang.runtime_base_url') }}:
                            {{ !empty($settings['runtime_base_url']) ? __('ai::lang.enabled') : __('ai::lang.disabled') }}
                        </span>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('ai.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-chart-line"></i>
                        {{ __('ai::lang.dashboard') }}
                    </a>
                    <a href="{{ route('ai.settings') }}" class="btn btn-sm btn-primary">
                        <i class="fas fa-sliders-h"></i>
                        {{ __('ai::lang.settings') }}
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

            <div class="row row-cols-1 row-cols-md-3 g-3 mb-3">
                <article class="col"><div class="card card-body h-100"><i class="fas fa-building text-primary fs-4 mb-2"></i><span class="text-body-secondary">{{ __('ai::lang.business') }}</span><strong class="fs-4">{{ $business->name }}</strong><small class="d-block fs-6 fw-normal text-body-secondary">{{ __('ai::lang.readiness_score') }}: {{ $readiness['score'] }}%</small></div></article>
                <article class="col"><div class="card card-body h-100"><i class="fas fa-headset text-primary fs-4 mb-2"></i><span class="text-body-secondary">{{ __('ai::lang.support_readiness') }}</span><strong class="fs-4">{{ $readiness['support']['completed'] }}/{{ $readiness['support']['total'] }}</strong><small class="d-block fs-6 fw-normal text-body-secondary">Estado del asistente</small></div></article>
                <article class="col"><div class="card card-body h-100"><i class="fas fa-camera text-primary fs-4 mb-2"></i><span class="text-body-secondary">{{ __('ai::lang.vision_readiness') }}</span><strong class="fs-4">{{ $readiness['vision']['completed'] }}/{{ $readiness['vision']['total'] }}</strong><small class="d-block fs-6 fw-normal text-body-secondary">Estado del analisis visual</small></div></article>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-header">
                            <div>
                                <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ai::lang.support_lab') }}</h3>
                                <p class="text-body-secondary small mb-0">Haz una pregunta y revisa la respuesta.</p>
                            </div>
                        </div>
                        <form action="{{ route('ai.lab.support') }}" method="POST">
                            @csrf
                            <div class="card-body">
                                <div>
                                    <label class="form-label" for="question">{{ __('ai::lang.support_question') }}</label>
                                    <textarea class="form-control form-control-sm"  id="question" name="question" rows="6" placeholder="{{ __('ai::lang.support_question_placeholder') }}">{{ old('question') }}</textarea>
                                </div>
                            </div>
                            <div class="card-footer">
                                <div class="d-flex justify-content-end">
                                    <button type="submit" class="btn btn-sm btn-primary">
                                        <i class="fas fa-paper-plane"></i>
                                        {{ __('ai::lang.ask_support') }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    @if (!empty($supportResult))
                        <div class="card mb-3">
                            <div class="card-header">
                                <div>
                                    <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ai::lang.support_result') }}</h3>
                                    <p class="text-body-secondary small mb-0">
                                        {{ $supportResult['provider'] ?? '--' }}
                                        @if (!empty($supportResult['model']))
                                            · {{ $supportResult['model'] }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <span class="badge {{ ($supportResult['status'] ?? '') === 'fallback' ? 'text-bg-warning' : 'text-bg-success' }}">
                                        <i class="fas fa-comment-dots"></i>
                                        {{ __('ai::lang.status') }}: {{ $supportResult['status'] ?? '--' }}
                                    </span>
                                    <span class="badge text-bg-info">
                                        <i class="fas fa-book"></i>
                                        {{ __('ai::lang.knowledge_matches') }}: {{ $supportResult['details']['documents_used'] ?? 0 }}
                                    </span>
                                </div>

                                @if (!empty($supportResult['details']['question']))
                                    <div class="border rounded p-3 mb-3">
                                        <span>{{ __('ai::lang.support_question') }}</span>
                                        <strong>{{ $supportResult['details']['question'] }}</strong>
                                    </div>
                                @endif

                                <div class="border rounded p-3">
                                    <span>{{ __('ai::lang.support_answer') }}</span>
                                    <div class="mt-2">{!! nl2br(e($supportResult['answer'] ?? '')) !!}</div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-header">
                            <div>
                                <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ai::lang.vision_lab') }}</h3>
                                <p class="text-body-secondary small mb-0">Sube una imagen y mira el resultado.</p>
                            </div>
                        </div>
                        <form action="{{ route('ai.lab.vision') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label" for="image">{{ __('ai::lang.image') }}</label>
                                    <input type="file" class="form-control form-control-sm"  id="image" name="image" accept=".jpg,.jpeg,.png,.webp,.bmp,image/*">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="use_case">{{ __('ai::lang.use_case') }}</label>
                                    <input type="text" class="form-control form-control-sm"  id="use_case" name="use_case" value="{{ old('use_case') }}" placeholder="{{ __('ai::lang.vision_use_cases_placeholder') }}">
                                </div>
                                <div>
                                    <label class="form-label" for="prompt_override">{{ __('ai::lang.operator_context') }}</label>
                                    <textarea class="form-control form-control-sm"  id="prompt_override" name="prompt_override" rows="5" placeholder="{{ __('ai::lang.operator_context_placeholder') }}">{{ old('prompt_override') }}</textarea>
                                </div>
                            </div>
                            <div class="card-footer">
                                <div class="d-flex justify-content-end">
                                    <button type="submit" class="btn btn-sm btn-primary">
                                        <i class="fas fa-camera"></i>
                                        {{ __('ai::lang.analyze_image') }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    @if (!empty($visionResult))
                        <div class="card mb-3">
                            <div class="card-header">
                                <div>
                                    <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ai::lang.analysis_result') }}</h3>
                                    <p class="text-body-secondary small mb-0">
                                        {{ $visionResult['provider'] ?? '--' }}
                                        @if (!empty($visionResult['model']))
                                            · {{ $visionResult['model'] }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <span class="badge {{ ($visionResult['status'] ?? '') === 'ok' ? 'text-bg-success' : 'text-bg-warning' }}">
                                        <i class="fas fa-camera-retro"></i>
                                        {{ __('ai::lang.status') }}: {{ $visionResult['status'] ?? '--' }}
                                    </span>
                                    @if (!empty($visionResult['mode']))
                                        <span class="badge text-bg-info">
                                            <i class="fas fa-route"></i>
                                            {{ __('ai::lang.execution_mode') }}: {{ $visionResult['mode'] }}
                                        </span>
                                    @endif
                                    <span class="badge text-bg-info">
                                        <i class="fas fa-clock"></i>
                                        {{ $visionResult['created_at'] ?? '--' }}
                                    </span>
                                </div>
                                @if (!empty($visionResult['finish_reason']))
                                    <div class="border rounded p-3 mb-3">
                                        <span>{{ __('ai::lang.finish_reason') }}</span>
                                        <strong>{{ $visionResult['finish_reason'] }}</strong>
                                    </div>
                                @endif
                                <div class="border rounded p-3">
                                    <span>{{ __('ai::lang.analysis_result') }}</span>
                                    <div class="mt-2">{!! nl2br(e($visionResult['analysis'] ?? '')) !!}</div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <div>
                        <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ai::lang.recent_lab_analyses') }}</h3>
                        <p class="text-body-secondary small mb-0">Historial corto de pruebas recientes.</p>
                    </div>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('ai::lang.created_at') }}</th>
                                <th>{{ __('ai::lang.status') }}</th>
                                <th>{{ __('ai::lang.provider') }}</th>
                                <th>{{ __('ai::lang.model') }}</th>
                                <th>{{ __('ai::lang.analysis_result') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentAnalyses as $analysis)
                                <tr>
                                    <td>{{ optional($analysis->created_at)->format('Y-m-d H:i') ?? '--' }}</td>
                                    <td>{{ $analysis->status }}</td>
                                    <td>{{ $analysis->provider ?? '--' }}</td>
                                    <td>{{ $analysis->model ?? '--' }}</td>
                                    <td><span class="fw-semibold">{{ \Illuminate\Support\Str::limit((string) $analysis->analysis, 160) }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-body-secondary py-4">{{ __('ai::lang.no_lab_analyses') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            </div>
        </section>
@endsection
