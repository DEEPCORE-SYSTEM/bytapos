@extends('layouts.app')
@section('title', __('ai::lang.commercial_intelligence'))

@php
    $filters = $snapshot['filters'];
    $summary = $snapshot['summary'];
    $periods = $snapshot['periods'];
    $quickCards = [
        [
            'icon' => 'fas fa-exclamation-triangle',
            'title' => __('ai::lang.restock_now'),
            'value' => $summary['critical_items_count'],
            'hint' => __('ai::lang.quick_hint_critical'),
            'tone' => 'warning',
        ],
        [
            'icon' => 'fas fa-eye',
            'title' => __('ai::lang.watch_next'),
            'value' => $summary['watch_items_count'],
            'hint' => __('ai::lang.quick_hint_watch'),
            'tone' => 'info',
        ],
        [
            'icon' => 'fas fa-chart-line',
            'title' => __('ai::lang.rising_products'),
            'value' => count($snapshot['growth_items']),
            'hint' => __('ai::lang.quick_hint_growth'),
            'tone' => 'success',
        ],
        [
            'icon' => 'fas fa-box-open',
            'title' => __('ai::lang.low_movement'),
            'value' => count($snapshot['slow_movers']),
            'hint' => __('ai::lang.quick_hint_slow'),
            'tone' => 'info',
        ],
    ];

    $sections = [
        [
            'icon' => 'fas fa-exclamation-triangle',
            'title' => __('ai::lang.critical_items'),
            'hint' => __('ai::lang.quick_hint_critical'),
            'rows' => $snapshot['critical_items'],
            'tone' => 'warning',
        ],
        [
            'icon' => 'fas fa-eye',
            'title' => __('ai::lang.watch_items'),
            'hint' => __('ai::lang.quick_hint_watch'),
            'rows' => $snapshot['watch_items'],
            'tone' => 'info',
        ],
        [
            'icon' => 'fas fa-chart-line',
            'title' => __('ai::lang.growth_items'),
            'hint' => __('ai::lang.quick_hint_growth'),
            'rows' => $snapshot['growth_items'],
            'tone' => 'success',
        ],
        [
            'icon' => 'fas fa-box-open',
            'title' => __('ai::lang.slow_movers'),
            'hint' => __('ai::lang.quick_hint_slow'),
            'rows' => $snapshot['slow_movers'],
            'tone' => 'info',
        ],
    ];
    $toneClasses = [
        'warning' => 'text-bg-warning',
        'info' => 'text-bg-info',
        'success' => 'text-bg-success',
    ];
@endphp

