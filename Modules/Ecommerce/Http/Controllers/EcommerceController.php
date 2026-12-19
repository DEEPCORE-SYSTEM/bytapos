<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Models\Business;
use App\Models\BusinessLocation;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Ecommerce\Entities\EcommerceOrder;
use Modules\Ecommerce\Services\EcommerceAccess;
use Modules\Ecommerce\Utils\EcommerceUtil;

class EcommerceController extends Controller
{
    protected $ecommerceUtil;

    public function __construct(EcommerceUtil $ecommerceUtil)
    {
        $this->ecommerceUtil = $ecommerceUtil;
    }

    public function index(Request $request)
    {
        $businessId = (int) session()->get('user.business_id');
        $user = auth()->user();
        abort_unless(EcommerceAccess::can($user, EcommerceAccess::VIEW_DASHBOARD), 403, 'Unauthorized action.');
        $canManageStore = EcommerceAccess::canAccessSettings($user);
        $canViewOrders = EcommerceAccess::can($user, EcommerceAccess::VIEW_ORDERS);

        $business = Business::findOrFail($businessId);
        $settings = $this->ecommerceUtil->getSettings($businessId);
        $statusOptions = $this->ecommerceUtil->orderStatusOptions();

        $locations = collect();
        if ($canManageStore) {
            $locations = BusinessLocation::where('business_id', $businessId)
                ->active()
                ->orderBy('name')
                ->get()
                ->map(function ($location) use ($businessId, $settings) {
                    // Tienda única de empresa: todas las sucursales comparten la misma URL.
                    $location->business_storefront_url = route('ecommerce.storefront', [$businessId]);
                    $location->storefront_url = $location->business_storefront_url;
                    $location->is_ecommerce_enabled = $this->ecommerceUtil->isStorefrontAvailable($settings, (int) $location->id);

                    return $location;
                });
        }

        $dateRange = $request->input('date_range', 'all');

        $orderCounts = array_fill_keys(array_keys($statusOptions), 0);
        $recentOrders = collect();
        $orderSummary = [
            'total_orders' => 0,
            'total_revenue' => 0.0,
            'pending_orders' => 0,
            'avg_ticket' => 0.0,
        ];
        $chartData = [
            'labels' => [],
            'revenues' => [],
            'orders' => [],
        ];

        if ($canViewOrders) {
            $orderQuery = EcommerceAccess::restrictOrdersToLocations(EcommerceOrder::forBusiness($businessId), $user)
                ->when($dateRange === 'today', function ($q) {
                    $q->whereDate('placed_at', today());
                })
                ->when($dateRange === 'this_week', function ($q) {
                    $q->whereBetween('placed_at', [now()->startOfWeek(), now()->endOfWeek()]);
                })
                ->when($dateRange === 'this_month', function ($q) {
                    $q->whereMonth('placed_at', now()->month)->whereYear('placed_at', now()->year);
                });

            foreach (
                (clone $orderQuery)
                    ->selectRaw('status, COUNT(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status')
                    ->all() as $status => $total
            ) {
                if (array_key_exists($status, $orderCounts)) {
                    $orderCounts[$status] = (int) $total;
                }
            }

            $totalOrdersCount = (clone $orderQuery)->count();
            $totalRev = (float) (clone $orderQuery)->sum('total');

            $orderSummary = [
                'total_orders' => $totalOrdersCount,
                'total_revenue' => $totalRev,
                'pending_orders' => (clone $orderQuery)->whereIn('status', ['pending', 'pending_payment', 'payment_review', 'payment_rejected'])->count(),
                'avg_ticket' => $totalOrdersCount > 0 ? round($totalRev / $totalOrdersCount, 2) : 0.0,
            ];

            $recentOrders = (clone $orderQuery)
                ->with(['location', 'transaction'])
                ->latest('placed_at')
                ->latest('id')
                ->take(6)
                ->get();

            // Prepare 7-day sales trend chart data
            for ($i = 6; $i >= 0; $i--) {
                $date = now()->subDays($i)->format('Y-m-d');
                $dayLabel = now()->subDays($i)->format('d M');
                $dayQuery = EcommerceAccess::restrictOrdersToLocations(EcommerceOrder::forBusiness($businessId), $user)->whereDate('placed_at', $date);

                $chartData['labels'][] = $dayLabel;
                $chartData['revenues'][] = (float) $dayQuery->sum('total');
                $chartData['orders'][] = (int) $dayQuery->count();
            }
        }

        return view('ecommerce::admin.index', compact(
            'business',
            'settings',
            'locations',
            'statusOptions',
            'orderCounts',
            'orderSummary',
            'recentOrders',
            'chartData',
            'dateRange',
            'canManageStore',
            'canViewOrders'
        ));
    }

