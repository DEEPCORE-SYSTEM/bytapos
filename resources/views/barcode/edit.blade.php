@extends('layouts.app')
@section('title', __('barcode.edit_barcode_setting'))
@section('content')
    <section class="app-content-header">
        <h1 class="mb-0 fs-3">@lang('barcode.edit_barcode_setting')</h1>
    </section>
    <section class="app-content">
        <form action="{{ action('BarcodeController@update', [$barcode->id]) }}" method="POST" id="add_barcode_settings_form" data-skip-choices data-settings-form>
            @csrf
            @method('PUT')
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-12">
                            <div class="mb-3">
                                <label for="name" class="form-label">{{ __('barcode.setting_name') }}:*</label>
                                <input type="text" name="name" id="name" class="form-control form-control-sm"
                                    value="{{ $barcode->name }}" required placeholder="{{ __('barcode.setting_name') }}">
                            </div>
                        </div>
                        <div class="col-sm-12">
                            <div class="mb-3">
                                <label for="description" class="form-label">{{ __('barcode.setting_description') }}</label>
                                <textarea name="description" id="description" class="form-control form-control-sm" placeholder="{{ __('barcode.setting_description') }}"
                                    rows="3">{{ $barcode->description }}</textarea>
                            </div>
                        </div>
                        <div class="col-sm-12">
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_continuous" value="1" id="is_continuous"
                                        {{ $barcode->is_continuous ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_continuous">{{ __('barcode.is_continuous') }}</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="mb-3">
                                <label for="top_margin" class="form-label">{{ __('barcode.top_margin') }}
                                    ({{ __('barcode.in_in') }}):*</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <span class="fas fa-arrow-up"></span>
                                    </span>
                                    <input type="number" name="top_margin" id="top_margin" class="form-control form-control-sm"
                                        value="{{ $barcode->top_margin }}" min="0" step="0.01" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="mb-3">
                                <label for="left_margin" class="form-label">{{ __('barcode.left_margin') }}
                                    ({{ __('barcode.in_in') }}):*</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <span class="fas fa-arrow-left"></span>
                                    </span>
                                    <input type="number" name="left_margin" id="left_margin" class="form-control form-control-sm"
                                        value="{{ $barcode->left_margin }}" min="0" step="0.01" required>
                                </div>
                            </div>
                        </div>
                        <div class="clearfix"></div>
                        <div class="col-sm-6">
                            <div class="mb-3">
                                <label for="width" class="form-label">{{ __('barcode.width') }} ({{ __('barcode.in_in') }}):*</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="fa fa-text-width"></i></span>
                                    <input type="number" name="width" id="width" class="form-control form-control-sm"
                                        value="{{ $barcode->width }}" min="0.1" step="0.01" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="mb-3">
                                <label for="height" class="form-label">{{ __('barcode.height') }} ({{ __('barcode.in_in') }}):*</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="fa fa-text-height"></i></span>
                                    <input type="number" name="height" id="height" class="form-control form-control-sm"
                                        value="{{ $barcode->height }}" min="0.1" step="0.01" required>
                                </div>
                            </div>
                        </div>
                        <div class="clearfix"></div>
                        <div class="col-sm-6">
                            <div class="mb-3">
                                <label for="paper_width" class="form-label">{{ __('barcode.paper_width') }}
                                    ({{ __('barcode.in_in') }}):*</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="fa fa-text-width"></i></span>
                                    <input type="number" name="paper_width" id="paper_width" class="form-control form-control-sm"
                                        value="{{ $barcode->paper_width }}" min="0.1" step="0.01" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 paper_height_div {{ $barcode->is_continuous ? 'd-none' : '' }}">
                            <div class="mb-3">
                                <label for="paper_height" class="form-label">{{ __('barcode.paper_height') }}
                                    ({{ __('barcode.in_in') }}):*</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="fa fa-text-height"></i></span>
                                    <input type="number" name="paper_height" id="paper_height" class="form-control form-control-sm"
                                        value="{{ $barcode->paper_height }}" min="0.1" step="0.01" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="mb-3">
                                <label for="stickers_in_one_row" class="form-label">{{ __('barcode.stickers_in_one_row') }}:*</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="fa fa-ellipsis-h"></i></span>
                                    <input type="number" name="stickers_in_one_row" id="stickers_in_one_row"
                                        class="form-control form-control-sm" value="{{ $barcode->stickers_in_one_row }}" min="1"
                                        required>
                                </div>
                            </div>
                        </div>
                        <div class="clearfix"></div>
                        <div class="col-sm-6">
                            <div class="mb-3">
                                <label for="row_distance" class="form-label">{{ __('barcode.row_distance') }}
                                    ({{ __('barcode.in_in') }}):*</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><span
                                            class="fas fa-arrows-alt-v"></span></span>
                                    <input type="number" name="row_distance" id="row_distance" class="form-control form-control-sm"
                                        value="{{ $barcode->row_distance }}" min="0" step="0.01" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="mb-3">
                                <label for="col_distance" class="form-label">{{ __('barcode.col_distance') }}
                                    ({{ __('barcode.in_in') }}):*</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><span
                                            class="fas fa-arrows-alt-h"></span></span>
                                    <input type="number" name="col_distance" id="col_distance" class="form-control form-control-sm"
                                        value="{{ $barcode->col_distance }}" min="0" step="0.01" required>
                                </div>
                            </div>
                        </div>
                        <div class="clearfix"></div>
                        <div class="col-sm-6 stickers_per_sheet_div {{ $barcode->is_continuous ? 'd-none' : '' }}">
                            <div class="mb-3">
                                <label for="stickers_in_one_sheet" class="form-label">{{ __('barcode.stickers_in_one_sheet') }}:*</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="fa fa-th"></i></span>
                                    <input type="number" name="stickers_in_one_sheet" id="stickers_in_one_sheet"
                                        class="form-control form-control-sm" value="{{ $barcode->stickers_in_one_sheet }}"
                                        min="1" required>
                                </div>
                            </div>
                        </div>
                        <div class="clearfix"></div>
                        <div class="col-sm-12">
                            <button type="submit" class="btn btn-sm btn-primary float-end">@lang('messages.update')</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </section>
@endsection
