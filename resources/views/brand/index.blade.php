@extends('layouts.app')
@section('title', 'Brands')
@section('content')
    <section class="app-content-header">
        <div class="container-fluid">
            <h1 class="mb-0 fs-3">@lang('brand.brands')</h1>
            <p class="text-body-secondary mb-0">@lang('brand.manage_your_brands')</p>
        </div>
    </section>
    <section class="app-content">
        <div class="container-fluid">
            @component('components.widget', ['class' => 'card-primary card-outline', 'title' => __('brand.all_your_brands')])
                @can('brand.create')
                    @slot('tool')
                        <div class="card-tools">
                            <button type="button" class="btn btn-sm btn-primary btn-modal"
                                data-href="{{ action('BrandController@create') }}" data-container=".brands_modal">
                                <i class="fa fa-plus"></i> @lang('messages.add')</button>
                        </div>
                    @endslot
                @endcan
                @can('brand.view')
                    <div class="table-responsive">
                        <table class="table table-sm table-striped table-hover align-middle" id="brands_table">
                            <thead>
                                <tr>
                                    <th>@lang('brand.brands')</th>
                                    <th>@lang('brand.note')</th>
                                    <th>@lang('messages.action')</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                @endcan
            @endcomponent
            <div class="modal fade brands_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
            </div>
        </div>
    </section>
@endsection