    public function settings()
    {
        $businessId = (int) session()->get('user.business_id');
        abort_unless(EcommerceAccess::canAccessSettings(auth()->user()), 403, 'Unauthorized action.');

        $business = Business::findOrFail($businessId);
        $settings = $this->ecommerceUtil->getSettings($businessId);
        $locations = BusinessLocation::where('business_id', $businessId)
            ->active()
            ->orderBy('name')
            ->get();
        $statusOptions = $this->ecommerceUtil->orderStatusOptions();
        $heroStyleOptions = $this->ecommerceUtil->heroStyleOptions();
        $landingThemePresets = $this->ecommerceUtil->landingThemePresets();
        $landingContent = $this->ecommerceUtil->resolveLandingContent($settings);

        $user = auth()->user();
        $settingsAccess = [];
        foreach (array_keys(EcommerceAccess::SETTINGS_FIELDS) as $permission) {
            $settingsAccess[$permission] = EcommerceAccess::can($user, $permission);
        }

        return view('ecommerce::admin.settings', compact(
            'business',
            'settings',
            'locations',
            'statusOptions',
            'heroStyleOptions',
            'landingThemePresets',
            'landingContent',
            'settingsAccess'
        ));
    }

    public function updateSettings(Request $request)
    {
        $businessId = (int) session()->get('user.business_id');
        $user = auth()->user();
        abort_unless(EcommerceAccess::canAccessSettings($user), 403, 'Unauthorized action.');
        $allowedSettings = array_filter(
            array_keys(EcommerceAccess::SETTINGS_FIELDS),
            fn (string $permission) => EcommerceAccess::can($user, $permission)
        );
        // Sin acceso a la pestaña General se valida con el estado inicial ya guardado.
        if (! in_array(EcommerceAccess::SETTINGS_GENERAL, $allowedSettings, true)) {
            $request->merge([
                'default_order_status' => $this->ecommerceUtil->getSettings($businessId)['default_order_status'] ?? 'pending',
            ]);
        }

        $availableLocationIds = BusinessLocation::where('business_id', $businessId)
            ->active()
            ->pluck('id')
            ->map(function ($locationId) {
                return (int) $locationId;
            })
            ->all();

        $validated = $request->validate([
            'hero_title' => 'nullable|string|max:120',
            'hero_subtitle' => 'nullable|string|max:300',
            'hero_style' => ['nullable', Rule::in(array_keys($this->ecommerceUtil->heroStyleOptions()))],
            'landing_theme_preset' => ['nullable', Rule::in(array_merge(array_keys($this->ecommerceUtil->landingThemePresets()), ['custom']))],
            'landing_bg_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'landing_accent_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'landing_accent_secondary' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'landing_sections' => 'nullable|array',
            'landing_content' => 'nullable|array',
            'landing_uploads' => 'nullable|array',
            'landing_uploads.*' => 'nullable',
            'store_tagline' => 'nullable|string|max:160',
            'store_notice' => 'nullable|string|max:1000',
            'facebook_url' => 'nullable|url|max:255',
            'contact_phone' => 'nullable|string|max:50',
            'contact_email' => 'nullable|email|max:255',
            'store_hours' => 'nullable|string|max:120',
            'whatsapp_number' => 'nullable|string|max:50',
            'banners' => 'nullable|array|max:'.EcommerceUtil::MAX_HERO_BANNERS,
            'banners.*.link' => 'nullable|string|max:500',
            'banners.*.alt' => 'nullable|string|max:120',
            'banners.*.image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'order_prefix' => 'nullable|string|max:12',
            'enabled_location_ids' => 'nullable|array',
            'enabled_location_ids.*' => 'integer',
            'default_location_id' => 'nullable|integer',
            'default_order_status' => ['required', Rule::in(array_keys($this->ecommerceUtil->orderStatusOptions()))],
            'free_shipping_threshold' => 'nullable|numeric|min:0',
            'payment_yape_number' => 'nullable|string|max:20',
            'payment_yape_holder' => 'nullable|string|max:120',
            'payment_plin_number' => 'nullable|string|max:20',
            'payment_bank_details' => 'nullable|string|max:2000',
            'payment_instructions' => 'nullable|string|max:500',
        ]);

        $enabledLocationIds = collect($request->input('enabled_location_ids', []))
            ->map(function ($locationId) {
                return (int) $locationId;
            })
            ->filter(function ($locationId) use ($availableLocationIds) {
                return in_array($locationId, $availableLocationIds, true);
            })
            ->unique()
            ->values()
            ->all();

        $defaultLocationId = ! empty($validated['default_location_id']) ? (int) $validated['default_location_id'] : null;
        if (! empty($defaultLocationId) && ! in_array($defaultLocationId, $availableLocationIds, true)) {
            $defaultLocationId = null;
        }

        if (! empty($enabledLocationIds) && ! empty($defaultLocationId) && ! in_array($defaultLocationId, $enabledLocationIds, true)) {
            $defaultLocationId = null;
        }

        $canEditDesign = in_array(EcommerceAccess::SETTINGS_DESIGN, $allowedSettings, true);
        $landingSectionsInput = (array) $request->input('landing_sections', []);
        $landingSections = [];
        foreach (array_keys($this->ecommerceUtil->defaultSettings()['landing_sections']) as $sectionKey) {
            $landingSections[$sectionKey] = ! empty($landingSectionsInput[$sectionKey]);
        }

        $newSettings = [
            'enabled' => $request->boolean('enabled'),
            'show_out_of_stock_products' => $request->boolean('show_out_of_stock_products'),
            'hero_title' => $validated['hero_title'] ?? null,
            'hero_subtitle' => $validated['hero_subtitle'] ?? null,
            'hero_style' => $validated['hero_style'] ?? ($this->ecommerceUtil->defaultSettings()['hero_style']),
            'landing_theme_preset' => $validated['landing_theme_preset'] ?? 'cyan',
            'landing_bg_color' => $validated['landing_bg_color'] ?? '#040711',
            'landing_accent_color' => $validated['landing_accent_color'] ?? '#22d3ee',
            'landing_accent_secondary' => $validated['landing_accent_secondary'] ?? '#2563eb',
            'landing_sections' => $landingSections,
            'landing_content' => $canEditDesign
                ? $this->saveLandingContent($request, $businessId)
                : null,
            'store_tagline' => $validated['store_tagline'] ?? null,
            'store_notice' => $validated['store_notice'] ?? null,
            'facebook_url' => $validated['facebook_url'] ?? null,
            'contact_phone' => $validated['contact_phone'] ?? null,
            'contact_email' => $validated['contact_email'] ?? null,
            'store_hours' => $validated['store_hours'] ?? null,
            'whatsapp_number' => $validated['whatsapp_number'] ?? null,
            'hero_banners' => $canEditDesign
                ? $this->saveHeroBanners($request, $businessId)
                : null,
            'order_prefix' => $validated['order_prefix'] ?? null,
            'enabled_location_ids' => $enabledLocationIds,
            'default_location_id' => $defaultLocationId,
            'default_order_status' => $validated['default_order_status'],
            'free_shipping_threshold' => isset($validated['free_shipping_threshold']) ? (float) $validated['free_shipping_threshold'] : 5000,
            'enable_free_shipping_bar' => $request->boolean('enable_free_shipping_bar'),
            'enable_whatsapp_buy_button' => $request->boolean('enable_whatsapp_buy_button'),
            'enable_catalog_sorting' => $request->boolean('enable_catalog_sorting'),
            'enable_hero_slider' => $request->boolean('enable_hero_slider'),
            'enable_order_whatsapp_notify' => $request->boolean('enable_order_whatsapp_notify'),
            'payment_yape_number' => $validated['payment_yape_number'] ?? null,
            'payment_yape_holder' => $validated['payment_yape_holder'] ?? null,
            'payment_plin_number' => $validated['payment_plin_number'] ?? null,
            'payment_bank_details' => $validated['payment_bank_details'] ?? null,
            'payment_instructions' => $validated['payment_instructions'] ?? null,
        ];

        // Solo se guardan las pestañas que el rol puede editar; el resto conserva
        // su valor actual porque persistSettings() combina con lo guardado.
        foreach (EcommerceAccess::SETTINGS_FIELDS as $permission => $keys) {
            if (! in_array($permission, $allowedSettings, true)) {
                foreach ($keys as $key) {
                    unset($newSettings[$key]);
                }
            }
        }

        $this->ecommerceUtil->persistSettings($businessId, $newSettings);

        return redirect()
            ->route('ecommerce.settings')
            ->with('status', [
                'success' => 1,
                'msg' => __('ecommerce::lang.settings_updated_successfully'),
            ]);
    }

