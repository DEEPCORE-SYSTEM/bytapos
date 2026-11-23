@extends('layouts.app')
@section('title', __('repair::lang.repair') . ' ' . __('business.dashboard'))

@section('content')
@include('repair::layouts.nav')

<section class="app-content-header d-print-none">
    <div class="container-fluid">
        <div class="d-flex align-items-center justify-content-between gap-3">
            <div>
                <h1 class="mb-1 fs-3">@lang('repair::lang.repair')</h1>
                <p class="text-muted mb-0">@lang('business.dashboard')</p>
            </div>
            <i class="fas fa-tools fa-2x text-primary" aria-hidden="true"></i>
        </div>
    </div>
</section>

<section class="app-content d-print-none">
    <div class="container-fluid">
        <div class="card mb-3">
            <div class="card-header py-2">
                <h2 class="card-title mb-0">@lang('repair::lang.job_sheets_by_status')</h2>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    @forelse($job_sheets_by_status as $job_sheet)
                        <div class="col-xl-3 col-md-4 col-sm-6">
                            <article class="card h-100 shadow-sm border-0" style="border-top: 3px solid {{$job_sheet->color}} !important;">
                                <div class="card-body d-flex align-items-center justify-content-between gap-3 py-3">
                                    <div class="min-w-0">
                                        <p class="text-muted small mb-1 text-truncate">{{$job_sheet->status_name}}</p>
                                        <p class="fs-4 fw-bold mb-0">{{$job_sheet->total_job_sheets}}</p>
                                    </div>
                                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white flex-shrink-0" style="width: 42px; height: 42px; background-color: {{$job_sheet->color}};">
                                        <i class="fas fa-clipboard-list" aria-hidden="true"></i>
                                    </span>
                                </div>
                            </article>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="alert alert-info mb-0" role="status">@lang('repair::lang.no_report_found')</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        @if(in_array('service_staff', $enabled_modules))
            <div class="row g-3">
                <div class="col-12">
                    @component('components.widget')
                        @slot('title')
                            @lang('repair::lang.job_sheets_by_service_staff')
                        @endslot
                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>@lang('restaurant.service_staff')</th>
                                        <th>@lang('repair::lang.total_job_sheets')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($job_sheets_by_service_staff as $job_sheet)
                                        <tr>
                                            <td>{{$loop->iteration}}</td>
                                            <td>{{$job_sheet->service_staff}}</td>
                                            <td>{{$job_sheet->total_job_sheets}}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endcomponent
                </div>
            </div>
        @endif

        <div class="row g-3">
            <div class="col-12">
                @component('components.widget')
                    @slot('title')
                        @lang('repair::lang.trending_brands')
                    @endslot
                    {!!$trending_brand_chart->container()!!}
                @endcomponent
            </div>
            <div class="col-12">
                @component('components.widget')
                    @slot('title')
                        @lang('repair::lang.trending_devices')
                    @endslot
                    {!!$trending_devices_chart->container()!!}
                @endcomponent
            </div>
            <div class="col-12">
                @component('components.widget')
                    @slot('title')
                        @lang('repair::lang.trending_device_models')
                    @endslot
                    {!!$trending_dm_chart->container()!!}
                @endcomponent
            </div>
        </div>
    </div>
</section>
@stop

@section('javascript')
    {!!$trending_devices_chart->script()!!}
    {!!$trending_dm_chart->script()!!}
    {!!$trending_brand_chart->script()!!}
@endsection
