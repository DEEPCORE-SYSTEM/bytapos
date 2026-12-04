@extends('layouts.app')
@section('title', __('ai::lang.documents'))

@section('content')
        <section class="app-content-header">
            <div class="container-fluid d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <span class="text-uppercase text-body-secondary small fw-semibold">
                        <i class="fas fa-book"></i>
                        {{ __('ai::lang.documents') }}
                    </span>
                    <h1 class="mb-1 fs-3">{{ __('ai::lang.documents') }}</h1>
                    <p class="text-body-secondary mb-0">Sube manuales, FAQ o notas para la IA.</p>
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

            <div class="row">
                @php
                    $canManage = \Modules\Ai\Utils\AiAccess::can(auth()->user(), \Modules\Ai\Utils\AiAccess::MANAGE_DOCUMENTS);
                @endphp
                @if ($canManage)
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <div>
                                <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ai::lang.register_document') }}</h3>
                                <p class="text-body-secondary small mb-0">Carga una fuente nueva.</p>
                            </div>
                        </div>
                        <form action="{{ route('ai.documents.store') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label" for="title">{{ __('ai::lang.title') }}</label>
                                    <input type="text" class="form-control form-control-sm"  id="title" name="title" value="{{ old('title') }}">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="scope">{{ __('ai::lang.scope') }}</label>
                                    <select class="form-select form-select-sm"  id="scope" name="scope">
                                        @foreach ($scopeOptions as $value => $label)
                                            <option value="{{ $value }}" {{ old('scope') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="source_type">{{ __('ai::lang.source_type') }}</label>
                                    <select class="form-select form-select-sm"  id="source_type" name="source_type">
                                        @foreach ($sourceTypeOptions as $value => $label)
                                            <option value="{{ $value }}" {{ old('source_type') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="source_reference">{{ __('ai::lang.source_reference') }}</label>
                                    <input type="text" class="form-control form-control-sm"  id="source_reference" name="source_reference" value="{{ old('source_reference') }}">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="content">{{ __('ai::lang.content') }}</label>
                                    <textarea class="form-control form-control-sm"  id="content" name="content" rows="5">{{ old('content') }}</textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="uploaded_file">{{ __('ai::lang.upload_file') }}</label>
                                    <input type="file" class="form-control form-control-sm"  id="uploaded_file" name="uploaded_file" accept=".txt,.md,.csv,.json,.html,.htm,.pdf">
                                    <p class="form-text">{{ __('ai::lang.document_upload_help') }}</p>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="tags">{{ __('ai::lang.tags') }}</label>
                                    <input type="text" class="form-control form-control-sm"  id="tags" name="tags" value="{{ old('tags') }}" placeholder="{{ __('ai::lang.tags_placeholder') }}">
                                </div>
                                <div>
                                    <label class="form-label" for="status">{{ __('ai::lang.status') }}</label>
                                    <select class="form-select form-select-sm"  id="status" name="status">
                                        @foreach ($statusOptions as $value => $label)
                                            <option value="{{ $value }}" {{ old('status') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="card-footer">
                                <div class="d-flex justify-content-end">
                                    <button type="submit" class="btn btn-sm btn-primary">
                                        <i class="fas fa-save"></i>
                                        {{ __('ai::lang.save_document') }}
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
                                <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ai::lang.registered_documents') }}</h3>
                                <p class="text-body-secondary small mb-0">Lo que ya tiene cargado la IA.</p>
                            </div>
                        </div>
                        <div class="card-body p-0 table-responsive">
                            <table class="table table-striped table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('ai::lang.title') }}</th>
                                        <th>{{ __('ai::lang.scope') }}</th>
                                        <th>{{ __('ai::lang.source_type') }}</th>
                                        <th>{{ __('ai::lang.file') }}</th>
                                        <th>{{ __('ai::lang.status') }}</th>
                                        <th>{{ __('ai::lang.tags') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($documents as $document)
                                        <tr>
                                            <td><span class="fw-semibold">{{ $document->title }}</span></td>
                                            <td>{{ $scopeOptions[$document->scope] ?? $document->scope }}</td>
                                            <td>{{ $sourceTypeOptions[$document->source_type] ?? $document->source_type }}</td>
                                            <td>
                                                @if (!empty($document->file_path))
                                                    <code>{{ $document->file_path }}</code>
                                                @else
                                                    --
                                                @endif
                                            </td>
                                            <td>{{ $statusOptions[$document->status] ?? $document->status }}</td>
                                            <td>{{ $document->tags ?? '--' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-body-secondary py-4">{{ __('ai::lang.no_documents') }}</td>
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
