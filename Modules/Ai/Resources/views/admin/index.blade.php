@extends('layouts.app')
@section('title', __('ai::lang.ai_center'))

@section('content')
        <section class="app-content-header">
            <div class="container-fluid d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <span class="text-uppercase text-body-secondary small fw-semibold">
                        <i class="fas fa-brain"></i>
                        {{ __('ai::lang.ai_center') }}
                    </span>
                    <h1 class="mb-1 fs-3">{{ __('ai::lang.ai_center') }}</h1>
                    <p class="text-body-secondary mb-2">Resumen rapido del estado de tu IA.</p>

                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge text-bg-info">
                            <i class="fas fa-building"></i>
                            {{ $business->name }}
                        </span>
                        <span class="badge {{ $readiness['score'] >= 70 ? 'text-bg-success' : 'text-bg-warning' }}">
                            <i class="fas fa-signal"></i>
                            {{ __('ai::lang.readiness_score') }}: {{ $readiness['score'] }}%
                        </span>
                        <span class="badge {{ !empty($settings['runtime_base_url']) ? 'text-bg-success' : 'text-bg-info' }}">
                            <i class="fas fa-server"></i>
                            {{ __('ai::lang.runtime_base_url') }}:
                            {{ !empty($settings['runtime_base_url']) ? __('ai::lang.enabled') : __('ai::lang.disabled') }}
                        </span>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    @if (\Modules\Ai\Utils\AiAccess::can(auth()->user(), \Modules\Ai\Utils\AiAccess::VIEW_COMMERCIAL))
                    <a href="{{ route('ai.commercial') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-briefcase"></i>
                        {{ __('ai::lang.commercial_intelligence') }}
                    </a>
                    @endif
                    @if (\Modules\Ai\Utils\AiAccess::can(auth()->user(), \Modules\Ai\Utils\AiAccess::USE_LAB))
                    <a href="{{ route('ai.lab.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-flask"></i>
                        {{ __('ai::lang.lab') }}
                    </a>
                    @endif
                    @if (\Modules\Ai\Utils\AiAccess::canAccessSettings(auth()->user()))
                    <a href="{{ route('ai.settings') }}" class="btn btn-sm btn-primary">
                        <i class="fas fa-sliders-h"></i>
                        {{ __('ai::lang.settings') }}
                    </a>
                    @endif
                    @if (\Modules\Ai\Utils\AiAccess::canAny(auth()->user(), [\Modules\Ai\Utils\AiAccess::VIEW_DOCUMENTS, \Modules\Ai\Utils\AiAccess::MANAGE_DOCUMENTS]))
                    <a href="{{ route('ai.documents.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-book"></i>
                        {{ __('ai::lang.documents') }}
                    </a>
                    @endif
                    @if (\Modules\Ai\Utils\AiAccess::canAny(auth()->user(), [\Modules\Ai\Utils\AiAccess::VIEW_RUNS, \Modules\Ai\Utils\AiAccess::MANAGE_RUNS]))
                    <a href="{{ route('ai.runs.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-play-circle"></i>
                        {{ __('ai::lang.training_runs') }}
                    </a>
                    @endif
                </div>
            </div>
        </section>

        <section class="app-content">
            <div class="container-fluid">
            <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 mb-3">
                <article class="col"><div class="card card-body h-100"><i class="fas fa-book text-primary fs-4 mb-2"></i><span class="text-body-secondary">{{ __('ai::lang.documents') }}</span><strong class="fs-3">{{ $summary['documents'] }}</strong><small class="d-block fs-6 fw-normal text-body-secondary">{{ __('ai::lang.recent_documents') }}</small></div></article>
                <article class="col"><div class="card card-body h-100"><i class="fas fa-database text-primary fs-4 mb-2"></i><span class="text-body-secondary">{{ __('ai::lang.datasets') }}</span><strong class="fs-3">{{ $summary['datasets'] }}</strong><small class="d-block fs-6 fw-normal text-body-secondary">Listos para usar o entrenar</small></div></article>
                <article class="col"><div class="card card-body h-100"><i class="fas fa-camera text-primary fs-4 mb-2"></i><span class="text-body-secondary">{{ __('ai::lang.vision_analyses') }}</span><strong class="fs-3">{{ $summary['vision_analyses'] }}</strong><small class="d-block fs-6 fw-normal text-body-secondary">{{ __('ai::lang.recent_vision_analyses') }}</small></div></article>
                <article class="col"><div class="card card-body h-100"><i class="fas fa-rocket text-primary fs-4 mb-2"></i><span class="text-body-secondary">{{ __('ai::lang.active_runs') }}</span><strong class="fs-3">{{ $summary['active_runs'] }}</strong><small class="d-block fs-6 fw-normal text-body-secondary">{{ __('ai::lang.completed_runs') }}: {{ $summary['completed_runs'] }}</small></div></article>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="card mb-3">
                        <div class="card-header">
                            <div>
                                <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ai::lang.operational_summary') }}</h3>
                                <p class="text-body-secondary small mb-0">Lo importante en una sola vista.</p>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="vstack gap-2">
                                <div class="border rounded p-3 d-flex justify-content-between gap-3">
                                    <span>{{ __('ai::lang.support_readiness') }}</span>
                                    <strong>{{ $readiness['support']['completed'] }}/{{ $readiness['support']['total'] }}</strong>
                                </div>
                                <div class="border rounded p-3 d-flex justify-content-between gap-3">
                                    <span>{{ __('ai::lang.vision_readiness') }}</span>
                                    <strong>{{ $readiness['vision']['completed'] }}/{{ $readiness['vision']['total'] }}</strong>
                                </div>
                                <div class="border rounded p-3 d-flex justify-content-between gap-3">
                                    <span>{{ __('ai::lang.runtime_base_url') }}</span>
                                    <strong>{{ $settings['runtime_base_url'] ?? '--' }}</strong>
                                </div>
                                <div class="border rounded p-3 d-flex justify-content-between gap-3">
                                    <span>{{ __('ai::lang.training_device') }}</span>
                                    <strong>{{ $settings['training_device'] ?? '--' }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">
                            <div>
                                <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ai::lang.next_steps') }}</h3>
                                <p class="text-body-secondary small mb-0">Que falta para dejarlo operativo.</p>
                            </div>
                        </div>
                        <div class="card-body">
                            <ul class="mb-0">
                                <li>{{ __('ai::lang.next_step_settings') }}</li>
                                <li>{{ __('ai::lang.next_step_documents') }}</li>
                                <li>{{ __('ai::lang.next_step_datasets') }}</li>
                                <li>{{ __('ai::lang.next_step_runs') }}</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="col-md-8">
                    <div class="card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ai::lang.recent_documents') }}</h3>
                                <p class="text-body-secondary small mb-0">Base de conocimiento cargada.</p>
                            </div>
                            @if (\Modules\Ai\Utils\AiAccess::canAny(auth()->user(), [\Modules\Ai\Utils\AiAccess::VIEW_DOCUMENTS, \Modules\Ai\Utils\AiAccess::MANAGE_DOCUMENTS]))
                            <a href="{{ route('ai.documents.index') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-arrow-right"></i>
                                {{ __('ai::lang.documents') }}
                            </a>
                            @endif
                        </div>
                        <div class="card-body p-0 table-responsive">
                            <table class="table table-striped table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('ai::lang.title') }}</th>
                                        <th>{{ __('ai::lang.scope') }}</th>
                                        <th>{{ __('ai::lang.source_type') }}</th>
                                        <th>{{ __('ai::lang.status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($recentDocuments as $document)
                                        <tr>
                                            <td><span class="fw-semibold">{{ $document->title }}</span></td>
                                            <td>{{ $document->scope }}</td>
                                            <td>{{ $document->source_type }}</td>
                                            <td>{{ $document->status }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-body-secondary py-4">{{ __('ai::lang.no_documents') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ai::lang.recent_runs') }}</h3>
                                <p class="text-body-secondary small mb-0">Procesos y entrenamientos.</p>
                            </div>
                            @if (\Modules\Ai\Utils\AiAccess::canAny(auth()->user(), [\Modules\Ai\Utils\AiAccess::VIEW_RUNS, \Modules\Ai\Utils\AiAccess::MANAGE_RUNS]))
                            <a href="{{ route('ai.runs.index') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-arrow-right"></i>
                                {{ __('ai::lang.training_runs') }}
                            </a>
                            @endif
                        </div>
                        <div class="card-body p-0 table-responsive">
                            <table class="table table-striped table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('ai::lang.run_name') }}</th>
                                        <th>{{ __('ai::lang.dataset') }}</th>
                                        <th>{{ __('ai::lang.stack') }}</th>
                                        <th>{{ __('ai::lang.status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($recentRuns as $run)
                                        <tr>
                                            <td><span class="fw-semibold">{{ $run->run_name }}</span></td>
                                            <td>{{ $run->dataset->name ?? '--' }}</td>
                                            <td>{{ $run->stack }}</td>
                                            <td>{{ $run->status }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-body-secondary py-4">{{ __('ai::lang.no_runs') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">
                            <div>
                                <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ai::lang.recent_vision_analyses') }}</h3>
                                <p class="text-body-secondary small mb-0">Ultimas lecturas visuales.</p>
                            </div>
                        </div>
                        <div class="card-body p-0 table-responsive">
                            <table class="table table-striped table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('ai::lang.source_context') }}</th>
                                        <th>{{ __('ai::lang.status') }}</th>
                                        <th>{{ __('ai::lang.model') }}</th>
                                        <th>{{ __('ai::lang.created_at') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($recentAnalyses as $analysis)
                                        <tr>
                                            <td><span class="fw-semibold">{{ $analysis->source_context }}</span></td>
                                            <td>{{ $analysis->status }}</td>
                                            <td>{{ $analysis->model ?? '--' }}</td>
                                            <td>{{ optional($analysis->created_at)->format('Y-m-d H:i') ?? '--' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-body-secondary py-4">{{ __('ai::lang.no_vision_analyses') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            </div>
        </section>
@endsection
