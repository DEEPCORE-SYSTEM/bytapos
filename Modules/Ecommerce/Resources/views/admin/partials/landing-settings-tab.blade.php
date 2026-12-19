@php
    $tabLocked = empty($settingsAccess[\Modules\Ecommerce\Services\EcommerceAccess::SETTINGS_DESIGN]);
    $lc = $landingContent ?? [];
    $lSec = $settings['landing_sections'] ?? [
        'services' => true, 'portfolio' => true, 'showroom' => true,
        'about' => true, 'location' => true, 'interactive' => true, 'contact' => true,
    ];
    $presets = $landingThemePresets ?? [];
    $currentPreset = old('landing_theme_preset', $settings['landing_theme_preset'] ?? 'cyan');
    $bgColor = old('landing_bg_color', $settings['landing_bg_color'] ?? '#040711');
    $accentColor = old('landing_accent_color', $settings['landing_accent_color'] ?? '#22d3ee');
    $secondaryColor = old('landing_accent_secondary', $settings['landing_accent_secondary'] ?? '#2563eb');
    $sectionLabels = [
        'services' => 'Servicios',
        'portfolio' => 'Portafolio / Proyectos',
        'showroom' => 'Showroom & Tienda',
        'about' => 'La Empresa / Nosotros',
        'location' => 'Ubicación / Instalaciones',
        'interactive' => 'Antes/Después & Cotizador',
        'contact' => 'Contacto & Formulario',
    ];
@endphp

