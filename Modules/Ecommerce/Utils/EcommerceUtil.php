<?php

namespace Modules\Ecommerce\Utils;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Transaction;
use App\Models\User;
use Modules\Ecommerce\Services\EcommerceAccess;
use Illuminate\Support\Str;
use Modules\Ecommerce\Entities\EcommerceOrder;

class EcommerceUtil
{
    public function defaultSettings(): array
    {
        return [
            'enabled' => false,
            'show_out_of_stock_products' => false,
            'enabled_location_ids' => [],
            'default_location_id' => null,
            'hero_title' => null,
            'hero_subtitle' => null,
            'hero_style' => 'orbital',
            'landing_theme_preset' => 'cyan',
            'landing_bg_color' => '#040711',
            'landing_accent_color' => '#22d3ee',
            'landing_accent_secondary' => '#2563eb',
            'landing_sections' => [
                'services' => true,
                'portfolio' => true,
                'showroom' => true,
                'about' => true,
                'location' => true,
                'interactive' => true,
                'contact' => true,
            ],
            'landing_content' => [],
            'store_tagline' => null,
            'store_notice' => null,
            'facebook_url' => null,
            'contact_phone' => null,
            'contact_email' => null,
            'store_hours' => null,
            'whatsapp_number' => null,
            'order_prefix' => 'ECO',
            'default_order_status' => 'pending',
            'ai_support_enabled' => false,
            'ai_support_provider' => 'openai',
            'ai_support_model' => null,
            'ai_support_prompt' => null,
            'ai_support_knowledge_scope' => null,
            'ai_support_handoff_channel' => null,
            'ai_vision_enabled' => false,
            'ai_vision_provider' => 'openai',
            'ai_vision_model' => null,
            'ai_vision_endpoint' => null,
            'ai_vision_use_cases' => null,
            'ai_training_stack' => 'python_fastapi_openai',
            'ai_dataset_notes' => null,
            'free_shipping_threshold' => 5000,
            'enable_free_shipping_bar' => true,
            'enable_whatsapp_buy_button' => true,
            'enable_catalog_sorting' => true,
            'enable_hero_slider' => true,
            'enable_order_whatsapp_notify' => true,
            'hero_banners' => [],
            'payment_yape_number' => null,
            'payment_yape_holder' => null,
            'payment_plin_number' => null,
            'payment_bank_details' => null,
            'payment_instructions' => null,
        ];
    }

    /**
     * Métodos de pago sin comisión (Yape/Plin/transferencia) + coordinación.
     * La disponibilidad de cada uno depende de lo configurado por el negocio.
     */
    public function heroStyleOptions(): array
    {
        return [
            'orbital' => [
                'label' => 'Horizonte Vivo',
                'badge' => 'Recomendado',
                'description' => 'Arco planetario luminoso, constelación interactiva, titular monumental y lente panorámica curva de tus especialidades.',
            ],
            'eclipse' => [
                'label' => 'Eclipse Cinemático',
                'badge' => 'Alto impacto',
                'description' => 'Gran arco curvo luminoso con halo dinámico y selector en cápsulas de los pilares tecnológicos de tu empresa.',
            ],
            'aurora' => [
                'label' => 'Aurora Fluida',
                'badge' => 'Vanguardia',
                'description' => 'Composición escultórica de doble óvalo con auroras animadas, ondas topográficas y parallax suave al cursor.',
            ],
        ];
    }

    public function landingThemePresets(): array
    {
        return [
            'cyan' => [
                'label' => 'Cyber Cyan',
                'bg' => '#040711',
                'accent' => '#22d3ee',
                'secondary' => '#2563eb',
            ],
            'gold' => [
                'label' => 'Oro Ejecutivo',
                'bg' => '#0a0805',
                'accent' => '#f59e0b',
                'secondary' => '#b45309',
            ],
            'emerald' => [
                'label' => 'Esmeralda Tech',
                'bg' => '#040e0b',
                'accent' => '#10b981',
                'secondary' => '#0284c7',
            ],
            'crimson' => [
                'label' => 'Carmesí Pro',
                'bg' => '#0c0508',
                'accent' => '#fb7185',
                'secondary' => '#dc2626',
            ],
            'violet' => [
                'label' => 'Violeta Studio',
                'bg' => '#080512',
                'accent' => '#a855f7',
                'secondary' => '#3b82f6',
            ],
        ];
    }

