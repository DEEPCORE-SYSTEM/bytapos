@extends('ecommerce::layouts.store')

@section('store-content')
@php
    $customer = $frontendData['customer'] ?? [];
    $stats = $frontendData['account']['stats'] ?? [];
    $navigation = $frontendData['navigation'] ?? [];
    $supportUrl = $frontendData['ai']['supportUrl'] ?? '#';
    $aiInstalled = !empty($frontendData['ai']['installed']);
    $symbol = $frontendData['currency']['symbol'] ?? '$';
    $precision = $frontendData['currency']['precision'] ?? 2;
    $quotationList = $quotations ?? collect();
    $logoutUrl = $customer['logoutUrl'] ?? '#';
    $profileUpdateUrl = $frontendData['account']['updateUrl'] ?? '#';
    $homeUrl = $navigation['homeUrl'] ?? url('/');
    $catalogUrl = $navigation['catalogUrl'] ?? '#';
    $hasErrors = $errors->any();
@endphp

<style>
    .account-nav-btn.active-tab {
        background: #00843d !important;
        color: #ffffff !important;
        box-shadow: 0 4px 12px rgba(0,132,61,0.22);
    }
    .account-nav-btn.active-tab i {
        color: #ffffff !important;
    }
    .account-nav-btn:hover:not(.active-tab) {
        background: #f0fdf4 !important;
        color: #00843d !important;
    }
    .mobile-tab-btn.active-tab {
        background: #00843d !important;
        color: #ffffff !important;
        box-shadow: 0 2px 8px rgba(0,132,61,0.25);
    }
</style>