    /**
     * Procesa los 5 espacios del carrusel de portada: conserva, reemplaza o quita
     * cada imagen. Los archivos se guardan en public/uploads/ecommerce_banners/{empresa}.
     */
    private function saveHeroBanners(Request $request, int $businessId): array
    {
        $current = $this->ecommerceUtil->getSettings($businessId)['hero_banners'] ?? [];
        $directory = 'uploads/ecommerce_banners/'.$businessId;
        $banners = [];

        for ($slot = 0; $slot < EcommerceUtil::MAX_HERO_BANNERS; $slot++) {
            $input = (array) $request->input("banners.$slot", []);
            $image = $current[$slot]['image'] ?? null;

            if (! empty($input['remove']) && $image) {
                $this->deleteBannerFile($image, $directory);
                $image = null;
            }

            $file = $request->file("banners.$slot.image");
            if ($file && $file->isValid()) {
                $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
                $extension = $extension === 'jpeg' ? 'jpg' : $extension;
                $name = Str::uuid().'.'.$extension;
                $file->move(public_path($directory), $name);

                if ($image) {
                    $this->deleteBannerFile($image, $directory);
                }
                $image = $directory.'/'.$name;
            }

            if ($image) {
                $banners[] = [
                    'image' => $image,
                    'link' => $input['link'] ?? null,
                    'alt' => $input['alt'] ?? null,
                ];
            }
        }

        return $this->ecommerceUtil->normaliseHeroBanners($banners);
    }