    public function defaultLandingContent(): array
    {
        return [
            'hero' => [
                'eyebrow' => '',
                'cta_primary_label' => 'Ver Nuestros Trabajos',
                'cta_primary_url' => '#portafolio',
                'cta_secondary_label' => 'Conocer Servicios',
                'cta_secondary_url' => '#servicios',
                'scenes' => [
                    [
                        'label' => 'Laboratorio Técnico',
                        'tagline' => 'Diagnóstico de precisión, mantenimiento preventivo y repotenciación.',
                        'image' => 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?auto=format&fit=crop&w=1600&q=85',
                    ],
                    [
                        'label' => 'Seguridad CCTV',
                        'tagline' => 'Cámaras Hikvision de alta definición con monitoreo remoto 24/7.',
                        'image' => 'https://images.unsplash.com/photo-1557597774-9d273605dfa9?auto=format&fit=crop&w=1600&q=85',
                    ],
                    [
                        'label' => 'Redes & Conectividad',
                        'tagline' => 'Cableado estructurado, Wi-Fi empresarial e infraestructura estable.',
                        'image' => 'https://images.unsplash.com/photo-1558494949-ef010cbdcc31?auto=format&fit=crop&w=1600&q=85',
                    ],
                    [
                        'label' => 'Sistemas & Empresas',
                        'tagline' => 'Estaciones de trabajo, respaldo UPS y facturación electrónica SUNAT.',
                        'image' => 'https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=1600&q=85',
                    ],
                ],
            ],
            'services' => [
                'label' => '01 / Servicios',
                'title' => 'Soluciones para cada necesidad',
                'subtitle' => 'Un solo equipo para atender tus equipos, infraestructura y proyectos tecnológicos.',
                'items' => [
                    ['title' => 'Servicio técnico', 'description' => 'Diagnóstico, mantenimiento, reparación y repotenciación de laptops, PC, impresoras y otros equipos.'],
                    ['title' => 'Seguridad CCTV', 'description' => 'Diseño e instalación de cámaras Hikvision, monitoreo remoto y protección para hogares y negocios.'],
                    ['title' => 'Redes y conectividad', 'description' => 'Cableado estructurado, Wi-Fi empresarial, routers, switches e infraestructura para oficinas.'],
                    ['title' => 'Equipamiento empresarial', 'description' => 'Estaciones de trabajo, PCs, monitores, impresoras, periféricos y soluciones para puntos de venta.'],
                    ['title' => 'Energía y respaldo', 'description' => 'UPS, estabilizadores y protección eléctrica para mantener tus equipos seguros y operativos.'],
                    ['title' => 'Software y sistemas', 'description' => 'Facturación SUNAT, POS, ERP, control de inventario y desarrollo de soluciones digitales.'],
                ],
            ],
            'portfolio' => [
                'label' => '02 / Galería & Evidencia Técnica',
                'title' => 'Nuestros Trabajos en Acción',
                'subtitle' => 'Implementaciones reales: mantenimiento en laboratorio, cableado estructurado, estaciones de cómputo, respaldo energético UPS y exhibición tecnológica.',
                'items' => [
                    ['tag' => 'Soporte & Laboratorio', 'title' => 'Mantenimiento Preventivo y Repotenciación', 'description' => 'Limpieza interna, pasta térmica, SSD NVMe y ampliación de memoria RAM.', 'image' => 'https://images.unsplash.com/photo-1591799264318-7e6ef8ddb7ea?auto=format&fit=crop&w=1200&q=80'],
                    ['tag' => 'Redes & Conectividad', 'title' => 'Infraestructura de Red para Oficinas', 'description' => 'Routers empresariales, switches y cobertura Wi-Fi estable.', 'image' => 'https://images.unsplash.com/photo-1544197150-b99a580bb7a8?auto=format&fit=crop&w=800&q=80'],
                    ['tag' => 'Equipamiento', 'title' => 'Estaciones de Trabajo y Punto de Venta', 'description' => 'PCs, monitores, impresoras térmicas y periféricos.', 'image' => 'https://images.unsplash.com/photo-1593640408182-31c70c8268f5?auto=format&fit=crop&w=800&q=80'],
                    ['tag' => 'Energía & Respaldo', 'title' => 'Protección Eléctrica y Sistemas UPS', 'description' => 'Resguardo crítico frente a fluctuaciones eléctricas.', 'image' => 'https://images.unsplash.com/photo-1621905252507-b35492cc74b4?auto=format&fit=crop&w=800&q=80'],
                    ['tag' => 'Showroom Oficial', 'title' => 'Audio, Movilidad y Accesorios', 'description' => 'Equipos con asesoría personalizada y garantía inmediata.', 'image' => 'https://images.unsplash.com/photo-1550009158-9ebf69173e03?auto=format&fit=crop&w=800&q=80'],
                ],
            ],
            'showroom' => [
                'label' => '03 / Experiencia Completa',
                'title' => 'Visita nuestro showroom o compra online 24/7',
                'description' => 'En nuestro local podrás recibir diagnóstico técnico inmediato, ver equipos en funcionamiento y recoger tus compras realizadas en la web sin costo adicional.',
                'cta_label' => 'Ir a la Tienda Oficial',
                'bullets' => [
                    'Retiro gratuito en tienda para pedidos web.',
                    'Pagos con Yape, Plin, Transferencia, Tarjetas y Contraentrega.',
                    'Atención de Lunes a Sábado de 8:00 AM a 7:00 PM.',
                ],
                'images' => [
                    'https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=700&q=80',
                    'https://images.unsplash.com/photo-1531297484001-80022131f5a1?auto=format&fit=crop&w=700&q=80',
                ],
            ],
            'about' => [
                'label' => '04 / Nosotros',
                'title' => 'Tu aliado tecnológico integral',
                'description' => 'Integramos venta, soporte técnico y soluciones digitales para ayudar a hogares, comercios e instituciones a trabajar con tecnología confiable.',
                'image' => 'https://images.unsplash.com/photo-1597872200969-2b65d56bd16b?auto=format&fit=crop&w=1200&q=85',
                'bullets' => [
                    'Asesoría personalizada antes y después de cada compra.',
                    'Diagnóstico técnico y atención cercana en tu ciudad.',
                    'Productos, servicios y soluciones adaptados a tu proyecto.',
                ],
            ],
            'location' => [
                'label' => '05 / Nuestras Instalaciones',
                'title' => 'Conoce Nuestra Tienda',
                'subtitle' => 'Un espacio diseñado para explorar equipos en vivo, recibir asesoría especializada y retirar tus pedidos con confianza.',
                'items' => [
                    ['tag' => 'Fachada Oficial', 'title' => 'Sede Principal', 'description' => 'Atención directa, exhibición y soporte en un solo lugar.', 'image' => 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?auto=format&fit=crop&w=900&q=80'],
                    ['tag' => 'Showroom & Stock', 'title' => 'Vitrinas de Cómputo y Accesorios', 'description' => 'Stock inmediato con garantía oficial y retiro en tienda.', 'image' => 'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?auto=format&fit=crop&w=700&q=80'],
                    ['tag' => 'Laboratorio & Seguridad', 'title' => 'Servicio Técnico y Cámaras CCTV', 'description' => 'Diagnóstico de laptops, PC, impresoras y proyectos CCTV.', 'image' => 'https://images.unsplash.com/photo-1581092160562-40aa08e78837?auto=format&fit=crop&w=700&q=80'],
                ],
            ],
            'interactive' => [
                'before_after_label' => '06 / Transformación Real',
                'before_after_title' => 'Antes y Después en Laboratorio',
                'before_after_subtitle' => 'Desliza el control para comparar el estado antes del mantenimiento con el equipo optimizado.',
                'before_image' => 'https://images.unsplash.com/photo-1591799264318-7e6ef8ddb7ea?auto=format&fit=crop&w=1000&q=80',
                'after_image' => 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?auto=format&fit=crop&w=1000&q=80',
                'quote_label' => 'Cotizador Instantáneo',
                'quote_title' => 'Arma tu Consulta',
                'quote_subtitle' => 'Selecciona lo que buscas y te conectamos directo por WhatsApp.',
                'quote_location_placeholder' => 'Ej. Centro, oficina o distrito',
                'quote_options' => [
                    'Cámaras de Seguridad Hikvision (CCTV)',
                    'Mantenimiento / Reparación de Laptop o PC',
                    'Sistema de Facturación SUNAT - POS',
                    'Ensamblaje de PC / Workstation',
                    'Instalación de Redes / Estabilizador UPS',
                ],
            ],
            'contact' => [
                'label' => 'Contacto',
                'title' => 'Cuéntanos qué necesitas',
                'subtitle' => 'Te orientamos para elegir la solución adecuada para tu hogar, negocio o empresa.',
                'form_title' => 'Solicita una cotización',
                'form_subtitle' => 'Completa tus datos y te contactaremos por WhatsApp.',
            ],
        ];
    }

    public function resolveLandingContent(array $settings): array
    {
        $defaults = $this->defaultLandingContent();
        $saved = is_array($settings['landing_content'] ?? null) ? $settings['landing_content'] : [];
        $resolved = $defaults;

        foreach (['hero', 'services', 'portfolio', 'showroom', 'about', 'location', 'interactive', 'contact'] as $section) {
            if (! is_array($saved[$section] ?? null)) {
                continue;
            }
            foreach ($defaults[$section] as $key => $defaultVal) {
                if (! array_key_exists($key, $saved[$section])) {
                    continue;
                }
                $val = $saved[$section][$key];
                if (is_string($defaultVal)) {
                    $clean = trim(strip_tags((string) $val));
                    if ($key === 'eyebrow' || $clean !== '') {
                        $resolved[$section][$key] = $clean;
                    }
                } elseif (is_array($defaultVal) && is_array($val)) {
                    $resolved[$section][$key] = $this->mergeLandingArrayField($key, $defaultVal, $val);
                }
            }
        }

        return $resolved;
    }

    private function mergeLandingArrayField(string $key, array $defaults, array $incoming): array
    {
        if (in_array($key, ['bullets', 'quote_options'], true)) {
            $clean = array_values(array_filter(array_map(
                fn ($line) => trim(strip_tags((string) $line)),
                $incoming
            ), fn ($line) => $line !== ''));

            return ! empty($clean) ? array_slice($clean, 0, 8) : $defaults;
        }

        if ($key === 'images') {
            $out = $defaults;
            foreach ($defaults as $idx => $defImg) {
                $cand = $this->sanitiseLandingImage($incoming[$idx] ?? null);
                if ($cand) {
                    $out[$idx] = $cand;
                }
            }

            return $out;
        }

        // Structured list of associative items (scenes, items)
        $out = [];
        foreach ($defaults as $idx => $defItem) {
            $src = is_array($incoming[$idx] ?? null) ? $incoming[$idx] : [];
            $merged = $defItem;
            foreach ($defItem as $field => $defFieldVal) {
                if (! array_key_exists($field, $src)) {
                    continue;
                }
                if ($field === 'image') {
                    $img = $this->sanitiseLandingImage($src[$field] ?? null);
                    if ($img) {
                        $merged['image'] = $img;
                    }
                } else {
                    $txt = trim(strip_tags((string) $src[$field]));
                    if ($txt !== '') {
                        $merged[$field] = Str::limit($txt, 260, '');
                    }
                }
            }
            $out[] = $merged;
        }

        return $out;
    }

    public function sanitiseHexColor($value, string $fallback): string
    {
        $raw = strtolower(trim((string) $value));
        if (preg_match('/^#[0-9a-f]{6}$/', $raw)) {
            return $raw;
        }

        return $fallback;
    }

    public function sanitiseLandingImage($value): ?string
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }
        if (preg_match('#^uploads/ecommerce_landing/\d+/[A-Za-z0-9\-]+\.(jpg|jpeg|png|webp)$#', $raw)) {
            return $raw;
        }
        if (preg_match('#^https://[^\s"\'<>]+$#i', $raw)) {
            return Str::limit($raw, 500, '');
        }