@section('content')
        <section class="app-content-header">
            <div class="container-fluid d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <span class="text-uppercase text-body-secondary small fw-semibold">
                        <i class="fas fa-briefcase"></i>
                        {{ __('ai::lang.commercial_intelligence') }}
                    </span>
                    <h1 class="mb-1 fs-3">{{ __('ai::lang.commercial_intelligence') }}</h1>
                    <p class="text-body-secondary mb-2">Anticipa la demanda y decide qué productos reponer.</p>

                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge text-bg-info">
                            <i class="fas fa-building"></i>
                            {{ $business->name }}
                        </span>
                        <span class="badge text-bg-info">
                            <i class="fas fa-calendar-alt"></i>
                            {{ __('ai::lang.summary_period') }}: {{ $periods['recent_start']->format('Y-m-d') }} - {{ $periods['recent_end']->format('Y-m-d') }}
                        </span>
                        <span class="badge {{ $summary['critical_items_count'] > 0 ? 'text-bg-warning' : 'text-bg-success' }}">
                            <i class="fas fa-exclamation-triangle"></i>
                            {{ __('ai::lang.critical_restock') }}: {{ $summary['critical_items_count'] }}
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
            <div class="card mb-3">
                <form method="GET" action="{{ route('ai.commercial') }}">
                    <div class="card-body">
                        <div class="mb-3">
                            <h3 class="card-title mb-1 fs-6 fw-semibold mb-0">{{ __('ai::lang.simple_filters') }}</h3>
                            <p class="text-body-secondary small mb-0">Ajusta el periodo y mira el resumen.</p>
                        </div>
                        <div class="row">
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <label class="form-label" for="history_days">{{ __('ai::lang.history_days') }}</label>
                                    <input type="number" class="form-control form-control-sm"  id="history_days" name="history_days" min="28" max="183" value="{{ $filters['history_days'] }}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <label class="form-label" for="forecast_days">{{ __('ai::lang.forecast_days') }}</label>
                                    <input type="number" class="form-control form-control-sm"  id="forecast_days" name="forecast_days" min="7" max="90" value="{{ $filters['forecast_days'] }}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <label class="form-label" for="lead_time_days">{{ __('ai::lang.lead_time_days') }}</label>
                                    <input type="number" class="form-control form-control-sm"  id="lead_time_days" name="lead_time_days" min="1" max="90" value="{{ $filters['lead_time_days'] }}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <label class="form-label" for="limit">{{ __('ai::lang.analysis_depth') }}</label>
                                    <input type="number" class="form-control form-control-sm"  id="limit" name="limit" min="5" max="25" value="{{ $filters['limit'] }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mt-4 pt-1">
                                    <button type="submit" class="btn btn-sm btn-primary">
                                        <i class="fas fa-filter"></i>
                                        {{ __('ai::lang.apply_filters') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 mb-3">
                <article class="col"><div class="card card-body h-100"><i class="fas fa-cash-register text-primary fs-4 mb-2"></i><span class="text-body-secondary">{{ __('ai::lang.net_sales') }}</span><strong class="fs-4">@format_currency($summary['sales_net_current'])</strong><small class="d-block fs-6 fw-normal text-body-secondary">Cambio: {{ $summary['sales_trend_percent'] ?? 0 }}%</small></div></article>
                <article class="col"><div class="card card-body h-100"><i class="fas fa-dolly-flatbed text-primary fs-4 mb-2"></i><span class="text-body-secondary">{{ __('ai::lang.net_purchases') }}</span><strong class="fs-4">@format_currency($summary['purchase_net_current'])</strong><small class="d-block fs-6 fw-normal text-body-secondary">Cambio: {{ $summary['purchase_trend_percent'] ?? 0 }}%</small></div></article>
                <article class="col"><div class="card card-body h-100"><i class="fas fa-chart-area text-primary fs-4 mb-2"></i><span class="text-body-secondary">{{ __('ai::lang.projected_units') }}</span><strong class="fs-4">{{ number_format($summary['forecast_units_total'], 0) }}</strong><small class="d-block fs-6 fw-normal text-body-secondary">Próximos {{ $filters['forecast_days'] }} {{ __('ai::lang.days_suffix') }}</small></div></article>
                <article class="col"><div class="card card-body h-100"><i class="fas fa-boxes text-primary fs-4 mb-2"></i><span class="text-body-secondary">{{ __('ai::lang.replenishment_units') }}</span><strong class="fs-4">{{ number_format($summary['recommended_purchase_total'], 0) }}</strong><small class="d-block fs-6 fw-normal text-body-secondary">{{ __('ai::lang.watch_restock') }}: {{ $summary['watch_items_count'] }}</small></div></article>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <div>
                        <h3 class="card-title fs-6 fw-semibold mb-0">{{ __('ai::lang.what_this_shows') }}</h3>
                        <p class="text-body-secondary small mb-0">Resumen visual para decidir sin leer mucho.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3">
                        @foreach ($quickCards as $card)
                            <div class="col">
                            <div class="card card-body h-100">
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    <span class="badge {{ $toneClasses[$card['tone']] }}"><i class="{{ $card['icon'] }}"></i></span>
                                    <span class="badge {{ $toneClasses[$card['tone']] }}">{{ number_format($card['value']) }}</span>
                                </div>
                                <strong class="fs-3 mt-2">{{ number_format($card['value']) }}</strong>
                                <div class="fw-semibold">{{ $card['title'] }}</div>
                                <p class="text-body-secondary small mb-0">{{ $card['hint'] }}</p>
                            </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            @if (! $snapshot['has_data'])
                <div class="card mb-3">
                    <div class="card-body">
                        <p class="text-center text-body-secondary mb-0">{{ __('ai::lang.no_commercial_data') }}</p>
                    </div>
                </div>
            @endif

            <div class="row">
                @foreach ($sections as $section)
                    <div class="col-md-6">
                        <div class="card mb-3">
                            <div class="card-header d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <h3 class="card-title fs-6 fw-semibold mb-0">{{ $section['title'] }}</h3>
                                    <p class="text-body-secondary small mb-0">{{ $section['hint'] }}</p>
                                </div>
                                <span class="badge {{ $toneClasses[$section['tone']] }}">{{ count($section['rows']) }}</span>
                            </div>
                            <div class="card-body">
                                <div class="vstack gap-3">
                                    @forelse ($section['rows'] as $item)
                                        <div class="border rounded p-3">
                                            <div class="d-flex align-items-center justify-content-between gap-2">
                                                <div>
                                                    <p class="fw-semibold mb-0">{{ $item['label'] }}</p>
                                                    <span class="text-primary small fw-semibold">{{ $item['sku'] ?: '--' }}</span>
                                                </div>
                                                <span class="badge {{ $toneClasses[$section['tone']] }}"><i class="{{ $section['icon'] }}"></i></span>
                                            </div>
                                            <div class="row row-cols-2 row-cols-xl-4 g-2 mt-1">
                                                <div class="col"><div class="bg-body-tertiary border rounded p-2 h-100">
                                                    <span class="d-block text-body-secondary small text-uppercase">{{ __('ai::lang.current_stock') }}</span>
                                                    <strong>{{ number_format($item['current_stock'], 0) }}</strong>
                                                </div></div>
                                                <div class="col"><div class="bg-body-tertiary border rounded p-2 h-100">
                                                    <span class="d-block text-body-secondary small text-uppercase">{{ __('ai::lang.sell_rate') }}</span>
                                                    <strong>{{ number_format($item['recent_qty'], 0) }}</strong>
                                                </div></div>
                                                <div class="col"><div class="bg-body-tertiary border rounded p-2 h-100">
                                                    <span class="d-block text-body-secondary small text-uppercase">{{ __('ai::lang.forecast_qty') }}</span>
                                                    <strong>{{ number_format($item['forecast_qty'], 0) }}</strong>
                                                </div></div>
                                                <div class="col"><div class="bg-body-tertiary border rounded p-2 h-100">
                                                    <span class="d-block text-body-secondary small text-uppercase">{{ __('ai::lang.action_needed') }}</span>
                                                    <strong>{{ number_format($item['recommended_purchase_qty'], 0) }}</strong>
                                                </div></div>
                                            </div>
                                            <p class="text-body-secondary small mt-2 mb-0">
                                                Venta esperada: {{ number_format($item['forecast_lower'], 0) }}–{{ number_format($item['forecast_upper'], 0) }} unidades ·
                                                {{ __('ai::lang.confidence_'.$item['forecast_confidence']) }}
                                            </p>
                                        </div>
                                    @empty
                                        <p class="text-center text-body-secondary mb-0">{{ __('ai::lang.no_commercial_data') }}</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            </div>
        </section>
@endsection
