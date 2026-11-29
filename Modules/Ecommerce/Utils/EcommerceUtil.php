<?php

namespace Modules\Ecommerce\Utils;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Transaction;
use App\Models\User;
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
            'store_tagline' => null,
            'store_notice' => null,
            'facebook_url' => null,
            'contact_phone' => null,
            'contact_email' => null,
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

        return [
            'enabled' => ! empty($settings['enabled']),
            'show_out_of_stock_products' => ! empty($settings['show_out_of_stock_products']),
            'enabled_location_ids' => $enabledLocationIds,
            'default_location_id' => $defaultLocationId,
            'hero_title' => $this->emptyToNull($settings['hero_title'] ?? null),
            'hero_subtitle' => $this->emptyToNull($settings['hero_subtitle'] ?? null),
            'store_tagline' => $this->emptyToNull($settings['store_tagline'] ?? null),
            'store_notice' => $this->emptyToNull($settings['store_notice'] ?? null),
            'facebook_url' => $this->emptyToNull($settings['facebook_url'] ?? null),
            'contact_phone' => $this->emptyToNull($settings['contact_phone'] ?? null),
            'contact_email' => $this->emptyToNull($settings['contact_email'] ?? null),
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

    public function userCanAccess(?User $user, array $abilities = []): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->can('superadmin')) {
            return true;
        }

        $requestedAbilities = empty($abilities) ? [
            'ecommerce.manage_store',
            'ecommerce.view_orders',
            'ecommerce.update_orders',
        ] : array_values(array_unique($abilities));

        $legacyAbilityMap = [
            'ecommerce.manage_store' => ['business_settings.access'],
            'ecommerce.view_orders' => ['sell.view', 'direct_sell.view', 'direct_sell.access', 'view_own_sell_only'],
            'ecommerce.update_orders' => ['sell.update', 'direct_sell.update'],
        ];

        $allowedAbilities = [];
        foreach ($requestedAbilities as $ability) {
            $allowedAbilities[] = $ability;
            $allowedAbilities = array_merge($allowedAbilities, $legacyAbilityMap[$ability] ?? []);
        }

        return $user->hasAnyPermission(array_values(array_unique($allowedAbilities)));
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