        return null;
    }

    public function resolveLandingImageUrl(?string $value): string
    {
        $clean = $this->sanitiseLandingImage($value);
        if (! $clean) {
            return 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?auto=format&fit=crop&w=1400&q=85';
        }
        if (str_starts_with($clean, 'https://')) {
            return $clean;
        }

        return asset($clean);
    }

    public function hexToRgbString(string $hex): string
    {
        $hex = ltrim($this->sanitiseHexColor($hex, '#22d3ee'), '#');

        return hexdec(substr($hex, 0, 2)).', '.hexdec(substr($hex, 2, 2)).', '.hexdec(substr($hex, 4, 2));
    }

    public function readableInkForHex(string $hex): string
    {
        $hex = ltrim($this->sanitiseHexColor($hex, '#22d3ee'), '#');
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;

        return $luminance > 0.58 ? '#04141f' : '#ffffff';
    }

    public function paymentMethodOptions(): array
    {
        return [
            'yape' => __('ecommerce::lang.payment_method_yape'),
            'plin' => __('ecommerce::lang.payment_method_plin'),
            'transfer' => __('ecommerce::lang.payment_method_transfer'),
            'coordinate' => __('ecommerce::lang.payment_method_coordinate'),
        ];
    }

    public function availablePaymentMethods(array $settings): array
    {
        $methods = [];

        if (! empty($settings['payment_yape_number'])) {
            $methods['yape'] = [
                'label' => __('ecommerce::lang.payment_method_yape'),
                'icon' => 'smartphone',
                'number' => $settings['payment_yape_number'],
                'holder' => $settings['payment_yape_holder'] ?? null,
            ];
        }

        if (! empty($settings['payment_plin_number'])) {
            $methods['plin'] = [
                'label' => __('ecommerce::lang.payment_method_plin'),
                'icon' => 'smartphone-nfc',
                'number' => $settings['payment_plin_number'],
                'holder' => $settings['payment_plin_holder'] ?? ($settings['payment_yape_holder'] ?? null),
            ];
        }

        if (! empty($settings['payment_bank_details'])) {
            $methods['transfer'] = [
                'label' => __('ecommerce::lang.payment_method_transfer'),
                'icon' => 'landmark',
                'details' => $settings['payment_bank_details'],
            ];
        }

        // Siempre disponible: coordinar el pago con el vendedor (flujo actual)
        $methods['coordinate'] = [
            'label' => __('ecommerce::lang.payment_method_coordinate'),
            'icon' => 'handshake',
        ];

        return $methods;
    }

    public function orderStatusOptions(): array
    {
        return [
            'pending' => __('ecommerce::lang.pending'),
            'pending_payment' => __('ecommerce::lang.pending_payment'),
            'payment_review' => __('ecommerce::lang.payment_review'),
            'payment_rejected' => __('ecommerce::lang.payment_rejected'),
            'confirmed' => __('ecommerce::lang.confirmed'),
            'preparing' => __('ecommerce::lang.preparing'),
            'ready' => __('ecommerce::lang.ready'),
            'completed' => __('ecommerce::lang.completed'),
            'cancelled' => __('ecommerce::lang.cancelled'),
            'expired' => __('ecommerce::lang.expired'),
        ];
    }

    public function paymentStatusOptions(): array
    {
        return [
            'pending' => __('ecommerce::lang.payment_pending'),
            'paid' => __('ecommerce::lang.paid'),
            'partial' => __('ecommerce::lang.partial'),
            'failed' => __('ecommerce::lang.failed'),
            'refunded' => __('ecommerce::lang.refunded'),
        ];
    }

    public function aiProviderOptions(): array
    {
        return [
            'openai' => __('ecommerce::lang.ai_provider_openai'),
            'custom' => __('ecommerce::lang.ai_provider_custom'),
        ];
    }

    public function aiTrainingStackOptions(): array
    {
        return [
            'openai_only' => __('ecommerce::lang.ai_training_stack_openai_only'),
            'python_fastapi_openai' => __('ecommerce::lang.ai_training_stack_python_fastapi_openai'),
            'python_pytorch_yolo' => __('ecommerce::lang.ai_training_stack_python_pytorch_yolo'),
        ];
    }

    public function getRawSettings(int $businessId): array
    {
        $settings = Business::where('id', $businessId)->value('ecom_settings');

        return ! empty($settings) ? (json_decode($settings, true) ?: []) : [];
    }

    public function getSettings(int $businessId): array
    {
        $rawSettings = $this->getRawSettings($businessId);
        $mergedSettings = array_merge($this->defaultSettings(), $rawSettings);

        return array_replace($mergedSettings, $this->normaliseSettings($mergedSettings));
    }

    public function persistSettings(int $businessId, array $settings): void
    {
        $rawSettings = $this->getRawSettings($businessId);
        $mergedSettings = array_replace($rawSettings, $this->normaliseSettings(array_merge($rawSettings, $settings)));

        Business::where('id', $businessId)->update([
            'ecom_settings' => json_encode($mergedSettings),
        ]);
    }

    public function normaliseSettings(array $settings): array
    {
        $defaultSettings = $this->defaultSettings();
        $statusOptions = array_keys($this->orderStatusOptions());

        $enabledLocationIds = collect($settings['enabled_location_ids'] ?? [])
            ->map(function ($locationId) {
                return (int) $locationId;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        $defaultLocationId = ! empty($settings['default_location_id']) ? (int) $settings['default_location_id'] : null;
        if (! empty($enabledLocationIds) && ! empty($defaultLocationId) && ! in_array($defaultLocationId, $enabledLocationIds, true)) {
            $defaultLocationId = null;
        }

        $orderPrefix = strtoupper(trim((string) ($settings['order_prefix'] ?? $defaultSettings['order_prefix'])));
        $orderPrefix = preg_replace('/[^A-Z0-9\-]/', '', $orderPrefix) ?: $defaultSettings['order_prefix'];

        $defaultOrderStatus = (string) ($settings['default_order_status'] ?? $defaultSettings['default_order_status']);
        if (! in_array($defaultOrderStatus, $statusOptions, true)) {
            $defaultOrderStatus = $defaultSettings['default_order_status'];
        }

        $providerOptions = array_keys($this->aiProviderOptions());
        $trainingStackOptions = array_keys($this->aiTrainingStackOptions());

        $aiSupportProvider = (string) ($settings['ai_support_provider'] ?? $defaultSettings['ai_support_provider']);
        if (! in_array($aiSupportProvider, $providerOptions, true)) {
            $aiSupportProvider = $defaultSettings['ai_support_provider'];
        }

        $aiVisionProvider = (string) ($settings['ai_vision_provider'] ?? $defaultSettings['ai_vision_provider']);
        if (! in_array($aiVisionProvider, $providerOptions, true)) {
            $aiVisionProvider = $defaultSettings['ai_vision_provider'];
        }

        $aiTrainingStack = (string) ($settings['ai_training_stack'] ?? $defaultSettings['ai_training_stack']);
        if (! in_array($aiTrainingStack, $trainingStackOptions, true)) {
            $aiTrainingStack = $defaultSettings['ai_training_stack'];
        }

        $heroStyleOptions = array_keys($this->heroStyleOptions());
        $heroStyle = (string) ($settings['hero_style'] ?? $defaultSettings['hero_style']);
        if (! in_array($heroStyle, $heroStyleOptions, true)) {
            $heroStyle = $defaultSettings['hero_style'];
        }

        $themePresets = $this->landingThemePresets();
        $presetKey = (string) ($settings['landing_theme_preset'] ?? $defaultSettings['landing_theme_preset']);
        if ($presetKey !== 'custom' && ! array_key_exists($presetKey, $themePresets)) {
            $presetKey = $defaultSettings['landing_theme_preset'];
        }
        $landingBg = $this->sanitiseHexColor($settings['landing_bg_color'] ?? null, $defaultSettings['landing_bg_color']);
        $landingAccent = $this->sanitiseHexColor($settings['landing_accent_color'] ?? null, $defaultSettings['landing_accent_color']);
        $landingSecondary = $this->sanitiseHexColor($settings['landing_accent_secondary'] ?? null, $defaultSettings['landing_accent_secondary']);

        $rawSections = is_array($settings['landing_sections'] ?? null) ? $settings['landing_sections'] : [];
        $landingSections = [];
        foreach ($defaultSettings['landing_sections'] as $secKey => $secDef) {
            $landingSections[$secKey] = array_key_exists($secKey, $rawSections) ? ! empty($rawSections[$secKey]) : $secDef;
        }

        $landingContent = is_array($settings['landing_content'] ?? null) ? $settings['landing_content'] : [];

        return [
            'enabled' => ! empty($settings['enabled']),
            'show_out_of_stock_products' => ! empty($settings['show_out_of_stock_products']),
            'enabled_location_ids' => $enabledLocationIds,
            'default_location_id' => $defaultLocationId,
            'hero_title' => $this->emptyToNull($settings['hero_title'] ?? null),
            'hero_subtitle' => $this->emptyToNull($settings['hero_subtitle'] ?? null),
            'hero_style' => $heroStyle,
            'landing_theme_preset' => $presetKey,
            'landing_bg_color' => $landingBg,
            'landing_accent_color' => $landingAccent,
            'landing_accent_secondary' => $landingSecondary,
            'landing_sections' => $landingSections,
            'landing_content' => $landingContent,
            'store_tagline' => $this->emptyToNull($settings['store_tagline'] ?? null),
            'store_notice' => $this->emptyToNull($settings['store_notice'] ?? null),
            'facebook_url' => $this->emptyToNull($settings['facebook_url'] ?? null),
            'contact_phone' => $this->emptyToNull($settings['contact_phone'] ?? null),
            'contact_email' => $this->emptyToNull($settings['contact_email'] ?? null),
            'store_hours' => $this->emptyToNull($settings['store_hours'] ?? null),
            'whatsapp_number' => $this->emptyToNull($settings['whatsapp_number'] ?? null),
            'order_prefix' => Str::limit($orderPrefix, 12, ''),
            'default_order_status' => $defaultOrderStatus,
            'ai_support_enabled' => ! empty($settings['ai_support_enabled']),
            'ai_support_provider' => $aiSupportProvider,
            'ai_support_model' => $this->emptyToNull($settings['ai_support_model'] ?? null),
            'ai_support_prompt' => $this->emptyToNull($settings['ai_support_prompt'] ?? null),
            'ai_support_knowledge_scope' => $this->emptyToNull($settings['ai_support_knowledge_scope'] ?? null),
            'ai_support_handoff_channel' => $this->emptyToNull($settings['ai_support_handoff_channel'] ?? null),
            'ai_vision_enabled' => ! empty($settings['ai_vision_enabled']),
            'ai_vision_provider' => $aiVisionProvider,
            'ai_vision_model' => $this->emptyToNull($settings['ai_vision_model'] ?? null),
            'ai_vision_endpoint' => $this->emptyToNull($settings['ai_vision_endpoint'] ?? null),
            'ai_vision_use_cases' => $this->emptyToNull($settings['ai_vision_use_cases'] ?? null),
            'ai_training_stack' => $aiTrainingStack,
            'ai_dataset_notes' => $this->emptyToNull($settings['ai_dataset_notes'] ?? null),
            'free_shipping_threshold' => max(0, (float) ($settings['free_shipping_threshold'] ?? $defaultSettings['free_shipping_threshold'])),
            'enable_free_shipping_bar' => array_key_exists('enable_free_shipping_bar', $settings) ? ! empty($settings['enable_free_shipping_bar']) : true,
            'enable_whatsapp_buy_button' => array_key_exists('enable_whatsapp_buy_button', $settings) ? ! empty($settings['enable_whatsapp_buy_button']) : true,
            'enable_catalog_sorting' => array_key_exists('enable_catalog_sorting', $settings) ? ! empty($settings['enable_catalog_sorting']) : true,
            'enable_hero_slider' => array_key_exists('enable_hero_slider', $settings) ? ! empty($settings['enable_hero_slider']) : true,
            'enable_order_whatsapp_notify' => array_key_exists('enable_order_whatsapp_notify', $settings) ? ! empty($settings['enable_order_whatsapp_notify']) : true,
            'hero_banners' => $this->normaliseHeroBanners($settings['hero_banners'] ?? []),
            'payment_yape_number' => $this->emptyToNull($settings['payment_yape_number'] ?? null),
            'payment_yape_holder' => $this->emptyToNull($settings['payment_yape_holder'] ?? null),
            'payment_plin_number' => $this->emptyToNull($settings['payment_plin_number'] ?? null),
            'payment_bank_details' => $this->emptyToNull($settings['payment_bank_details'] ?? null),
            'payment_instructions' => $this->emptyToNull($settings['payment_instructions'] ?? null),
        ];
    }

    /** Máximo de banners del carrusel de portada. */
    public const MAX_HERO_BANNERS = 5;

    /**
     * Banners del carrusel de portada: [{image, link, alt}], máximo 5.
     * Solo se aceptan imágenes subidas por el módulo (uploads/ecommerce_banners/...).
     */
    public function normaliseHeroBanners($banners): array
    {
        if (! is_array($banners)) {
            return [];
        }

        return collect(array_values($banners))
            ->filter(fn ($banner) => is_array($banner)
                && is_string($banner['image'] ?? null)
                && preg_match('#^uploads/ecommerce_banners/\d+/[A-Za-z0-9\-]+\.(jpg|jpeg|png|webp)$#', $banner['image']))
            ->map(fn ($banner) => [
                'image' => $banner['image'],
                'link' => $this->sanitiseBannerLink($banner['link'] ?? null),
                'alt' => $this->emptyToNull(Str::limit(strip_tags((string) ($banner['alt'] ?? '')), 120, '')),
            ])
            ->take(self::MAX_HERO_BANNERS)
            ->values()
            ->all();
    }

    /** Enlace de un banner: ruta interna (/...) o URL http(s). Cualquier otro esquema se descarta. */
    public function sanitiseBannerLink($link): ?string
    {
        $link = trim((string) $link);
        if ($link === '') {
            return null;
        }

        if (str_starts_with($link, '/') && ! str_starts_with($link, '//')) {
            return Str::limit($link, 500, '');
        }

        return preg_match('#^https?://#i', $link) ? Str::limit($link, 500, '') : null;
    }

    public function isStoreEnabled(array $settings): bool
    {
        return ! empty($settings['enabled']);
    }

    public function isLocationEnabled(array $settings, int $locationId): bool
    {
        $enabledLocationIds = $settings['enabled_location_ids'] ?? [];

        return empty($enabledLocationIds) || in_array($locationId, $enabledLocationIds, true);
    }

    /**
     * Sucursales activas que participan en la tienda única de la empresa.
     * Si no se marcó ninguna en la configuración, participan todas.
     */
    public function storefrontLocations(int $businessId, array $settings)
    {
        return BusinessLocation::where('business_id', $businessId)
            ->active()
            ->orderBy('id')
            ->get()
            ->filter(fn ($location) => $this->isLocationEnabled($settings, (int) $location->id))
            ->values();
    }

    public function storefrontLocationIds(int $businessId, array $settings): array
    {
        return $this->storefrontLocations($businessId, $settings)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Sucursal principal de la tienda: la configurada como predeterminada o,
     * si no existe, la primera habilitada. Se usa como contexto (dirección,
     * cotizaciones) y como desempate al asignar stock.
     */
    public function primaryStorefrontLocation(int $businessId, array $settings): ?BusinessLocation
    {
        $locations = $this->storefrontLocations($businessId, $settings);
        $preferredId = ! empty($settings['default_location_id']) ? (int) $settings['default_location_id'] : null;

        return ($preferredId ? $locations->firstWhere('id', $preferredId) : null) ?: $locations->first();
    }

    public function isStorefrontAvailable(array $settings, int $locationId): bool
    {
        return $this->isStoreEnabled($settings)
            && $this->isLocationEnabled($settings, $locationId);
    }

    public function allowsOverselling(Business $business): bool
    {
        $posSettings = ! empty($business->pos_settings) ? (json_decode($business->pos_settings, true) ?: []) : [];

        return ! empty($posSettings['allow_overselling']);
    }

    /**
     * Comprueba permisos del módulo. Solo cuentan los permisos `ecommerce.*`
     * (más superadmin y el rol Admin del negocio). Sin habilidades concretas,
     * basta con cualquier permiso del módulo.
     */
    public function userCanAccess(?User $user, array $abilities = []): bool
    {
        return EcommerceAccess::canAny($user, empty($abilities) ? EcommerceAccess::all() : $abilities);
    }

    public function buildOrderNumber(array $settings): string
    {
        $prefix = $settings['order_prefix'] ?? $this->defaultSettings()['order_prefix'];

        return strtoupper($prefix).'-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4));
    }

    public function mapTransactionPaymentStatus(?string $paymentStatus): string
    {
        return match ($paymentStatus) {
            'paid' => 'paid',
            'partial',
            'partial-overdue' => 'partial',
            'failed' => 'failed',
            'refunded' => 'refunded',
            default => 'pending',
        };
    }

    public function mapOrderStatusToShippingStatus(?string $orderStatus): ?string
    {
        return match ($orderStatus) {
            'pending', 'confirmed' => 'ordered',
            'preparing' => 'packed',
            'ready' => 'shipped',
            'completed' => 'delivered',
            'cancelled' => 'cancelled',
            default => null,
        };
    }

    public function syncLinkedTransactionState(EcommerceOrder $order): EcommerceOrder
    {
        $transaction = $order->relationLoaded('transaction') ? $order->transaction : $order->transaction()->first();

        if (empty($transaction)) {
            return $order;
        }

        $paymentStatus = $this->mapTransactionPaymentStatus(Transaction::getPaymentStatus($transaction));

        if ($order->payment_status !== $paymentStatus) {
            $order->payment_status = $paymentStatus;
            $order->save();
        }

        return $order;
    }

    public function aiReadiness(array $settings): array
    {
        $supportChecks = [
            ! empty($settings['ai_support_enabled']),
            ! empty($settings['ai_support_model']),
            ! empty($settings['ai_support_prompt']),
            ! empty($settings['ai_support_knowledge_scope']),
            ! empty($settings['ai_support_handoff_channel']),
        ];

        $visionChecks = [
            ! empty($settings['ai_vision_enabled']),
            ! empty($settings['ai_vision_model']),
            ! empty($settings['ai_vision_use_cases']),
        ];

        $trainingChecks = [
            ! empty($settings['ai_training_stack']),
            ! empty($settings['ai_dataset_notes']),
        ];

        $supportCompleted = count(array_filter($supportChecks));
        $visionCompleted = count(array_filter($visionChecks));
        $trainingCompleted = count(array_filter($trainingChecks));

        $totalCompleted = $supportCompleted + $visionCompleted + $trainingCompleted;
        $totalChecks = count($supportChecks) + count($visionChecks) + count($trainingChecks);
        $score = $totalChecks > 0 ? (int) round(($totalCompleted / $totalChecks) * 100) : 0;

        return [
            'score' => $score,
            'support' => [
                'completed' => $supportCompleted,
                'total' => count($supportChecks),
            ],
            'vision' => [
                'completed' => $visionCompleted,
                'total' => count($visionChecks),
            ],
            'training' => [
                'completed' => $trainingCompleted,
                'total' => count($trainingChecks),
            ],
        ];
    }

    private function emptyToNull($value): ?string
    {
        $value = is_string($value) ? trim($value) : $value;

        return $value === '' || $value === null ? null : (string) $value;
    }
}
