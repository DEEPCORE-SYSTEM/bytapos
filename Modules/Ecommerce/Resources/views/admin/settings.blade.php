@extends('layouts.app')
@section('title', 'Configuración de Tienda Online | Ecommerce')

@section('content')
    @php
        $selectedLocationIds = collect(old('enabled_location_ids', $settings['enabled_location_ids'] ?? []))
            ->map(function ($locationId) {
                return (int) $locationId;
            })
            ->all();
        $enabledLocationsCount = count($selectedLocationIds);
        $emailSettings = (array) ($business->email_settings ?? []);
        $smtpReady = !empty($emailSettings['use_superadmin_settings']) ||
            (!empty($emailSettings['mail_host']) && !empty($emailSettings['mail_port']) && !empty($emailSettings['mail_from_address']));
        $primaryLocation = $locations->firstWhere('id', $settings['default_location_id']) ?: $locations->first();
        $primaryStoreUrl = route('ecommerce.storefront', [$business->id]);
    @endphp

    <section class="app-content-header pb-2">
        <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="text-uppercase text-body-secondary small fw-bold">
                    <i class="fas fa-cog text-success me-1"></i> Panel de Administración Ecommerce
                </span>
                <h1 class="mb-0 fs-3 fw-bold text-dark">Configuración General de la Tienda</h1>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('ecommerce.index') }}" class="btn btn-sm btn-outline-secondary fw-semibold">
                    <i class="fas fa-chart-line me-1"></i> Panel de Pedidos
                </a>
                @if(!empty($primaryStoreUrl))
                    <a href="{{ $primaryStoreUrl }}" target="_blank" class="btn btn-sm btn-outline-success fw-bold">
                        <i class="fas fa-external-link-alt me-1"></i> Ver Tienda en Vivo
                    </a>
                @endif
            </div>
        </div>
    </section>

    <section class="app-content">
        <div class="container-fluid">
            <form action="{{ route('ecommerce.settings.update') }}" method="POST" id="ecommerce-settings-form" enctype="multipart/form-data">
                @csrf

                {{-- Action Bar: Sticky Save & Status Header --}}
                <div class="card mb-3 border-0 shadow-sm" style="background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%); border-left: 4px solid #00843d !important;">
                    <div class="card-body py-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                            <span class="badge {{ !empty($settings['enabled']) ? 'bg-success' : 'bg-warning text-dark' }} px-3 py-2 fs-6 rounded-pill">
                                <i class="fas {{ !empty($settings['enabled']) ? 'fa-check-circle' : 'fa-pause-circle' }} me-1"></i>
                                {{ !empty($settings['enabled']) ? 'Tienda Online Activa' : 'Tienda Desactivada' }}
                            </span>
                            <span class="badge bg-light text-secondary border px-3 py-2 fs-6 rounded-pill">
                                <i class="fas fa-map-marker-alt me-1 text-primary"></i>
                                Sucursales activas: <strong>{{ $enabledLocationsCount ?: $locations->count() }}</strong>
                            </span>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <button type="submit" class="btn btn-success fw-bold px-4 py-2 rounded-pill shadow-sm" style="background: #00843d; border-color: #00843d;">
                                <i class="fas fa-save me-1"></i> Guardar Cambios
                            </button>
                        </div>
                    </div>
                </div>

                @if(!$smtpReady)
                    <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm mb-3 d-flex align-items-center justify-content-between" role="alert">
                        <div>
                            <strong><i class="fas fa-exclamation-triangle me-1"></i> Correo SMTP pendiente:</strong>
                            Para que tus clientes reciban emails de confirmación y recuperación de clave, configura el servidor de correo.
                        </div>
                        <a href="{{ route('business.getBusinessSettings') }}" class="btn btn-sm btn-warning fw-bold text-dark text-nowrap ms-3">
                            Configurar Correo
                        </a>
                    </div>
                @endif

                {{-- NAVIGATION TABS (Shopify / WooCommerce Style) --}}
                <ul class="nav nav-pills mb-3 gap-2 p-2 bg-white rounded-3 border shadow-sm" id="settings-nav-tabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-bold text-nowrap px-3 py-2" id="tab-general-btn" data-bs-toggle="pill" data-bs-target="#tab-general" type="button" role="tab" aria-controls="tab-general" aria-selected="true">
                            <i class="fas fa-store me-1"></i> 1. General & Sucursales
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold text-nowrap px-3 py-2" id="tab-design-btn" data-bs-toggle="pill" data-bs-target="#tab-design" type="button" role="tab" aria-controls="tab-design" aria-selected="false">
                            <i class="fas fa-paint-brush me-1"></i> 2. Textos & Portada
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold text-nowrap px-3 py-2 text-success" id="tab-commercial-btn" data-bs-toggle="pill" data-bs-target="#tab-commercial" type="button" role="tab" aria-controls="tab-commercial" aria-selected="false">
                            <i class="fas fa-magic me-1"></i> 3. Funciones Comerciales
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold text-nowrap px-3 py-2" id="tab-payment-btn" data-bs-toggle="pill" data-bs-target="#tab-payment" type="button" role="tab" aria-controls="tab-payment" aria-selected="false">
                            <i class="fas fa-credit-card me-1"></i> 4. Medios de Pago
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold text-nowrap px-3 py-2" id="tab-contact-btn" data-bs-toggle="pill" data-bs-target="#tab-contact" type="button" role="tab" aria-controls="tab-contact" aria-selected="false">
                            <i class="fas fa-headset me-1"></i> 5. Contacto & Redes
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold text-nowrap px-3 py-2 text-primary" id="tab-landing-btn" data-bs-toggle="pill" data-bs-target="#tab-landing" type="button" role="tab" aria-controls="tab-landing" aria-selected="false">
                            <i class="fas fa-palette me-1"></i> 6. Landing & Colores
                        </button>
                    </li>
                </ul>

                {{-- TABS CONTENT CONTAINER --}}
                <div class="tab-content" id="settings-tab-content">

                    {{-- ═══════════════════════════════════════════════════
                         TAB 1: GENERAL & SUCURSALES
                    ════════════════════════════════════════════════════ --}}
                    <div class="tab-pane fade show active" id="tab-general" role="tabpanel" aria-labelledby="tab-general-btn">
                        @php
                            $tabLocked = empty($settingsAccess[\Modules\Ecommerce\Services\EcommerceAccess::SETTINGS_GENERAL]);
                        @endphp
                        <fieldset @disabled($tabLocked)>
                        @if($tabLocked)
                            <div class="alert alert-info py-2 small"><i class="fas fa-lock"></i> Pestaña de solo lectura para su rol. Al guardar se conservan sus valores actuales.</div>
                        @endif
                        <div class="row">
                            <div class="col-lg-7">
                                {{-- Activation Card --}}
                                <div class="card mb-3 border-0 shadow-sm">
                                    <div class="card-header bg-white py-3">
                                        <h3 class="card-title fs-6 fw-bold mb-0 text-dark">
                                            <i class="fas fa-toggle-on text-success me-2"></i> Estado de Publicación de la Tienda
                                        </h3>
                                    </div>
                                    <div class="card-body">
                                        <div class="border rounded p-3 mb-3 bg-light">
                                            <div class="form-check form-switch mb-1">
                                                <input class="form-check-input" id="enabled" type="checkbox" name="enabled" value="1" {{ !empty($settings['enabled']) ? 'checked' : '' }}>
                                                <label class="form-check-label fw-bold" for="enabled">
                                                    Habilitar Tienda Online Pública
                                                </label>
                                            </div>
                                            <small class="text-muted d-block">
                                                Si desactivas esta opción, los clientes verán un aviso de mantenimiento y no podrán comprar.
                                            </small>
                                        </div>

                                        <div class="border rounded p-3">
                                            <div class="form-check form-switch mb-1">
                                                <input class="form-check-input" id="show_out_of_stock_products" type="checkbox" name="show_out_of_stock_products" value="1"
                                                    {{ !empty($settings['show_out_of_stock_products']) ? 'checked' : '' }}>
                                                <label class="form-check-label fw-bold" for="show_out_of_stock_products">
                                                    Mostrar productos sin stock en la tienda
                                                </label>
                                            </div>
                                            <small class="text-muted d-block">
                                                Si está activo, los productos con stock 0 se mostrarán con etiqueta "Agotado / Consultar".
                                            </small>
                                        </div>
                                    </div>
                                </div>

                                {{-- Orders Rules Card --}}
                                <div class="card mb-3 border-0 shadow-sm">
                                    <div class="card-header bg-white py-3">
                                        <h3 class="card-title fs-6 fw-bold mb-0 text-dark">
                                            <i class="fas fa-clipboard-check text-primary me-2"></i> Reglas de Pedidos Online
                                        </h3>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label fw-bold small" for="order_prefix">Prefijo para Nº de Pedido</label>
                                                <input type="text" class="form-control" id="order_prefix" name="order_prefix"
                                                    placeholder="ECO" maxlength="12"
                                                    value="{{ old('order_prefix', $settings['order_prefix']) }}">
                                                <small class="text-muted">Ejemplo: ECO-1001, PED-1001</small>
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <label class="form-label fw-bold small" for="default_order_status">Estado Inicial del Pedido</label>
                                                <select name="default_order_status" id="default_order_status" class="form-select">
                                                    @foreach ($statusOptions as $value => $label)
                                                        <option value="{{ $value }}" {{ old('default_order_status', $settings['default_order_status']) === $value ? 'selected' : '' }}>
                                                            {{ $label }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <small class="text-muted">Estado con el que se crea la orden en el sistema.</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-5">
                                {{-- Locations Card --}}
                                <div class="card mb-3 border-0 shadow-sm">
                                    <div class="card-header bg-white py-3">
                                        <h3 class="card-title fs-6 fw-bold mb-0 text-dark">
                                            <i class="fas fa-map-marker-alt text-danger me-2"></i> Sucursales y Almacenes Habilitados
                                        </h3>
                                        <p class="text-muted small mb-0">Selecciona qué locales publicarán su inventario en la tienda online.</p>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold small" for="default_location_id">Sucursal Principal Predeterminada</label>
                                            <select name="default_location_id" id="default_location_id" class="form-select">
                                                <option value="">Automática (Primera activa)</option>
                                                @foreach ($locations as $location)
                                                    <option value="{{ $location->id }}" {{ (string) old('default_location_id', $settings['default_location_id']) === (string) $location->id ? 'selected' : '' }}>
                                                        {{ $location->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <label class="form-label fw-bold small mb-2">Habilitar Sucursales Específicas:</label>
                                        <div class="vstack gap-2">
                                            @foreach ($locations as $location)
                                                <div class="border rounded p-2 bg-light d-flex align-items-center">
                                                    <div class="form-check mb-0">
                                                        <input class="form-check-input" id="enabled_location_{{ $location->id }}" type="checkbox" name="enabled_location_ids[]" value="{{ $location->id }}"
                                                            {{ in_array((int) $location->id, $selectedLocationIds, true) ? 'checked' : '' }}>
                                                        <label class="form-check-label fw-semibold" for="enabled_location_{{ $location->id }}">{{ $location->name }}</label>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                        <small class="text-muted mt-2 d-block">Si no marcas ninguna, la tienda estará disponible para todas las sucursales activas.</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        </fieldset>
                    </div>

                    {{-- ═══════════════════════════════════════════════════
                         TAB 2: TEXTOS & PORTADA
                    ════════════════════════════════════════════════════ --}}
                    <div class="tab-pane fade" id="tab-design" role="tabpanel" aria-labelledby="tab-design-btn">
                        @php
                            $tabLocked = empty($settingsAccess[\Modules\Ecommerce\Services\EcommerceAccess::SETTINGS_DESIGN]);
                        @endphp
                        <fieldset @disabled($tabLocked)>
                        @if($tabLocked)
                            <div class="alert alert-info py-2 small"><i class="fas fa-lock"></i> Pestaña de solo lectura para su rol. Al guardar se conservan sus valores actuales.</div>
                        @endif
                        <div class="card border-0 shadow-sm mb-3">
                            <div class="card-header bg-white py-3">
                                <h3 class="card-title fs-6 fw-bold mb-0 text-dark">
                                    <i class="fas fa-heading text-primary me-2"></i> Textos Principales del Banner y Portada
                                </h3>
                                <p class="text-muted small mb-0">Personaliza la presentación de tu negocio (sirve para cualquier tipo de rubro: ferretería, telefonía, carwash, etc.)</p>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold small" for="hero_title">Título Principal de la Portada</label>
                                        <input type="text" class="form-control" id="hero_title" name="hero_title"
                                            placeholder="{{ $business->name }}"
                                            value="{{ old('hero_title', $settings['hero_title']) }}">
                                        <small class="text-muted">Si lo dejas vacío, se usará el nombre de tu empresa: <strong>{{ $business->name }}</strong>.</small>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold small" for="store_tagline">Eslogan Comercial Corto</label>
                                        <input type="text" class="form-control" id="store_tagline" name="store_tagline"
                                            maxlength="160" placeholder="Los mejores precios online con entrega garantizada"
                                            value="{{ old('store_tagline', $settings['store_tagline'] ?? '') }}">
                                        <small class="text-muted">Aparece en el pie de página y cabecera de la tienda.</small>
                                    </div>

                                    <div class="col-12 mb-3">
                                        <label class="form-label fw-bold small" for="hero_subtitle">Subtítulo Descriptivo del Banner</label>
                                        <textarea class="form-control" id="hero_subtitle" name="hero_subtitle" rows="2"
                                            placeholder="Compra fácil con stock en tiempo real, despacho a todo el país, retiro en tienda gratis y garantía oficial.">{{ old('hero_subtitle', $settings['hero_subtitle']) }}</textarea>
                                        <small class="text-muted">Texto visible debajo del título principal en el banner hero.</small>
                                    </div>

                                    <div class="col-12 mb-0">
                                        <label class="form-label fw-bold small" for="store_notice">Aviso o Comunicado Especial a Clientes</label>
                                        <textarea class="form-control" id="store_notice" name="store_notice" rows="2"
                                            placeholder="Ejemplo: Horario de atención extendido por temporada de fin de mes. Envíos programados en 24 horas.">{{ old('store_notice', $settings['store_notice']) }}</textarea>
                                        <small class="text-muted">Mensaje informativo o de promociones especiales para los compradores.</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Estilo visual del Hero de la Portada --}}
                        @php
                            $selectedHeroStyle = old('hero_style', $settings['hero_style'] ?? 'orbital');
                            $heroStyleCards = $heroStyleOptions ?? [
                                'orbital' => ['label' => 'Horizonte Vivo', 'badge' => 'Recomendado', 'description' => 'Arco planetario luminoso, constelación interactiva, titular monumental y lente panorámica curva de tus especialidades.'],
                                'eclipse' => ['label' => 'Eclipse Cinemático', 'badge' => 'Alto impacto', 'description' => 'Gran arco curvo luminoso con halo dinámico y selector en cápsulas de los pilares tecnológicos de tu empresa.'],
                                'aurora' => ['label' => 'Aurora Fluida', 'badge' => 'Vanguardia', 'description' => 'Composición escultórica de doble óvalo con auroras animadas, ondas topográficas y parallax suave al cursor.'],
                            ];
                        @endphp
                        <div class="card border-0 shadow-sm mb-3">
                            <div class="card-header bg-white py-3">
                                <h3 class="card-title fs-6 fw-bold mb-0 text-dark">
                                    <i class="fas fa-bolt text-info me-2"></i> Diseño del Hero Principal
                                </h3>
                                <p class="text-muted small mb-0">
                                    Elige entre los 3 estilos orgánicos y corporativos para la portada de tu empresa o previsualízalos en vivo antes de guardar.
                                </p>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    @foreach ($heroStyleCards as $styleKey => $styleMeta)
                                        @php $isChecked = $selectedHeroStyle === $styleKey; @endphp
                                        <div class="col-md-4">
                                            <label for="hero_style_{{ $styleKey }}" class="d-block h-100 border rounded-3 p-3 cursor-pointer {{ $isChecked ? 'border-primary bg-primary bg-opacity-10' : 'bg-light' }}" style="cursor: pointer;">
                                                <div class="d-flex align-items-center justify-content-between mb-2">
                                                    <div class="form-check mb-0">
                                                        <input class="form-check-input" type="radio" name="hero_style" id="hero_style_{{ $styleKey }}" value="{{ $styleKey }}" {{ $isChecked ? 'checked' : '' }}>
                                                        <span class="form-check-label fw-bold text-dark">{{ $styleMeta['label'] }}</span>
                                                    </div>
                                                    <span class="badge {{ $styleKey === 'orbital' ? 'bg-info text-dark' : ($styleKey === 'eclipse' ? 'bg-dark' : 'bg-primary') }} rounded-pill">
                                                        {{ $styleMeta['badge'] }}
                                                    </span>
                                                </div>
                                                <p class="small text-muted mb-2">{{ $styleMeta['description'] }}</p>
                                                @if(!empty($primaryStoreUrl))
                                                    <a href="{{ $primaryStoreUrl }}?hero={{ $styleKey }}" target="_blank" rel="noopener" class="small fw-semibold text-decoration-none">
                                                        <i class="fas fa-eye me-1"></i> Previsualizar en vivo
                                                    </a>
                                                @endif
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        {{-- Carrusel de banners de portada --}}
                        @php $heroBanners = $settings['hero_banners'] ?? []; @endphp
                        <div class="card border-0 shadow-sm mb-3">
                            <div class="card-header bg-white py-3">
                                <h3 class="card-title fs-6 fw-bold mb-0"><i class="fas fa-images me-2"></i> Carrusel de banners de portada</h3>
                                <p class="text-muted small mb-0">
                                    Sube hasta 5 imágenes que rotan en la portada de la tienda. Medida recomendada: <strong>1600 × 400 px</strong> (JPG, PNG o WEBP, máx. 4 MB).
                                    Si no subes ninguna, se muestra el banner con el título y subtítulo.
                                </p>
                            </div>
                            <div class="card-body">
                                @for ($i = 0; $i < 5; $i++)
                                    @php $banner = $heroBanners[$i] ?? null; @endphp
                                    <div class="row g-3 align-items-center {{ $i < 4 ? 'border-bottom pb-3 mb-3' : '' }}">
                                        <div class="col-md-3">
                                            <span class="fw-bold small d-block mb-1">Banner {{ $i + 1 }}</span>
                                            @if ($banner)
                                                <img src="{{ asset($banner['image']) }}" alt="" class="img-fluid rounded border" style="aspect-ratio: 4 / 1; object-fit: cover; width: 100%;">
                                            @else
                                                <div class="rounded border bg-light text-muted small d-flex align-items-center justify-content-center" style="aspect-ratio: 4 / 1;">Sin imagen</div>
                                            @endif
                                        </div>
                                        <div class="col-md-9">
                                            <div class="row g-2">
                                                <div class="col-md-6">
                                                    <label class="form-label small mb-1">{{ $banner ? 'Reemplazar imagen' : 'Subir imagen' }}</label>
                                                    <input type="file" name="banners[{{ $i }}][image]" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small mb-1">Enlace al hacer clic (opcional)</label>
                                                    <input type="text" name="banners[{{ $i }}][link]" value="{{ old('banners.'.$i.'.link', $banner['link'] ?? '') }}" class="form-control form-control-sm" placeholder="/shop/{{ $business->id }}/catalog?category_id=1 o https://...">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small mb-1">Texto alternativo (opcional)</label>
                                                    <input type="text" name="banners[{{ $i }}][alt]" value="{{ old('banners.'.$i.'.alt', $banner['alt'] ?? '') }}" maxlength="120" class="form-control form-control-sm" placeholder="Ej.: Ofertas en adaptadores WiFi">
                                                </div>
                                                @if ($banner)
                                                    <div class="col-md-6 d-flex align-items-end">
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" value="1" id="banner_remove_{{ $i }}" name="banners[{{ $i }}][remove]">
                                                            <label class="form-check-label small text-danger" for="banner_remove_{{ $i }}">Quitar este banner</label>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endfor
                            </div>
                        </div>
                        </fieldset>
                    </div>

                    <div class="tab-pane fade" id="tab-commercial" role="tabpanel" aria-labelledby="tab-commercial-btn">
                        @php
                            $tabLocked = empty($settingsAccess[\Modules\Ecommerce\Services\EcommerceAccess::SETTINGS_COMMERCIAL]);
                        @endphp
                        <fieldset @disabled($tabLocked)>
                        @if($tabLocked)
                            <div class="alert alert-info py-2 small"><i class="fas fa-lock"></i> Pestaña de solo lectura para su rol. Al guardar se conservan sus valores actuales.</div>
                        @endif
                        <div class="card border-0 shadow-sm mb-3 border-success-subtle">
                            <div class="card-header bg-white py-3 border-bottom border-success-subtle">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <h3 class="card-title fs-6 fw-bold mb-0 text-success">
                                            <i class="fas fa-magic me-2"></i> Herramientas de Conversión y Venta
                                        </h3>
                                        <p class="text-muted small mb-0">Cada una de estas herramientas se activa o desactiva con su interruptor para adaptarse a tu modelo de negocio.</p>
                                    </div>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1.5 rounded-pill fw-bold">
                                        100% Desactivable
                                    </span>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="vstack gap-3">

                                    {{-- 1. Free Shipping Bar in Cart --}}
                                    <div class="border rounded-3 p-3 bg-white shadow-sm">
                                        <div class="d-flex align-items-start justify-content-between gap-3">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input fs-5" id="enable_free_shipping_bar" type="checkbox" name="enable_free_shipping_bar" value="1"
                                                    {{ !empty($settings['enable_free_shipping_bar']) ? 'checked' : '' }}>
                                                <label class="form-check-label fw-bold fs-6 ms-2" for="enable_free_shipping_bar">
                                                    1. Barra de Progreso de "Envío Gratis" en el Carrito
                                                </label>
                                                <p class="text-muted small mb-2 ms-2">
                                                    Muestra una barra interactiva en el carrito que calcula en tiempo real cuánto le falta al cliente para calificar al despacho gratuito.
                                                </p>
                                            </div>
                                        </div>
                                        <div class="mt-2 ms-4 ps-1" style="max-width: 320px;">
                                            <label class="form-label fw-bold small text-secondary" for="free_shipping_threshold">Monto Mínimo para Envío Gratis:</label>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text fw-bold">$ / S/</span>
                                                <input type="number" class="form-control" id="free_shipping_threshold" name="free_shipping_threshold"
                                                    min="0" step="0.01" placeholder="5000"
                                                    value="{{ old('free_shipping_threshold', $settings['free_shipping_threshold'] ?? 5000) }}">
                                            </div>
                                        </div>
                                    </div>

                                    {{-- 2. WhatsApp Direct Buy Button --}}
                                    <div class="border rounded-3 p-3 bg-white shadow-sm">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input fs-5" id="enable_whatsapp_buy_button" type="checkbox" name="enable_whatsapp_buy_button" value="1"
                                                {{ !empty($settings['enable_whatsapp_buy_button']) ? 'checked' : '' }}>
                                            <label class="form-check-label fw-bold fs-6 ms-2" for="enable_whatsapp_buy_button">
                                                2. Botón Directo "Comprar / Consultar por WhatsApp" en Productos
                                            </label>
                                            <p class="text-muted small mb-0 ms-2">
                                                Permite a los compradores abrir un chat de WhatsApp con el producto y datos pre-cargados para coordinar la venta directamente.
                                            </p>
                                        </div>
                                    </div>

                                    {{-- 3. Catalog Sorting Options --}}
                                    <div class="border rounded-3 p-3 bg-white shadow-sm">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input fs-5" id="enable_catalog_sorting" type="checkbox" name="enable_catalog_sorting" value="1"
                                                {{ !empty($settings['enable_catalog_sorting']) ? 'checked' : '' }}>
                                            <label class="form-check-label fw-bold fs-6 ms-2" for="enable_catalog_sorting">
                                                3. Selector de Ordenamiento en la Tienda (Menor / Mayor Precio, A-Z)
                                            </label>
                                            <p class="text-muted small mb-0 ms-2">
                                                Habilita el menú desplegable en la tienda para que el cliente pueda filtrar los productos por precio o nombre alfabéticamente.
                                            </p>
                                        </div>
                                    </div>

                                    {{-- 4. Hero Promotional Slider / Benefits --}}
                                    <div class="border rounded-3 p-3 bg-white shadow-sm">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input fs-5" id="enable_hero_slider" type="checkbox" name="enable_hero_slider" value="1"
                                                {{ !empty($settings['enable_hero_slider']) ? 'checked' : '' }}>
                                            <label class="form-check-label fw-bold fs-6 ms-2" for="enable_hero_slider">
                                                4. Cintillo y Badges de Promociones de Temporada en la Portada
                                            </label>
                                            <p class="text-muted small mb-0 ms-2">
                                                Muestra las etiquetas comerciales "OFERTAS DE TEMPORADA · HASTA 40% OFF" y distintivos de despacho express en el banner.
                                            </p>
                                        </div>
                                    </div>

                                    {{-- 5. WhatsApp Order Notification on Confirmation --}}
                                    <div class="border rounded-3 p-3 bg-white shadow-sm">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input fs-5" id="enable_order_whatsapp_notify" type="checkbox" name="enable_order_whatsapp_notify" value="1"
                                                {{ !empty($settings['enable_order_whatsapp_notify']) ? 'checked' : '' }}>
                                            <label class="form-check-label fw-bold fs-6 ms-2" for="enable_order_whatsapp_notify">
                                                5. Botón de Notificación de Pedido por WhatsApp tras la Compra
                                            </label>
                                            <p class="text-muted small mb-0 ms-2">
                                                Al registrar un pedido con éxito, muestra un botón verde para que el comprador envíe su Nº de orden al WhatsApp de tu negocio.
                                            </p>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>
                        </fieldset>
                    </div>

                    {{-- ═══════════════════════════════════════════════════
                         TAB 4: MEDIOS DE PAGO
                    ════════════════════════════════════════════════════ --}}
                    <div class="tab-pane fade" id="tab-payment" role="tabpanel" aria-labelledby="tab-payment-btn">
                        @php
                            $tabLocked = empty($settingsAccess[\Modules\Ecommerce\Services\EcommerceAccess::SETTINGS_PAYMENT]);
                        @endphp
                        <fieldset @disabled($tabLocked)>
                        @if($tabLocked)
                            <div class="alert alert-info py-2 small"><i class="fas fa-lock"></i> Pestaña de solo lectura para su rol. Al guardar se conservan sus valores actuales.</div>
                        @endif
                        <div class="card border-0 shadow-sm mb-3">
                            <div class="card-header bg-white py-3">
                                <h3 class="card-title fs-6 fw-bold mb-0 text-dark">
                                    <i class="fas fa-wallet text-success me-2"></i> Configuración de Métodos de Pago Sin Comisión
                                </h3>
                                <p class="text-muted small mb-0">Los métodos que completes aquí se mostrarán automáticamente en el carrito y confirmación de compra.</p>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    {{-- Yape --}}
                                    <div class="col-md-6 mb-3">
                                        <div class="p-3 border rounded-3 bg-light h-100">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <span class="badge bg-purple px-2 py-1 text-white" style="background: #742284;">YAPE</span>
                                                <label class="form-label fw-bold small mb-0" for="payment_yape_number">Pago por Yape</label>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label small text-muted mb-1" for="payment_yape_number">Número de Celular:</label>
                                                <input type="text" class="form-control form-control-sm" id="payment_yape_number" name="payment_yape_number"
                                                    placeholder="999 999 999"
                                                    value="{{ old('payment_yape_number', $settings['payment_yape_number'] ?? '') }}">
                                            </div>
                                            <div>
                                                <label class="form-label small text-muted mb-1" for="payment_yape_holder">Nombre del Titular:</label>
                                                <input type="text" class="form-control form-control-sm" id="payment_yape_holder" name="payment_yape_holder"
                                                    placeholder="Ej: Juan Pérez"
                                                    value="{{ old('payment_yape_holder', $settings['payment_yape_holder'] ?? '') }}">
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Plin --}}
                                    <div class="col-md-6 mb-3">
                                        <div class="p-3 border rounded-3 bg-light h-100">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <span class="badge bg-info px-2 py-1 text-white" style="background: #00bcd4;">PLIN</span>
                                                <label class="form-label fw-bold small mb-0" for="payment_plin_number">Pago por Plin</label>
                                            </div>
                                            <div>
                                                <label class="form-label small text-muted mb-1" for="payment_plin_number">Número de Celular Plin:</label>
                                                <input type="text" class="form-control form-control-sm" id="payment_plin_number" name="payment_plin_number"
                                                    placeholder="999 999 999"
                                                    value="{{ old('payment_plin_number', $settings['payment_plin_number'] ?? '') }}">
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Bank Transfer --}}
                                    <div class="col-12 mb-3">
                                        <div class="p-3 border rounded-3 bg-light">
                                            <label class="form-label fw-bold small" for="payment_bank_details">
                                                <i class="fas fa-university text-primary me-1"></i> Cuentas Bancarias para Transferencia
                                            </label>
                                            <textarea class="form-control" id="payment_bank_details" name="payment_bank_details" rows="3"
                                                placeholder="BCP Soles: 191-XXXXXXXX-0-XX&#10;CCI: 002-191-XXXXXXXXXXXX-XX&#10;Titular: Mi Empresa S.A.C.">{{ old('payment_bank_details', $settings['payment_bank_details'] ?? '') }}</textarea>
                                            <small class="text-muted">Escribe los números de cuenta, CCI y bancos disponibles.</small>
                                        </div>
                                    </div>

                                    {{-- Instructions --}}
                                    <div class="col-12 mb-0">
                                        <label class="form-label fw-bold small" for="payment_instructions">Instrucciones Adicionales de Pago</label>
                                        <textarea class="form-control" id="payment_instructions" name="payment_instructions" rows="2"
                                            placeholder="Por favor, sube tu comprobante de pago con el número de operación para validar tu despacho de inmediato.">{{ old('payment_instructions', $settings['payment_instructions'] ?? '') }}</textarea>
                                        <small class="text-muted">Aparece en la pantalla del carrito al seleccionar el método de pago.</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        </fieldset>
                    </div>

                    {{-- ═══════════════════════════════════════════════════
                         TAB 5: CONTACTO & REDES
                    ════════════════════════════════════════════════════ --}}
                    <div class="tab-pane fade" id="tab-contact" role="tabpanel" aria-labelledby="tab-contact-btn">
                        @php
                            $tabLocked = empty($settingsAccess[\Modules\Ecommerce\Services\EcommerceAccess::SETTINGS_CONTACT]);
                        @endphp
                        <fieldset @disabled($tabLocked)>
                        @if($tabLocked)
                            <div class="alert alert-info py-2 small"><i class="fas fa-lock"></i> Pestaña de solo lectura para su rol. Al guardar se conservan sus valores actuales.</div>
                        @endif
                        <div class="card border-0 shadow-sm mb-3">
                            <div class="card-header bg-white py-3">
                                <h3 class="card-title fs-6 fw-bold mb-0 text-dark">
                                    <i class="fas fa-address-book text-primary me-2"></i> Canales de Atención y Redes Sociales
                                </h3>
                                <p class="text-muted small mb-0">Información de contacto oficial mostrada en la cabecera y pie de página de la tienda.</p>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold small" for="whatsapp_number">
                                            <i class="fab fa-whatsapp text-success me-1"></i> WhatsApp de Atención Comercial
                                        </label>
                                        <input type="text" class="form-control" id="whatsapp_number" name="whatsapp_number"
                                            placeholder="51999999999"
                                            value="{{ old('whatsapp_number', $settings['whatsapp_number']) }}">
                                        <small class="text-muted">Número con código de país para abrir el chat directo (Ej: 51987654321).</small>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold small" for="contact_phone">
                                            <i class="fas fa-phone-alt text-secondary me-1"></i> Teléfono Fijo o Central
                                        </label>
                                        <input type="text" class="form-control" id="contact_phone" name="contact_phone"
                                            placeholder="(01) 456-7890"
                                            value="{{ old('contact_phone', $settings['contact_phone']) }}">
                                        <small class="text-muted">Visible en el encabezado superior de utilidades.</small>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold small" for="contact_email">
                                            <i class="fas fa-envelope text-info me-1"></i> Correo Electrónico de Contacto
                                        </label>
                                        <input type="email" class="form-control" id="contact_email" name="contact_email"
                                            placeholder="ventas@tutienda.com"
                                            value="{{ old('contact_email', $settings['contact_email']) }}">
                                        <small class="text-muted">Email oficial para consultas o atención post-venta.</small>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold small" for="store_hours">
                                            <i class="fas fa-clock text-info me-1"></i> Horario de Atención
                                        </label>
                                        <input type="text" class="form-control" id="store_hours" name="store_hours" maxlength="120"
                                            placeholder="Lunes a Sábado: 8:00 AM - 7:00 PM"
                                            value="{{ old('store_hours', $settings['store_hours'] ?? '') }}">
                                        <small class="text-muted">Se muestra en el pie de la tienda. Si lo dejas vacío, no aparece.</small>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold small" for="facebook_url">
                                            <i class="fab fa-facebook text-primary me-1"></i> Página de Facebook (URL)
                                        </label>
                                        <input type="url" class="form-control" id="facebook_url" name="facebook_url"
                                            placeholder="https://facebook.com/minegocio"
                                            value="{{ old('facebook_url', $settings['facebook_url'] ?? '') }}">
                                        <small class="text-muted">Enlace directo a tu perfil o fanpage institucional.</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        </fieldset>
                    </div>

                    {{-- ═══════════════════════════════════════════════════
                         TAB 6: LANDING & COLORES (100% EDITABLE)
                    ════════════════════════════════════════════════════ --}}
                    @include('ecommerce::admin.partials.landing-settings-tab')

                </div>

                {{-- Bottom Sticky Save Bar --}}
                <div class="card border-0 shadow-sm mt-3 bg-white">
                    <div class="card-body py-3 d-flex justify-content-between align-items-center">
                        <span class="text-muted small">
                            <i class="fas fa-info-circle text-primary me-1"></i>
                            Los cambios se aplican de inmediato en la tienda online para todas las sucursales habilitadas.
                        </span>
                        <button type="submit" class="btn btn-success fw-bold px-5 py-2.5 rounded-pill shadow-sm" style="background: #00843d; border-color: #00843d;">
                            <i class="fas fa-save me-1"></i> Guardar Toda la Configuración
                        </button>
                    </div>
                </div>

            </form>
        </div>
    </section>
@endsection