    private function deleteBannerFile(string $image, string $directory): void
    {
        if (str_starts_with($image, $directory.'/') && ! str_contains($image, '..') && is_file(public_path($image))) {
            @unlink(public_path($image));
        }
    }

    /**
     * Guarda textos, listas e imágenes editables del landing en ecom_settings.landing_content.
     * Las imágenes subidas se almacenan en public/uploads/ecommerce_landing/{businessId}.
     */
    private function saveLandingContent(Request $request, int $businessId): array
    {
        $currentSettings = $this->ecommerceUtil->getSettings($businessId);
        $current = $this->ecommerceUtil->resolveLandingContent($currentSettings);
        $input = (array) $request->input('landing_content', []);
        $directory = 'uploads/ecommerce_landing/'.$businessId;

        // Procesar texto de viñetas/opciones ingresadas por líneas en textarea
        if (isset($input['showroom']['bullets_text']) && is_string($input['showroom']['bullets_text'])) {
            $input['showroom']['bullets'] = preg_split('/\r\n|\r|\n/', $input['showroom']['bullets_text']);
            unset($input['showroom']['bullets_text']);
        }
        if (isset($input['about']['bullets_text']) && is_string($input['about']['bullets_text'])) {
            $input['about']['bullets'] = preg_split('/\r\n|\r|\n/', $input['about']['bullets_text']);
            unset($input['about']['bullets_text']);
        }
        if (isset($input['interactive']['quote_options_text']) && is_string($input['interactive']['quote_options_text'])) {
            $input['interactive']['quote_options'] = preg_split('/\r\n|\r|\n/', $input['interactive']['quote_options_text']);
            unset($input['interactive']['quote_options_text']);
        }

        // Subida de imágenes del Hero (4 escenas)
        foreach ($current['hero']['scenes'] as $i => $scene) {
            $existing = $scene['image'] ?? null;
            $uploaded = $this->storeLandingUploadedImage($request->file("landing_uploads.hero_scenes.$i"), $directory, $existing);
            if ($uploaded) {
                $input['hero']['scenes'][$i]['image'] = $uploaded;
            } elseif (empty($input['hero']['scenes'][$i]['image'])) {
                $input['hero']['scenes'][$i]['image'] = $existing;
            }
        }

        // Subida de imágenes de Portafolio (5 proyectos)
        foreach ($current['portfolio']['items'] as $i => $item) {
            $existing = $item['image'] ?? null;
            $uploaded = $this->storeLandingUploadedImage($request->file("landing_uploads.portfolio.$i"), $directory, $existing);
            if ($uploaded) {
                $input['portfolio']['items'][$i]['image'] = $uploaded;
            } elseif (empty($input['portfolio']['items'][$i]['image'])) {
                $input['portfolio']['items'][$i]['image'] = $existing;
            }
        }

        // Subida de imágenes de Showroom (2 imágenes)
        foreach ($current['showroom']['images'] as $i => $img) {
            $uploaded = $this->storeLandingUploadedImage($request->file("landing_uploads.showroom.$i"), $directory, $img);
            if ($uploaded) {
                $input['showroom']['images'][$i] = $uploaded;
            } elseif (empty($input['showroom']['images'][$i])) {
                $input['showroom']['images'][$i] = $img;
            }
        }

        // Imagen de Nosotros
        $aboutExisting = $current['about']['image'] ?? null;
        $aboutUploaded = $this->storeLandingUploadedImage($request->file('landing_uploads.about'), $directory, $aboutExisting);
        if ($aboutUploaded) {
            $input['about']['image'] = $aboutUploaded;
        } elseif (empty($input['about']['image'])) {
            $input['about']['image'] = $aboutExisting;
        }

        // Imágenes de Ubicación (3 instalaciones)
        foreach ($current['location']['items'] as $i => $item) {
            $existing = $item['image'] ?? null;
            $uploaded = $this->storeLandingUploadedImage($request->file("landing_uploads.location.$i"), $directory, $existing);
            if ($uploaded) {
                $input['location']['items'][$i]['image'] = $uploaded;
            } elseif (empty($input['location']['items'][$i]['image'])) {
                $input['location']['items'][$i]['image'] = $existing;
            }
        }

        // Imágenes de Antes y Después
        foreach (['before_image' => 'before', 'after_image' => 'after'] as $field => $uploadKey) {
            $existing = $current['interactive'][$field] ?? null;
            $uploaded = $this->storeLandingUploadedImage($request->file("landing_uploads.$uploadKey"), $directory, $existing);
            if ($uploaded) {
                $input['interactive'][$field] = $uploaded;
            } elseif (empty($input['interactive'][$field])) {
                $input['interactive'][$field] = $existing;
            }
        }

        return $this->ecommerceUtil->resolveLandingContent(['landing_content' => $input]);
    }

    private function storeLandingUploadedImage($file, string $directory, ?string $previousImage): ?string
    {
        if (! $file || ! $file->isValid()) {
            return null;
        }

        $extension = strtolower((string) ($file->guessExtension() ?: $file->getClientOriginalExtension()));
        $extension = $extension === 'jpeg' ? 'jpg' : $extension;
        if (! in_array($extension, ['jpg', 'png', 'webp'], true)) {
            return null;
        }
        if ($file->getSize() > 4 * 1024 * 1024) {
            return null;
        }

        $dest = public_path($directory);
        if (! is_dir($dest)) {
            @mkdir($dest, 0755, true);
        }

        $name = Str::uuid().'.'.$extension;
        $file->move($dest, $name);

        if ($previousImage) {
            $this->deleteBannerFile($previousImage, $directory);
        }

        return $directory.'/'.$name;
    }

    private function authorizeAccess(array $abilities = [])
    {
        abort_unless(
            $this->ecommerceUtil->userCanAccess(auth()->user(), $abilities),
            403,
            'Unauthorized action.'
        );
    }
}