<div class="tab-pane fade" id="tab-landing" role="tabpanel" aria-labelledby="tab-landing-btn">
    <fieldset @disabled($tabLocked)>
        @if($tabLocked)
            <div class="alert alert-info py-2 small"><i class="fas fa-lock"></i> Pestaña de solo lectura para su rol. Al guardar se conservan sus valores actuales.</div>
        @endif

        {{-- 1. Paleta de Colores & Presets --}}
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h3 class="card-title fs-6 fw-bold mb-0 text-dark">
                        <i class="fas fa-palette text-primary me-2"></i> Colores y Atmósfera del Landing
                    </h3>
                    <p class="text-muted small mb-0">Elige una paleta predefinida o personaliza tus 3 colores; todo el landing (Hero, degradados, luces y botones) se adapta automáticamente.</p>
                </div>
                @if(!empty($primaryStoreUrl))
                    <a href="{{ $primaryStoreUrl }}?hero={{ $settings['hero_style'] ?? 'orbital' }}&theme={{ $currentPreset !== 'custom' ? $currentPreset : 'cyan' }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary fw-bold rounded-pill">
                        <i class="fas fa-eye me-1"></i> Probar Temas en Vivo
                    </a>
                @endif
            </div>
            <div class="card-body">
                <input type="hidden" name="landing_theme_preset" id="landing_theme_preset" value="{{ $currentPreset }}">

                <div class="d-flex flex-wrap gap-2 mb-3">
                    @foreach($presets as $pKey => $pMeta)
                        <button type="button"
                            class="btn btn-sm rounded-pill d-inline-flex align-items-center gap-2 px-3 py-2 border {{ $currentPreset === $pKey ? 'btn-dark fw-bold' : 'btn-light text-dark' }}"
                            data-theme-preset="{{ $pKey }}"
                            data-bg="{{ $pMeta['bg'] }}"
                            data-accent="{{ $pMeta['accent'] }}"
                            data-secondary="{{ $pMeta['secondary'] }}"
                            onclick="applyLandingPreset(this)">
                            <span style="width:14px;height:14px;border-radius:50%;background:linear-gradient(135deg, {{ $pMeta['accent'] }}, {{ $pMeta['secondary'] }});display:inline-block;"></span>
                            <span>{{ $pMeta['label'] }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="row g-3 align-items-center">
                    <div class="col-md-3">
                        <label class="form-label fw-bold small mb-1" for="landing_bg_color">Color de Fondo Base</label>
                        <div class="input-group input-group-sm">
                            <input type="color" class="form-control form-control-color" id="landing_bg_color" name="landing_bg_color" value="{{ $bgColor }}" oninput="syncLandingColorPreview(true)">
                            <input type="text" class="form-control font-monospace" id="landing_bg_color_hex" value="{{ $bgColor }}" readonly>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small mb-1" for="landing_accent_color">Acento Principal (Botones / Luz)</label>
                        <div class="input-group input-group-sm">
                            <input type="color" class="form-control form-control-color" id="landing_accent_color" name="landing_accent_color" value="{{ $accentColor }}" oninput="syncLandingColorPreview(true)">
                            <input type="text" class="form-control font-monospace" id="landing_accent_color_hex" value="{{ $accentColor }}" readonly>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small mb-1" for="landing_accent_secondary">Acento Secundario (Auroras)</label>
                        <div class="input-group input-group-sm">
                            <input type="color" class="form-control form-control-color" id="landing_accent_secondary" name="landing_accent_secondary" value="{{ $secondaryColor }}" oninput="syncLandingColorPreview(true)">
                            <input type="text" class="form-control font-monospace" id="landing_accent_secondary_hex" value="{{ $secondaryColor }}" readonly>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div id="landing-color-preview" class="rounded-4 p-3 text-center text-white fw-bold small" style="background: radial-gradient(circle at 20% 20%, {{ $secondaryColor }}, transparent 60%), radial-gradient(circle at 85% 75%, {{ $accentColor }}55, transparent 60%), {{ $bgColor }}; border: 1px solid {{ $accentColor }}66;">
                            <span id="landing-preview-pill" class="d-inline-block px-3 py-1 rounded-pill" style="background: {{ $accentColor }}; color: #04141f; font-size: 11px;">Vista previa de acento</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Secciones Visibles --}}
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-3">
                <h3 class="card-title fs-6 fw-bold mb-0 text-dark">
                    <i class="fas fa-layer-group text-info me-2"></i> Secciones Visibles del Landing
                </h3>
                <p class="text-muted small mb-0">Activa o desactiva las secciones que quieras mostrar en tu página principal.</p>
            </div>
            <div class="card-body">
                <div class="row g-2">
                    @foreach($sectionLabels as $secKey => $secTitle)
                        <div class="col-md-3 col-sm-6">
                            <div class="border rounded-3 p-2 bg-light">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="landing_sec_{{ $secKey }}" name="landing_sections[{{ $secKey }}]" value="1" {{ !empty($lSec[$secKey]) ? 'checked' : '' }}>
                                    <label class="form-check-label small fw-semibold" for="landing_sec_{{ $secKey }}">{{ $secTitle }}</label>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 3. Acordeón de Contenido e Imágenes Editables --}}
        <div class="accordion shadow-sm rounded-3 overflow-hidden mb-3" id="landingEditorAccordion">

            {{-- A. Hero & Escenas --}}
            <div class="accordion-item border-0 border-bottom">
                <h2 class="accordion-header">
                    <button class="accordion-button fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#lcHero" aria-expanded="true">
                        <i class="fas fa-star text-info me-2"></i> 1. Hero: Etiqueta, Botones y 4 Escenas Visuales
                    </button>
                </h2>
                <div id="lcHero" class="accordion-collapse collapse show" data-bs-parent="#landingEditorAccordion">
                    <div class="accordion-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-12">
                                <label class="form-label fw-bold small">Etiqueta Superior (Eyebrow)</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[hero][eyebrow]" value="{{ $lc['hero']['eyebrow'] ?? '' }}" placeholder="Ej: {{ $business->name }} · Soluciones Tecnológicas · Perú (vacío = automático)">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold small">Botón Principal (Texto)</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[hero][cta_primary_label]" value="{{ $lc['hero']['cta_primary_label'] ?? '' }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold small">Botón Principal (Enlace)</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[hero][cta_primary_url]" value="{{ $lc['hero']['cta_primary_url'] ?? '#portafolio' }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold small">Botón Secundario (Texto)</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[hero][cta_secondary_label]" value="{{ $lc['hero']['cta_secondary_label'] ?? '' }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold small">Botón Secundario (Enlace)</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[hero][cta_secondary_url]" value="{{ $lc['hero']['cta_secondary_url'] ?? '#servicios' }}">
                            </div>
                        </div>
                        <hr class="my-3">
                        <p class="small fw-bold text-muted mb-2">Las 4 escenas/especialidades del Hero (puedes subir imagen propia JPG/PNG/WEBP máx. 4 MB o pegar URL https://):</p>
                        <div class="row g-3">
                            @foreach(($lc['hero']['scenes'] ?? []) as $i => $sc)
                                <div class="col-md-6">
                                    <div class="border rounded-3 p-3 bg-light h-100">
                                        <span class="badge bg-dark mb-2">Escena 0{{ $i + 1 }}</span>
                                        <div class="mb-2">
                                            <label class="form-label small mb-1 fw-semibold">Título / Pestaña</label>
                                            <input type="text" class="form-control form-control-sm" name="landing_content[hero][scenes][{{ $i }}][label]" value="{{ $sc['label'] ?? '' }}">
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small mb-1 fw-semibold">Frase descriptiva</label>
                                            <input type="text" class="form-control form-control-sm" name="landing_content[hero][scenes][{{ $i }}][tagline]" value="{{ $sc['tagline'] ?? '' }}">
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small mb-1 fw-semibold">Subir imagen nueva</label>
                                            <input type="file" class="form-control form-control-sm" name="landing_uploads[hero_scenes][{{ $i }}]" accept="image/jpeg,image/png,image/webp">
                                        </div>
                                        <div>
                                            <label class="form-label small mb-1 text-muted">o URL actual / externa</label>
                                            <input type="text" class="form-control form-control-sm" name="landing_content[hero][scenes][{{ $i }}][image]" value="{{ $sc['image'] ?? '' }}">
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- B. Servicios --}}
            <div class="accordion-item border-0 border-bottom">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#lcServices">
                        <i class="fas fa-tools text-primary me-2"></i> 2. Sección Servicios (6 pistas luminosas)
                    </button>
                </h2>
                <div id="lcServices" class="accordion-collapse collapse" data-bs-parent="#landingEditorAccordion">
                    <div class="accordion-body">
                        <div class="row g-2 mb-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Etiqueta</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[services][label]" value="{{ $lc['services']['label'] ?? '' }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Título</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[services][title]" value="{{ $lc['services']['title'] ?? '' }}">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-bold">Subtítulo</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[services][subtitle]" value="{{ $lc['services']['subtitle'] ?? '' }}">
                            </div>
                        </div>
                        <div class="row g-3">
                            @foreach(($lc['services']['items'] ?? []) as $i => $srv)
                                <div class="col-md-4">
                                    <div class="border rounded-3 p-3 bg-light h-100">
                                        <span class="badge bg-secondary mb-2">0{{ $i + 1 }}</span>
                                        <input type="text" class="form-control form-control-sm mb-2 fw-semibold" name="landing_content[services][items][{{ $i }}][title]" value="{{ $srv['title'] ?? '' }}" placeholder="Título del servicio">
                                        <textarea class="form-control form-control-sm" rows="2" name="landing_content[services][items][{{ $i }}][description]" placeholder="Descripción">{{ $srv['description'] ?? '' }}</textarea>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- C. Portafolio --}}
            <div class="accordion-item border-0 border-bottom">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#lcPortfolio">
                        <i class="fas fa-images text-success me-2"></i> 3. Portafolio / Trabajos (5 escenas con foto)
                    </button>
                </h2>
                <div id="lcPortfolio" class="accordion-collapse collapse" data-bs-parent="#landingEditorAccordion">
                    <div class="accordion-body">
                        <div class="row g-2 mb-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Etiqueta</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[portfolio][label]" value="{{ $lc['portfolio']['label'] ?? '' }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Título</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[portfolio][title]" value="{{ $lc['portfolio']['title'] ?? '' }}">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-bold">Subtítulo</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[portfolio][subtitle]" value="{{ $lc['portfolio']['subtitle'] ?? '' }}">
                            </div>
                        </div>
                        <div class="row g-3">
                            @foreach(($lc['portfolio']['items'] ?? []) as $i => $proj)
                                <div class="col-md-6">
                                    <div class="border rounded-3 p-3 bg-light h-100">
                                        <span class="badge bg-dark mb-2">Proyecto 0{{ $i + 1 }}</span>
                                        <div class="row g-2">
                                            <div class="col-md-5">
                                                <input type="text" class="form-control form-control-sm" name="landing_content[portfolio][items][{{ $i }}][tag]" value="{{ $proj['tag'] ?? '' }}" placeholder="Categoría">
                                            </div>
                                            <div class="col-md-7">
                                                <input type="text" class="form-control form-control-sm fw-semibold" name="landing_content[portfolio][items][{{ $i }}][title]" value="{{ $proj['title'] ?? '' }}" placeholder="Título">
                                            </div>
                                            <div class="col-12">
                                                <input type="text" class="form-control form-control-sm" name="landing_content[portfolio][items][{{ $i }}][description]" value="{{ $proj['description'] ?? '' }}" placeholder="Descripción corta">
                                            </div>
                                            <div class="col-md-6">
                                                <input type="file" class="form-control form-control-sm" name="landing_uploads[portfolio][{{ $i }}]" accept="image/jpeg,image/png,image/webp">
                                            </div>
                                            <div class="col-md-6">
                                                <input type="text" class="form-control form-control-sm" name="landing_content[portfolio][items][{{ $i }}][image]" value="{{ $proj['image'] ?? '' }}" placeholder="URL de imagen">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- D. Showroom & Nosotros --}}
            <div class="accordion-item border-0 border-bottom">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#lcShowroomAbout">
                        <i class="fas fa-building text-warning me-2"></i> 4. Showroom y Sección "Nosotros"
                    </button>
                </h2>
                <div id="lcShowroomAbout" class="accordion-collapse collapse" data-bs-parent="#landingEditorAccordion">
                    <div class="accordion-body">
                        <h6 class="fw-bold text-primary mb-2">Showroom / Experiencia</h6>
                        <div class="row g-2 mb-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Etiqueta</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[showroom][label]" value="{{ $lc['showroom']['label'] ?? '' }}">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-bold">Título</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[showroom][title]" value="{{ $lc['showroom']['title'] ?? '' }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Texto Botón Tienda</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[showroom][cta_label]" value="{{ $lc['showroom']['cta_label'] ?? '' }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Descripción</label>
                                <textarea class="form-control form-control-sm" rows="3" name="landing_content[showroom][description]">{{ $lc['showroom']['description'] ?? '' }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Beneficios / Horarios (uno por línea)</label>
                                <textarea class="form-control form-control-sm" rows="3" name="landing_content[showroom][bullets_text]">{{ implode("\n", $lc['showroom']['bullets'] ?? []) }}</textarea>
                            </div>
                            @foreach(($lc['showroom']['images'] ?? []) as $i => $shImg)
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Foto Showroom {{ $i + 1 }}</label>
                                    <input type="file" class="form-control form-control-sm mb-1" name="landing_uploads[showroom][{{ $i }}]" accept="image/jpeg,image/png,image/webp">
                                    <input type="text" class="form-control form-control-sm" name="landing_content[showroom][images][{{ $i }}]" value="{{ $shImg }}">
                                </div>
                            @endforeach
                        </div>

                        <hr class="my-3">
                        <h6 class="fw-bold text-primary mb-2">Nosotros / La Empresa</h6>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Etiqueta</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[about][label]" value="{{ $lc['about']['label'] ?? '' }}">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-bold">Título</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[about][title]" value="{{ $lc['about']['title'] ?? '' }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Descripción</label>
                                <textarea class="form-control form-control-sm" rows="3" name="landing_content[about][description]">{{ $lc['about']['description'] ?? '' }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Pilares (uno por línea)</label>
                                <textarea class="form-control form-control-sm" rows="3" name="landing_content[about][bullets_text]">{{ implode("\n", $lc['about']['bullets'] ?? []) }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Subir foto Nosotros</label>
                                <input type="file" class="form-control form-control-sm" name="landing_uploads[about]" accept="image/jpeg,image/png,image/webp">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small text-muted">o URL de imagen</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[about][image]" value="{{ $lc['about']['image'] ?? '' }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- E. Ubicación, Interactivo y Contacto --}}
            <div class="accordion-item border-0">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#lcLocContact">
                        <i class="fas fa-map-marked-alt text-danger me-2"></i> 5. Instalaciones, Antes/Después, Cotizador y Contacto
                    </button>
                </h2>
                <div id="lcLocContact" class="accordion-collapse collapse" data-bs-parent="#landingEditorAccordion">
                    <div class="accordion-body">
                        <h6 class="fw-bold text-primary mb-2">Nuestras Instalaciones (3 fotos)</h6>
                        <div class="row g-2 mb-3">
                            <div class="col-md-3">
                                <input type="text" class="form-control form-control-sm" name="landing_content[location][label]" value="{{ $lc['location']['label'] ?? '' }}" placeholder="Etiqueta">
                            </div>
                            <div class="col-md-4">
                                <input type="text" class="form-control form-control-sm" name="landing_content[location][title]" value="{{ $lc['location']['title'] ?? '' }}" placeholder="Título">
                            </div>
                            <div class="col-md-5">
                                <input type="text" class="form-control form-control-sm" name="landing_content[location][subtitle]" value="{{ $lc['location']['subtitle'] ?? '' }}" placeholder="Subtítulo">
                            </div>
                            @foreach(($lc['location']['items'] ?? []) as $i => $loc)
                                <div class="col-md-4">
                                    <div class="border rounded-3 p-2 bg-light">
                                        <input type="text" class="form-control form-control-sm mb-1" name="landing_content[location][items][{{ $i }}][tag]" value="{{ $loc['tag'] ?? '' }}" placeholder="Etiqueta">
                                        <input type="text" class="form-control form-control-sm mb-1 fw-semibold" name="landing_content[location][items][{{ $i }}][title]" value="{{ $loc['title'] ?? '' }}" placeholder="Título">
                                        <input type="text" class="form-control form-control-sm mb-1" name="landing_content[location][items][{{ $i }}][description]" value="{{ $loc['description'] ?? '' }}" placeholder="Descripción">
                                        <input type="file" class="form-control form-control-sm mb-1" name="landing_uploads[location][{{ $i }}]" accept="image/jpeg,image/png,image/webp">
                                        <input type="text" class="form-control form-control-sm" name="landing_content[location][items][{{ $i }}][image]" value="{{ $loc['image'] ?? '' }}" placeholder="URL">
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <hr class="my-3">
                        <h6 class="fw-bold text-primary mb-2">Antes / Después y Cotizador Rápido</h6>
                        <div class="row g-2 mb-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Título Antes/Después</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[interactive][before_after_title]" value="{{ $lc['interactive']['before_after_title'] ?? '' }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Foto "Antes"</label>
                                <input type="file" class="form-control form-control-sm mb-1" name="landing_uploads[before]" accept="image/jpeg,image/png,image/webp">
                                <input type="text" class="form-control form-control-sm" name="landing_content[interactive][before_image]" value="{{ $lc['interactive']['before_image'] ?? '' }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Foto "Después"</label>
                                <input type="file" class="form-control form-control-sm mb-1" name="landing_uploads[after]" accept="image/jpeg,image/png,image/webp">
                                <input type="text" class="form-control form-control-sm" name="landing_content[interactive][after_image]" value="{{ $lc['interactive']['after_image'] ?? '' }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Título Cotizador</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[interactive][quote_title]" value="{{ $lc['interactive']['quote_title'] ?? '' }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Subtítulo Cotizador</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[interactive][quote_subtitle]" value="{{ $lc['interactive']['quote_subtitle'] ?? '' }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Placeholder Ubicación</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[interactive][quote_location_placeholder]" value="{{ $lc['interactive']['quote_location_placeholder'] ?? '' }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Opciones del menú de cotización (una por línea)</label>
                                <textarea class="form-control form-control-sm" rows="3" name="landing_content[interactive][quote_options_text]">{{ implode("\n", $lc['interactive']['quote_options'] ?? []) }}</textarea>
                            </div>
                        </div>

                        <hr class="my-3">
                        <h6 class="fw-bold text-primary mb-2">Sección Contacto</h6>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Título Contacto</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[contact][title]" value="{{ $lc['contact']['title'] ?? '' }}">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-bold">Subtítulo Contacto</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[contact][subtitle]" value="{{ $lc['contact']['subtitle'] ?? '' }}">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-bold">Título del Formulario</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[contact][form_title]" value="{{ $lc['contact']['form_title'] ?? '' }}">
                            </div>
                            <div class="col-md-7">
                                <label class="form-label small fw-bold">Subtítulo del Formulario</label>
                                <input type="text" class="form-control form-control-sm" name="landing_content[contact][form_subtitle]" value="{{ $lc['contact']['form_subtitle'] ?? '' }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </fieldset>
</div>

<script>
    function applyLandingPreset(btn) {
        var preset = btn.dataset.themePreset;
        var bg = btn.dataset.bg;
        var accent = btn.dataset.accent;
        var secondary = btn.dataset.secondary;
        document.getElementById('landing_theme_preset').value = preset;
        document.getElementById('landing_bg_color').value = bg;
        document.getElementById('landing_accent_color').value = accent;
        document.getElementById('landing_accent_secondary').value = secondary;
        document.querySelectorAll('[data-theme-preset]').forEach(function (el) {
            var active = el === btn;
            el.classList.toggle('btn-dark', active);
            el.classList.toggle('fw-bold', active);
            el.classList.toggle('btn-light', !active);
            el.classList.toggle('text-dark', !active);
        });
        syncLandingColorPreview(false);
    }

    function syncLandingColorPreview(markCustom) {
        var bg = document.getElementById('landing_bg_color').value;
        var accent = document.getElementById('landing_accent_color').value;
        var secondary = document.getElementById('landing_accent_secondary').value;
        document.getElementById('landing_bg_color_hex').value = bg;
        document.getElementById('landing_accent_color_hex').value = accent;
        document.getElementById('landing_accent_secondary_hex').value = secondary;
        if (markCustom) {
            document.getElementById('landing_theme_preset').value = 'custom';
            document.querySelectorAll('[data-theme-preset]').forEach(function (el) {
                el.classList.remove('btn-dark', 'fw-bold');
                el.classList.add('btn-light', 'text-dark');
            });
        }
        var box = document.getElementById('landing-color-preview');
        var pill = document.getElementById('landing-preview-pill');
        if (box) {
            box.style.background = 'radial-gradient(circle at 20% 20%, ' + secondary + ', transparent 60%), radial-gradient(circle at 85% 75%, ' + accent + '55, transparent 60%), ' + bg;
            box.style.borderColor = accent + '66';
        }
        if (pill) pill.style.background = accent;
    }
</script>
