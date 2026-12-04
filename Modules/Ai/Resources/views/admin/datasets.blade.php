@extends('layouts.app')
@section('title', __('ai::lang.datasets'))

@section('content')
        <section class="app-content-header">
            <div class="container-fluid d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <span class="text-uppercase text-body-secondary small fw-semibold">
                        <i class="fas fa-database"></i>
                        {{ __('ai::lang.datasets') }}
                    </span>
                    <h1 class="mb-1 fs-3">{{ __('ai::lang.datasets') }}</h1>
                    <p class="text-body-secondary mb-0">Registra datasets para vision y entrenamiento.</p>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('ai.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-chart-line"></i>
                        {{ __('ai::lang.dashboard') }}
                    </a>
                    <a href="{{ route('ai.runs.index') }}" class="btn btn-sm btn-primary">
                        <i class="fas fa-rocket"></i>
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

            <div class="row">
                @php
                    $canManage = \Modules\Ai\Utils\AiAccess::can(auth()->user(), \Modules\Ai\Utils\AiAccess::MANAGE_DATASETS);
                @endphp
                @if ($canManage)
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <div>
                                <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ai::lang.register_dataset') }}</h3>
                                <p class="text-body-secondary small mb-0">Agrega un dataset nuevo.</p>
                            </div>
                        </div>
                        <form action="{{ route('ai.datasets.store') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label" for="name">{{ __('ai::lang.name') }}</label>
                                    <input type="text" class="form-control form-control-sm"  id="name" name="name" value="{{ old('name') }}">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="use_case">{{ __('ai::lang.use_case') }}</label>
                                    <input type="text" class="form-control form-control-sm"  id="use_case" name="use_case" value="{{ old('use_case') }}">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="storage_disk">{{ __('ai::lang.storage_disk') }}</label>
                                    <input type="text" class="form-control form-control-sm"  id="storage_disk" name="storage_disk" value="{{ old('storage_disk', 'local') }}">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="storage_path">{{ __('ai::lang.storage_path') }}</label>
                                    <input type="text" class="form-control form-control-sm"  id="storage_path" name="storage_path" value="{{ old('storage_path') }}">
                                    <p class="form-text">{{ __('ai::lang.storage_path_help') }}</p>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="dataset_archive">{{ __('ai::lang.dataset_archive') }}</label>
                                    <input type="file" class="form-control form-control-sm"  id="dataset_archive" name="dataset_archive" accept=".zip">
                                    <p class="form-text">{{ __('ai::lang.dataset_archive_help') }}</p>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="label_format">{{ __('ai::lang.label_format') }}</label>
                                    <input type="text" class="form-control form-control-sm"  id="label_format" name="label_format" value="{{ old('label_format', 'yolo') }}">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="sample_count">{{ __('ai::lang.sample_count') }}</label>
                                    <input type="number" min="0" class="form-control form-control-sm"  id="sample_count" name="sample_count" value="{{ old('sample_count', 0) }}">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="status">{{ __('ai::lang.status') }}</label>
                                    <select class="form-select form-select-sm"  id="status" name="status">
                                        @foreach ($statusOptions as $value => $label)
                                            <option value="{{ $value }}" {{ old('status') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label" for="notes">{{ __('ai::lang.notes') }}</label>
                                    <textarea class="form-control form-control-sm"  id="notes" name="notes" rows="4">{{ old('notes') }}</textarea>
                                </div>
                            </div>
                            <div class="card-footer">
                                <div class="d-flex justify-content-end">
                                    <button type="submit" class="btn btn-sm btn-primary">
                                        <i class="fas fa-save"></i>
                                        {{ __('ai::lang.save_dataset') }}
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
                                <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ai::lang.registered_datasets') }}</h3>
                                <p class="text-body-secondary small mb-0">Datasets disponibles.</p>
                            </div>
                        </div>
                        <div class="card-body p-0 table-responsive">
                            <table class="table table-striped table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('ai::lang.name') }}</th>
                                        <th>{{ __('ai::lang.use_case') }}</th>
                                        <th>{{ __('ai::lang.storage_path') }}</th>
                                        <th>{{ __('ai::lang.dataset_archive') }}</th>
                                        <th>{{ __('ai::lang.sample_count') }}</th>
                                        <th>{{ __('ai::lang.status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($datasets as $dataset)
                                        <tr>
                                            <td><span class="fw-semibold">{{ $dataset->name }}</span></td>
                                            <td>{{ $dataset->use_case }}</td>
                                            <td><code>{{ $dataset->storage_path }}</code></td>
                                            <td>
                                                @if (!empty($dataset->archive_name))
                                                    {{ $dataset->archive_name }}
                                                @else
                                                    --
                                                @endif
                                            </td>
                                            <td>{{ $dataset->sample_count }}</td>
                                            <td>{{ $statusOptions[$dataset->status] ?? $dataset->status }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-body-secondary py-4">{{ __('ai::lang.no_datasets') }}</td>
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