<main style="background: #f8fafc; min-height: 90vh; padding: 28px 16px 56px;">
    <div style="max-width: 1240px; margin: 0 auto; display: flex; flex-direction: column; gap: 24px;">

        <div style="display: flex; align-items: center; gap: 8px; font-size: 0.75rem; font-weight: 700; color: #6c757d;">
            <a href="{{ $homeUrl }}" style="color: #6c757d; text-decoration: none; display: inline-flex; align-items: center; gap: 5px;" onmouseover="this.style.color='#00843d'" onmouseout="this.style.color='#6c757d'">
                <i data-lucide="home" style="width: 14px; height: 14px;"></i> Inicio
            </a>
            <span style="color: #ced4da;">/</span>
            <a href="{{ $catalogUrl }}" style="color: #6c757d; text-decoration: none;" onmouseover="this.style.color='#00843d'" onmouseout="this.style.color='#6c757d'">
                Tienda
            </a>
            <span style="color: #ced4da;">/</span>
            <span style="color: #00843d; font-weight: 800;">Mi Cuenta</span>
        </div>

        {{-- 1. Portal Header --}}
        @include('ecommerce::storefront.account.partials.header')

        {{-- 2. KPI Metrics Bar --}}
        @include('ecommerce::storefront.account.partials.stats')

        {{-- Flash / Error Alerts --}}
        @if (session('status') && is_array(session('status')) && !empty(session('status')['msg']))
            <div style="background: {{ !empty(session('status')['success']) ? '#ecfdf5' : '#fef2f2' }}; border: 1.5px solid {{ !empty(session('status')['success']) ? '#a7f3d0' : '#fecaca' }}; border-radius: 14px; padding: 14px 20px; display: flex; align-items: center; gap: 12px; color: {{ !empty(session('status')['success']) ? '#065f46' : '#991b1b' }}; font-size: 0.88rem; font-weight: 700;">
                <i data-lucide="{{ !empty(session('status')['success']) ? 'check-circle' : 'alert-circle' }}" style="width: 20px; height: 20px; flex-shrink: 0;"></i>
                <span>{{ session('status')['msg'] }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div style="background: #fef2f2; border: 1.5px solid #fecaca; border-radius: 14px; padding: 14px 20px; display: flex; align-items: flex-start; gap: 12px; color: #991b1b; font-size: 0.85rem;">
                <i data-lucide="alert-triangle" style="width: 20px; height: 20px; flex-shrink: 0; margin-top: 2px;"></i>
                <div>
                    <strong style="display: block; font-weight: 800;">Por favor verifica los siguientes campos:</strong>
                    <ul style="margin: 4px 0 0; padding-left: 18px; font-weight: 600;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        {{-- Mobile Horizontal Tabs Segmented Control (Visible on sm & md) --}}
        <div class="lg:hidden" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 99px; padding: 4px; display: flex; gap: 4px; overflow-x: auto; scrollbar-width: none;">
            <button type="button" data-account-tab="tab-overview" onclick="switchAccountTab('tab-overview')" class="mobile-tab-btn active-tab" style="flex: 1; border: none; background: transparent; padding: 9px 14px; border-radius: 99px; font-size: 0.78rem; font-weight: 800; white-space: nowrap; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px;">
                <i data-lucide="layout-dashboard" style="width: 14px; height: 14px;"></i> Resumen
            </button>
            <button type="button" data-account-tab="tab-orders" onclick="switchAccountTab('tab-orders')" class="mobile-tab-btn" style="flex: 1; border: none; background: transparent; padding: 9px 14px; border-radius: 99px; font-size: 0.78rem; font-weight: 800; white-space: nowrap; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px;">
                <i data-lucide="package" style="width: 14px; height: 14px;"></i> Pedidos ({{ $stats['totalOrders'] ?? 0 }})
            </button>
            <button type="button" data-account-tab="tab-quotations" onclick="switchAccountTab('tab-quotations')" class="mobile-tab-btn" style="flex: 1; border: none; background: transparent; padding: 9px 14px; border-radius: 99px; font-size: 0.78rem; font-weight: 800; white-space: nowrap; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px;">
                <i data-lucide="file-text" style="width: 14px; height: 14px;"></i> Cotizaciones ({{ $quotationList->count() }})
            </button>
            <button type="button" data-account-tab="tab-profile" onclick="switchAccountTab('tab-profile')" class="mobile-tab-btn" style="flex: 1; border: none; background: transparent; padding: 9px 14px; border-radius: 99px; font-size: 0.78rem; font-weight: 800; white-space: nowrap; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px;">
                <i data-lucide="user" style="width: 14px; height: 14px;"></i> Perfil
            </button>
            @if($aiInstalled)
                <button type="button" data-account-tab="tab-ai" onclick="switchAccountTab('tab-ai')" class="mobile-tab-btn" style="flex: 1; border: none; background: transparent; padding: 9px 14px; border-radius: 99px; font-size: 0.78rem; font-weight: 800; white-space: nowrap; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    <i data-lucide="sparkles" style="width: 14px; height: 14px;"></i> IA
                </button>
            @endif
        </div>

        {{-- Main Dashboard Layout: Sidebar + Tab Content --}}
        <div style="display: grid; grid-template-columns: 1fr; gap: 24px;" class="lg:grid-cols-[280px_1fr]">

            {{-- Desktop Sidebar --}}
            <div class="hidden lg:block" style="position: sticky; top: 90px; align-self: flex-start;">
                @include('ecommerce::storefront.account.partials.sidebar')
            </div>

            {{-- Right: Content Tab Panes --}}
            <div style="min-width: 0;">

                {{-- TAB 1: RESUMEN --}}
                <div id="tab-overview" class="account-tab-pane">
                    @include('ecommerce::storefront.account.partials.overview')
                </div>

                {{-- TAB 2: MIS PEDIDOS --}}
                <div id="tab-orders" class="account-tab-pane" style="display: none;">
                    @include('ecommerce::storefront.account.partials.orders')
                </div>

                {{-- TAB 3: MIS COTIZACIONES --}}
                <div id="tab-quotations" class="account-tab-pane" style="display: none;">
                    @include('ecommerce::storefront.account.partials.quotations')
                </div>

                {{-- TAB 4: MIS DATOS Y PERFIL --}}
                <div id="tab-profile" class="account-tab-pane" style="display: none;">
                    @include('ecommerce::storefront.account.partials.profile-form')
                </div>

                {{-- TAB 5: ASISTENTE Y PRIVACIDAD (si aplica) --}}
                @if($aiInstalled)
                    <div id="tab-ai" class="account-tab-pane" style="display: none;">
                        @include('ecommerce::storefront.account.partials.ai-preferences')
                    </div>
                @endif

            </div>

        </div>

    </div>
</main>

<script>
    function switchAccountTab(tabId) {
        // Hide all tab panes
        var panes = document.querySelectorAll('.account-tab-pane');
        panes.forEach(function(pane) {
            pane.style.display = 'none';
        });

        // Show selected pane
        var targetPane = document.getElementById(tabId);
        if (targetPane) {
            targetPane.style.display = 'block';
        }

        // Update active class on desktop sidebar buttons
        var navBtns = document.querySelectorAll('.account-nav-btn');
        navBtns.forEach(function(btn) {
            if (btn.getAttribute('data-account-tab') === tabId) {
                btn.classList.add('active-tab');
            } else {
                btn.classList.remove('active-tab');
            }
        });

        // Update active class on mobile tab buttons
        var mobileBtns = document.querySelectorAll('.mobile-tab-btn');
        mobileBtns.forEach(function(btn) {
            if (btn.getAttribute('data-account-tab') === tabId) {
                btn.classList.add('active-tab');
            } else {
                btn.classList.remove('active-tab');
            }
        });

        // Sync with browser URL hash
        if (window.history && window.history.replaceState) {
            var rawHash = tabId.replace('tab-', '');
            window.history.replaceState(null, null, '#' + rawHash);
        }

        // Re-initialize Lucide icons if dynamically revealed
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        var hasValidationErrors = {{ $hasErrors ? 'true' : 'false' }};
        var currentHash = window.location.hash ? window.location.hash.replace('#', '') : '';

        var validTabs = ['overview', 'orders', 'quotations', 'profile', 'ai', 'resumen', 'pedidos', 'cotizaciones', 'perfil', 'asistente'];

        if (hasValidationErrors) {
            switchAccountTab('tab-profile');
            return;
        }

        if (currentHash) {
            if (currentHash === 'pedidos' || currentHash === 'orders') {
                switchAccountTab('tab-orders');
            } else if (currentHash === 'cotizaciones' || currentHash === 'quotations') {
                switchAccountTab('tab-quotations');
            } else if (currentHash === 'perfil' || currentHash === 'profile') {
                switchAccountTab('tab-profile');
            } else if (currentHash === 'asistente' || currentHash === 'ai') {
                switchAccountTab('tab-ai');
            } else {
                switchAccountTab('tab-overview');
            }
        } else {
            switchAccountTab('tab-overview');
        }
    });
</script>
@endsection
