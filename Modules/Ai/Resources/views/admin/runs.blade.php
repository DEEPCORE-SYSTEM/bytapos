@extends('layouts.app')
@section('title', __('ai::lang.training_runs'))

@section('content')
        <section class="app-content-header">
            <div class="container-fluid d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <span class="text-uppercase text-body-secondary small fw-semibold">
                        <i class="fas fa-rocket"></i>
                        {{ __('ai::lang.training_runs') }}
                    </span>
                    <h1 class="mb-1 fs-3">{{ __('ai::lang.training_runs') }}</h1>
                    <p class="text-body-secondary mb-2">Lanza entrenamientos y revisa su estado.</p>

                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge {{ empty($settings['runtime_base_url']) ? 'text-bg-warning' : 'text-bg-success' }}">
                            <i class="fas fa-server"></i>
                            {{ __('ai::lang.runtime_base_url') }}:
                            {{ empty($settings['runtime_base_url']) ? __('ai::lang.disabled') : __('ai::lang.enabled') }}
                        </span>
                        <span class="badge text-bg-info">
                            <i class="fas fa-microchip"></i>
                            {{ __('ai::lang.training_device') }}: {{ $settings['training_device'] ?? '--' }}
                        </span>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('ai.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-chart-line"></i>
                        {{ __('ai::lang.dashboard') }}
                    </a>
                    <a href="{{ route('ai.datasets.index') }}" class="btn btn-sm btn-primary">
                        <i class="fas fa-database"></i>
                        {{ __('ai::lang.datasets') }}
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

            @if (empty($settings['runtime_base_url']))
                <div class="alert alert-warning">
                    {{ __('ai::lang.runtime_missing_url_hint') }}
                </div>
            @endif

            <div class="row">
                @php
                    $canManage = \Modules\Ai\Utils\AiAccess::can(auth()->user(), \Modules\Ai\Utils\AiAccess::MANAGE_RUNS);
                @endphp
                @if ($canManage)
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <div>
                                <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ai::lang.register_run') }}</h3>
                                <p class="text-body-secondary small mb-0">Crea una ejecucion nueva.</p>
                            </div>
                        </div>
                        <form action="{{ route('ai.runs.store') }}" method="POST">
                            @csrf
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label" for="run_name">{{ __('ai::lang.run_name') }}</label>
                                    <input type="text" class="form-control form-control-sm"  id="run_name" name="run_name" value="{{ old('run_name') }}">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="dataset_id">{{ __('ai::lang.dataset') }}</label>
                                    <select class="form-select form-select-sm"  id="dataset_id" name="dataset_id">
                                        <option value="">{{ __('messages.please_select') }}</option>
                                        @foreach ($datasets as $dataset)
                                            <option value="{{ $dataset->id }}" {{ (string) old('dataset_id') === (string) $dataset->id ? 'selected' : '' }}>{{ $dataset->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="stack">{{ __('ai::lang.stack') }}</label>
                                    <select class="form-select form-select-sm"  id="stack" name="stack">
                                        @foreach ($trainingStackOptions as $value => $label)
                                            <option value="{{ $value }}" {{ old('stack') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="provider">{{ __('ai::lang.provider') }}</label>
                                    <select class="form-select form-select-sm"  id="provider" name="provider">
                                        @foreach ($providerOptions as $value => $label)
                                            <option value="{{ $value }}" {{ old('provider') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="model">{{ __('ai::lang.model') }}</label>
                                    <input type="text" class="form-control form-control-sm"  id="model" name="model" value="{{ old('model') }}">
                                </div>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label" for="epochs">{{ __('ai::lang.epochs') }}</label>
                                            <input type="number" min="1" class="form-control form-control-sm"  id="epochs" name="epochs" value="{{ old('epochs', 50) }}">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label" for="imgsz">{{ __('ai::lang.image_size') }}</label>
                                            <input type="number" min="64" class="form-control form-control-sm"  id="imgsz" name="imgsz" value="{{ old('imgsz', 640) }}">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label" for="batch">{{ __('ai::lang.batch_size') }}</label>
                                            <input type="number" min="1" class="form-control form-control-sm"  id="batch" name="batch" value="{{ old('batch', 16) }}">
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="device">{{ __('ai::lang.runtime_device_override') }}</label>
                                    <input type="text" class="form-control form-control-sm"  id="device" name="device" value="{{ old('device', $settings['training_device'] ?? '') }}" placeholder="{{ __('ai::lang.training_device_placeholder') }}">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="status">{{ __('ai::lang.status') }}</label>
                                    <select class="form-select form-select-sm"  id="status" name="status">
                                        @foreach ($statusOptions as $value => $label)
                                            <option value="{{ $value }}" {{ old('status') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" id="auto_dispatch" type="checkbox" name="auto_dispatch" value="1" {{ old('auto_dispatch', '1') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="auto_dispatch">
                                        {{ __('ai::lang.auto_dispatch_run') }}
                                    </label>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="started_at">{{ __('ai::lang.started_at') }}</label>
                                    <input type="datetime-local" class="form-control form-control-sm"  id="started_at" name="started_at" value="{{ old('started_at') }}">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="completed_at">{{ __('ai::lang.completed_at') }}</label>
                                    <input type="datetime-local" class="form-control form-control-sm"  id="completed_at" name="completed_at" value="{{ old('completed_at') }}">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="metrics_summary">{{ __('ai::lang.metrics_summary') }}</label>
                                    <textarea class="form-control form-control-sm"  id="metrics_summary" name="metrics_summary" rows="3">{{ old('metrics_summary') }}</textarea>
                                </div>
                                <div>
                                    <label class="form-label" for="notes">{{ __('ai::lang.notes') }}</label>
                                    <textarea class="form-control form-control-sm"  id="notes" name="notes" rows="3">{{ old('notes') }}</textarea>
                                </div>
                            </div>
                            <div class="card-footer">
                                <div class="d-flex justify-content-end">
                                    <button type="submit" class="btn btn-sm btn-primary">
                                        <i class="fas fa-save"></i>
                                        {{ __('ai::lang.save_run') }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                @endif

                <div class="{{ $canManage ? 'col-md-8' : 'col-md-12' }}">
                    <div class="card">
                        <div class="card-header">
                            <div>
                                <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ai::lang.registered_runs') }}</h3>
                                <p class="text-body-secondary small mb-0">Estado actual de cada proceso.</p>
                            </div>
                        </div>
                        <div class="card-body p-0 table-responsive">
                            <table class="table table-striped table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('ai::lang.run_name') }}</th>
                                        <th>{{ __('ai::lang.dataset') }}</th>
                                        <th>{{ __('ai::lang.stack') }}</th>
                                        <th>{{ __('ai::lang.status') }}</th>
                                        <th>{{ __('ai::lang.runtime_status') }}</th>
                                        <th>{{ __('ai::lang.started_at') }}</th>
                                        <th>{{ __('messages.action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($runs as $run)
                                        <tr>
                                            <td><span class="fw-semibold">{{ $run->run_name }}</span></td>
                                            <td>{{ $run->dataset->name ?? '--' }}</td>
                                            <td>{{ $trainingStackOptions[$run->stack] ?? $run->stack }}</td>
                                            <td>{{ $statusOptions[$run->status] ?? $run->status }}</td>
                                            <td>{{ !empty($run->runtime_last_status) ? $run->runtime_last_status : '--' }}</td>
                                            <td>{{ optional($run->started_at)->format('Y-m-d H:i') ?? '--' }}</td>
                                            <td>
                                                @if (!empty($run->runtime_run_id) && $canManage)
                                                    <form action="{{ route('ai.runs.sync', ['run' => $run->id]) }}" method="POST">
                                                        @csrf
                                                        <button type="submit" class="btn btn-outline-secondary btn-sm">
                                                            <i class="fas fa-sync"></i>
                                                            {{ __('ai::lang.sync_runtime_status') }}
                                                        </button>
                                                    </form>
                                                @else
                                                    --
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-body-secondary py-4">{{ __('ai::lang.no_runs') }}</td>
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
