@php
    $navigation = $frontendData['navigation'] ?? [];
    $customer   = $frontendData['customer'] ?? [];
    $ai         = $frontendData['ai'] ?? [];
    $aiSupportEnabled = !empty($ai['installed']) && !empty($ai['supportEnabled']);
    $aiVisionEnabled = !empty($ai['installed']) && !empty($ai['visionEnabled']);
    $homeUrl    = $navigation['homeUrl'] ?? url('/');
    $catalogUrl = $navigation['catalogUrl'] ?? '#';
    $cartUrl    = $navigation['cartUrl'] ?? '#';
    $cartCount  = $navigation['cartCount'] ?? 0;
    $accountUrl = !empty($customer['authenticated'])
        ? ($customer['accountUrl'] ?? '#')
        : ($customer['loginUrl'] ?? '#');

    $currentUrl = url()->current();
    $bottomNavItems = [
        ['icon' => 'home',         'label' => 'Inicio',   'url' => $homeUrl,    'badge' => null],
        ['icon' => 'store',        'label' => 'Categorías',   'url' => $catalogUrl, 'badge' => null],
        ['icon' => 'shopping-bag', 'label' => 'Carrito',  'url' => $cartUrl,    'badge' => $cartCount],
        ['icon' => 'user-round',   'label' => 'Cuenta',   'url' => $accountUrl, 'badge' => null],
    ];
    if ($aiSupportEnabled || $aiVisionEnabled) {
        $aiUrl = $aiSupportEnabled
            ? route('ecommerce.storefront.soporte-ia', request()->route()->parameters())
            : route('ecommerce.storefront.vision-ia', request()->route()->parameters());
        array_splice($bottomNavItems, 3, 0, [[
            'icon' => $aiSupportEnabled ? 'bot' : 'scan-eye',
            'label' => 'IA',
            'url' => $aiUrl,
            'badge' => null,
        ]]);
    }
@endphp

{{-- ════════════════════════════════════════
     BOTTOM NAVIGATION — Mobile only
════════════════════════════════════════ --}}
<nav id="store-bottom-nav" aria-label="Navegación principal">
    @foreach($bottomNavItems as $i => $item)
        @php $isActive = ($currentUrl === strtok($item['url'], '#')); @endphp
        <a href="{{ $item['url'] }}"
           class="sbn-item{{ $isActive ? ' sbn-item--active' : '' }}"
           @if($isActive) aria-current="page" @endif>

            <span class="sbn-icon-wrap">
                {{-- Active indicator pill --}}
                @if($isActive)
                    <span class="sbn-active-pill"></span>
                @endif
                <i data-lucide="{{ $item['icon'] }}" class="sbn-icon"></i>
                @if(!is_null($item['badge']))
                    <span id="bottom-nav-cart-badge" data-cart-count
                          class="sbn-badge"
                          style="{{ $item['badge'] > 0 ? '' : 'display:none;' }}">{{ $item['badge'] }}</span>
                @endif
            </span>
            <span class="sbn-label">{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>

<style>
/* ─── BOTTOM NAV (PowerTech / Shopify Retail Style) ─── */
#store-bottom-nav {
    position: fixed;
    left: 0; right: 0; bottom: 0;
    z-index: 99990;
    display: grid;
    grid-template-columns: repeat({{ count($bottomNavItems) }}, 1fr);

    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border-top: 1px solid #e2e8f0;
    box-shadow: 0 -4px 16px rgba(15, 23, 42, 0.05);
    padding-bottom: var(--safe-bottom, env(safe-area-inset-bottom, 0px));
}

/* Item */
.sbn-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    min-height: 58px;
    padding: 6px 4px;
    text-decoration: none;
    -webkit-tap-highlight-color: transparent;
    transition: all 150ms ease;
    position: relative;
}
.sbn-item:active { transform: scale(0.96); }

/* Icon wrap */
.sbn-icon-wrap {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 36px; height: 26px;
}

/* Pill indicator on active */
.sbn-active-pill {
    position: absolute;
    inset: -2px 0;
    border-radius: 999px;
    background: #e0f2fe;
    border: 1px solid #bae6fd;
}

/* Icon */
.sbn-icon {
    width: 20px; height: 20px;
    color: #64748b;
    transition: color 0.2s ease, transform 0.2s ease;
    position: relative;
    z-index: 1;
}
.sbn-item--active .sbn-icon {
    color: #0284c7;
    transform: translateY(-1px);
}

/* Label */
.sbn-label {
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 0.01em;
    color: #64748b;
    transition: color 0.2s ease;
    line-height: 1;
}
.sbn-item--active .sbn-label {
    color: #0284c7;
    font-weight: 800;
}

/* Badge */
.sbn-badge {
    position: absolute;
    top: -5px; right: -4px;
    min-width: 17px; height: 17px;
    display: flex; align-items: center; justify-content: center;
    padding: 0 4px;
    border-radius: 999px;
    font-size: 9.5px;
    font-weight: 900;
    background: #f97316;
    color: #ffffff;
    box-shadow: 0 0 0 2px #ffffff;
    z-index: 2;
}

/* Top bar line on active */
.sbn-item--active::before {
    content: '';
    position: absolute;
    top: 0; left: 50%;
    transform: translateX(-50%);
    width: 30px; height: 3px;
    border-radius: 0 0 3px 3px;
    background: #0284c7;
}

/* Only show on mobile */
@media (min-width: 768px) {
    #store-bottom-nav { display: none !important; }
}
</style>
