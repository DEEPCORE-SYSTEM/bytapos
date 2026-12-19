<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\Variation;
use App\Utils\ContactUtil;
use App\Utils\ModuleUtil;
use App\Utils\NotificationUtil;
use App\Utils\ProductUtil;
use App\Utils\TransactionUtil;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Modules\Ecommerce\Entities\EcommerceOrder;
use Modules\Ecommerce\Services\CustomerAiMemoryService;
use Modules\Ecommerce\Services\EcommerceNotificationService;
use Modules\Ecommerce\Services\EcommerceOrderWorkflow;
use Modules\Ecommerce\Utils\EcommerceUtil;

class StorefrontController extends Controller
{
    protected $ecommerceUtil;

    protected $transactionUtil;

    protected $productUtil;

    protected $notificationUtil;

    protected $contactUtil;

    protected $orderWorkflow;

    protected $customerAiMemory;

    protected $ecommerceNotifications;

    protected $moduleUtil;

    /** Sucursales habilitadas de la tienda única (se resuelve por petición). */
    protected array $storefrontLocationIds = [];

    /** Reservas activas [variation_id][location_id] => cantidad (cache por petición). */
    protected ?array $reservedMap = null;

    public function __construct(
        EcommerceUtil $ecommerceUtil,
        TransactionUtil $transactionUtil,
        ProductUtil $productUtil,
        NotificationUtil $notificationUtil,
        ContactUtil $contactUtil,
        EcommerceOrderWorkflow $orderWorkflow,
        CustomerAiMemoryService $customerAiMemory,
        EcommerceNotificationService $ecommerceNotifications,
        ModuleUtil $moduleUtil
    ) {
        $this->ecommerceUtil = $ecommerceUtil;
        $this->transactionUtil = $transactionUtil;
        $this->productUtil = $productUtil;
        $this->notificationUtil = $notificationUtil;
        $this->contactUtil = $contactUtil;
        $this->orderWorkflow = $orderWorkflow;
        $this->customerAiMemory = $customerAiMemory;
        $this->ecommerceNotifications = $ecommerceNotifications;
        $this->moduleUtil = $moduleUtil;
    }

    public function index(Request $request, $business_id)
    {
        [$business, $location, $settings] = $this->resolveStorefront($business_id);
        $allowOverselling = $this->ecommerceUtil->allowsOverselling($business);
        $automation = $this->buildAutomationMeta((int) $business->id, $settings, $allowOverselling);

        $products = $this->baseProductQuery($business_id)
            ->when($request->filled('q'), function ($query) use ($request) {
                $search = trim((string) $request->input('q'));
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('products.name', 'like', "%{$search}%")
                        ->orWhere('products.sku', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('category_id'), function ($query) use ($request) {
                $query->where('category_id', $request->input('category_id'));
            })
            ->orderBy('name')
            ->get()
            ->filter(function ($product) use ($settings, $allowOverselling) {
                return ! empty($settings['show_out_of_stock_products']) || $this->productHasAvailableStock($product, $allowOverselling);
            })
            ->values();

        $categories = Category::where('business_id', $business_id)
            ->where('category_type', 'product')
            ->orderBy('name')
            ->pluck('name', 'id');

        $cart = $this->getCart($business_id);
        $frontendData = $this->buildHomeFrontendPayload(
            $request,
            $business,
            $location,
            $settings,
            $automation,
            $products,
            $categories,
            $allowOverselling,
            $cart
        );

        return view('ecommerce::storefront.home.index', [
            'pageTitle' => $business->name.' | Storefront',
            'frontendData' => $frontendData,
        ]);
    }

    public function landing(Request $request, $business_id)
    {
        [$business, $location, $settings] = $this->resolveStorefront($business_id);
        $allowOverselling = $this->ecommerceUtil->allowsOverselling($business);
        $automation = $this->buildAutomationMeta((int) $business->id, $settings, $allowOverselling);
        $cart = $this->getCart($business_id);

        $heroStyleOptions = $this->ecommerceUtil->heroStyleOptions();
        $allowedStyles = array_keys($heroStyleOptions);
        $requestedHero = strtolower(trim((string) $request->query('hero', '')));
        $isHeroPreview = in_array($requestedHero, $allowedStyles, true);
        $configuredStyle = (string) ($settings['hero_style'] ?? 'orbital');
        $heroStyle = $isHeroPreview
            ? $requestedHero
            : (in_array($configuredStyle, $allowedStyles, true) ? $configuredStyle : 'orbital');

        $themePresets = $this->ecommerceUtil->landingThemePresets();
        $requestedTheme = strtolower(trim((string) $request->query('theme', '')));
        if (array_key_exists($requestedTheme, $themePresets)) {
            $bgHex = $themePresets[$requestedTheme]['bg'];
            $accentHex = $themePresets[$requestedTheme]['accent'];
            $secondaryHex = $themePresets[$requestedTheme]['secondary'];
            $activePreset = $requestedTheme;
        } else {
            $bgHex = $settings['landing_bg_color'] ?? '#040711';
            $accentHex = $settings['landing_accent_color'] ?? '#22d3ee';
            $secondaryHex = $settings['landing_accent_secondary'] ?? '#2563eb';
            $activePreset = $settings['landing_theme_preset'] ?? 'cyan';
        }

        $landingTheme = [
            'preset' => $activePreset,
            'bg' => $bgHex,
            'bgRgb' => $this->ecommerceUtil->hexToRgbString($bgHex),
            'accent' => $accentHex,
            'accentRgb' => $this->ecommerceUtil->hexToRgbString($accentHex),
            'accentInk' => $this->ecommerceUtil->readableInkForHex($accentHex),
            'secondary' => $secondaryHex,
            'secondaryRgb' => $this->ecommerceUtil->hexToRgbString($secondaryHex),
        ];

        $landingContent = $this->ecommerceUtil->resolveLandingContent($settings);
        foreach ($landingContent['hero']['scenes'] as &$scene) {
            $scene['imageUrl'] = $this->ecommerceUtil->resolveLandingImageUrl($scene['image'] ?? null);
        }
        unset($scene);
        foreach ($landingContent['portfolio']['items'] as &$pItem) {
            $pItem['imageUrl'] = $this->ecommerceUtil->resolveLandingImageUrl($pItem['image'] ?? null);
        }
        unset($pItem);
        $landingContent['showroom']['imageUrls'] = array_map(
            fn ($img) => $this->ecommerceUtil->resolveLandingImageUrl($img),
            $landingContent['showroom']['images'] ?? []
        );
        $landingContent['about']['imageUrl'] = $this->ecommerceUtil->resolveLandingImageUrl($landingContent['about']['image'] ?? null);
        foreach ($landingContent['location']['items'] as &$lItem) {
            $lItem['imageUrl'] = $this->ecommerceUtil->resolveLandingImageUrl($lItem['image'] ?? null);
        }
        unset($lItem);
        $landingContent['interactive']['beforeImageUrl'] = $this->ecommerceUtil->resolveLandingImageUrl($landingContent['interactive']['before_image'] ?? null);
        $landingContent['interactive']['afterImageUrl'] = $this->ecommerceUtil->resolveLandingImageUrl($landingContent['interactive']['after_image'] ?? null);

        $frontendData = array_merge(
            $this->buildCommonFrontendPayload(
                $business,
                $location,
                $settings,
                $automation,
                $cart,
                'landing'
            ),
            [
                'heroStyle' => $heroStyle,
                'heroStylePreview' => $isHeroPreview,
                'heroStyles' => $heroStyleOptions,
                'landingTheme' => $landingTheme,
                'landingThemePresets' => $themePresets,
                'landingSections' => $settings['landing_sections'] ?? $this->ecommerceUtil->defaultSettings()['landing_sections'],
                'landingContent' => $landingContent,
                'hero' => [
                    'title' => $settings['hero_title'] ?: null,
                    'subtitle' => $settings['hero_subtitle'] ?: null,
                ],
                'heroBanners' => collect($settings['hero_banners'] ?? [])
                    ->map(fn ($banner) => [
                        'url' => asset($banner['image']),
                        'link' => $banner['link'] ?? null,
                        'alt' => $banner['alt'] ?: $business->name,
                    ])
                    ->values()
                    ->all(),
            ]
        );

        return view('ecommerce::storefront.landing.index', [
            'pageTitle' => $business->name.' | Landing',
            'frontendData' => $frontendData,
        ]);
    }

    public function show($business_id, $product_id)
    {
        [$business, $location, $settings] = $this->resolveStorefront($business_id);
        $allowOverselling = $this->ecommerceUtil->allowsOverselling($business);
        $automation = $this->buildAutomationMeta((int) $business->id, $settings, $allowOverselling);

        $product = $this->baseProductQuery($business_id)
            ->with(['brand', 'unit', 'warranty', 'sub_category'])
            ->findOrFail($product_id);

        abort_if(
            empty($settings['show_out_of_stock_products']) && ! $this->productHasAvailableStock($product, $allowOverselling),
            404
        );

        if (! empty($automation['ai_installed']) && ($customer = $this->currentCustomerContact($business))) {
            $this->customerAiMemory->recordActivity($customer, (int) $business->id, (int) $location->id, 'product_view', [
                'product_id' => (int) $product->id,
                'name' => (string) $product->name,
                'category_id' => $product->category_id,
            ]);
        }

        $cart = $this->getCart($business_id);
        $frontendData = $this->buildProductFrontendPayload(
            $business,
            $location,
            $settings,
            $automation,
            $product,
            $allowOverselling,
            $cart
        );

        return view('ecommerce::storefront.catalog.show', [
            'pageTitle' => $product->name.' | '.$business->name,
            'frontendData' => $frontendData,
        ]);
    }

    public function cart($business_id)
    {
        [$business, $location, $settings] = $this->resolveStorefront($business_id);
        $allowOverselling = $this->ecommerceUtil->allowsOverselling($business);
        $automation = $this->buildAutomationMeta((int) $business->id, $settings, $allowOverselling);
        $cart = $this->getCart($business_id);
        $summary = $this->calculateSummary($cart);
        $frontendData = $this->buildCartFrontendPayload(
            $business,
            $location,
            $settings,
            $automation,
            $cart,
            $summary
        );

        return view('ecommerce::storefront.cart.index', [
            'pageTitle' => __('ecommerce::lang.cart').' | '.$business->name,
            'frontendData' => $frontendData,
        ]);
    }

    public function loginPage(Request $request, $business_id)
    {
        [$business, $location, $settings] = $this->resolveStorefront($business_id);
        $currentCustomer = $this->currentCustomerContact($business);

        if (! empty($currentCustomer)) {
            return redirect()->route('ecommerce.storefront.account', [$business_id]);
        }

        $allowOverselling = $this->ecommerceUtil->allowsOverselling($business);
        $automation = $this->buildAutomationMeta((int) $business->id, $settings, $allowOverselling);
        $cart = $this->getCart($business_id);
        $frontendData = array_merge(
            $this->buildCommonFrontendPayload($business, $location, $settings, $automation, $cart, 'customer-login'),
            [
                'accountView' => [
                    'redirectTo' => $this->sanitizeCustomerRedirect((string) $request->query('redirect', 'account')),
                    'submitUrl' => route('ecommerce.storefront.login.submit', [$business->id]),
                ],
            ]
        );

        return view('ecommerce::storefront.auth.login', [
            'pageTitle' => 'Ingresar | '.$business->name,
            'frontendData' => $frontendData,
        ]);
    }

    public function login(Request $request, $business_id)
    {
        [$business, $location] = $this->resolveStorefront($business_id);

        $validated = $request->validate([
            'email' => 'required|email|max:255',
            'password' => 'required|string|max:255',
            'redirect_to' => 'nullable|string|max:30',
        ]);

        // Protección contra adivinar contraseñas: solo cuentan los intentos fallidos.
        $loginKey = 'shop-login-failed:'.$business->id.'|'.mb_strtolower(trim((string) $validated['email'])).'|'.$request->ip();
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($loginKey, 10)) {
            $seconds = \Illuminate\Support\Facades\RateLimiter::availableIn($loginKey);
            throw ValidationException::withMessages([
                'email' => "Demasiados intentos fallidos. Espera {$seconds} segundos y vuelve a intentarlo.",
            ]);
        }

        $contact = Contact::where('business_id', $business->id)
            ->whereIn('type', ['customer', 'both'])
            ->where('email', trim((string) $validated['email']))
            ->first();

        $passwordIsValid = ! empty($contact)
            && ! empty($contact->password)
            && Hash::check((string) $validated['password'], (string) $contact->password);

        if (! $passwordIsValid || (isset($contact->allow_login) && (int) $contact->allow_login !== 1)) {
            \Illuminate\Support\Facades\RateLimiter::hit($loginKey, 60);
            throw ValidationException::withMessages([
                'email' => 'No pudimos validar tus credenciales. Revisa tu correo y tu contrasena.',
            ]);
        }

        \Illuminate\Support\Facades\RateLimiter::clear($loginKey);
        Auth::guard('customer')->login($contact);
        $request->session()->regenerate();
        if ($this->moduleUtil->isModuleInstalled('Ai')) {
            $this->customerAiMemory->preference((int) $business->id, (int) $contact->id);
        }

        return redirect($this->customerRedirectUrl($business, $location, (string) ($validated['redirect_to'] ?? 'account')))
            ->with('status', [
                'success' => 1,
                'msg' => 'Tu cuenta ya esta activa y lista para continuar con la compra.',
            ]);
    }

    public function registerPage(Request $request, $business_id)
    {
        [$business, $location, $settings] = $this->resolveStorefront($business_id);
        $currentCustomer = $this->currentCustomerContact($business);

        if (! empty($currentCustomer)) {
            return redirect()->route('ecommerce.storefront.account', [$business_id]);
        }

        $allowOverselling = $this->ecommerceUtil->allowsOverselling($business);
        $automation = $this->buildAutomationMeta((int) $business->id, $settings, $allowOverselling);
        $cart = $this->getCart($business_id);
        $frontendData = array_merge(
            $this->buildCommonFrontendPayload($business, $location, $settings, $automation, $cart, 'customer-register'),
            [
                'accountView' => [
                    'redirectTo' => $this->sanitizeCustomerRedirect((string) $request->query('redirect', 'account')),
                    'submitUrl' => route('ecommerce.storefront.register.submit', [$business->id]),
                ],
            ]
        );

        return view('ecommerce::storefront.auth.register', [
            'pageTitle' => 'Crear cuenta | '.$business->name,
            'frontendData' => $frontendData,
        ]);
    }

    public function register(Request $request, $business_id)
    {
        [$business, $location] = $this->resolveStorefront($business_id);

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => 'required|string|max:50',
            'customer_address' => 'required|string|max:1000',
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'redirect_to' => 'nullable|string|max:30',
        ]);

        $contact = $this->registerCustomerContact($business, $validated);

        Auth::guard('customer')->login($contact);
        $request->session()->regenerate();
        if ($this->moduleUtil->isModuleInstalled('Ai')) {
            $this->customerAiMemory->preference((int) $business->id, (int) $contact->id);
        }
        $this->ecommerceNotifications->accountCreated($business, $contact, (int) $location->id);

        return redirect($this->customerRedirectUrl($business, $location, (string) ($validated['redirect_to'] ?? 'account')))
            ->with('status', [
                'success' => 1,
                'msg' => 'Tu cuenta fue creada y ya puedes ver tu historial y confirmar pedidos.',
            ]);
    }

    public function logout(Request $request, $business_id)
    {
        [$business, $location] = $this->resolveStorefront($business_id);

        Auth::guard('customer')->logout();
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('ecommerce.storefront', [$business->id])
            ->with('status', [
                'success' => 1,
                'msg' => 'Cerraste sesion correctamente.',
            ]);
    }

    public function account($business_id)
    {
        [$business, $location, $settings] = $this->resolveStorefront($business_id);
        $customer = $this->currentCustomerContact($business);

        if (empty($customer)) {
            return $this->redirectCustomerToLogin(
                request(),
                $business,
                $location,
                'Inicia sesion para revisar tu historial y confirmar pedidos con tu cuenta.',
                'account'
            );
        }

        $allowOverselling = $this->ecommerceUtil->allowsOverselling($business);
        $automation = $this->buildAutomationMeta((int) $business->id, $settings, $allowOverselling);
        $cart = $this->getCart($business_id);

        $ordersQuery = EcommerceOrder::query()
            ->with('location')
            ->where('business_id', $business->id)
            ->where('contact_id', $customer->id);

        $orders = (clone $ordersQuery)
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->paginate(8);

        $quotations = Transaction::query()
            ->where('business_id', $business->id)
            ->where('contact_id', $customer->id)
            ->where('type', 'sell')
            ->where('is_quotation', 1)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->take(10)
            ->get();

        $latestOrder = (clone $ordersQuery)
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->first();

        $inProgressCount = (int) (clone $ordersQuery)->whereIn('status', ['pending', 'pending_payment', 'payment_review', 'payment_rejected', 'confirmed', 'preparing', 'ready'])->count();
        $completedCount = (int) (clone $ordersQuery)->where('status', 'completed')->count();
        $cancelledCount = (int) (clone $ordersQuery)->where('status', 'cancelled')->count();

        $updateUrl = route('ecommerce.storefront.account.update', [$business->id]);
        $aiInstalled = ! empty($automation['ai_installed']);
        $preferences = $aiInstalled
            ? $this->customerAiMemory->preference((int) $business->id, (int) $customer->id)
            : null;
        $recommendationIds = $aiInstalled
            ? $this->customerAiMemory->recommendations((int) $business->id, (int) $customer->id)
            : [];
        $recommendations = $aiInstalled
            ? $this->baseProductQuery($business->id)
                ->whereIn('products.id', $recommendationIds)->get()->sortBy(fn ($product) => array_search($product->id, $recommendationIds))->values()
            : collect();

        $frontendData = array_merge(
            $this->buildCommonFrontendPayload($business, $location, $settings, $automation, $cart, 'customer-account'),
            [
                'account' => [
                    'stats' => [
                        'totalOrders' => (int) (clone $ordersQuery)->count(),
                        'totalSpent' => round((float) (clone $ordersQuery)->sum('total'), 2),
                        'inProgressOrders' => $inProgressCount,
                        'completedOrders' => $completedCount,
                        'cancelledOrders' => $cancelledCount,
                        'latestOrderAt' => optional(optional($latestOrder)->placed_at)->format('d/m/Y H:i'),
                    ],
                    'latestOrder' => $latestOrder,
                    'updateUrl' => $updateUrl,
                    'preferencesUrl' => $aiInstalled ? route('ecommerce.storefront.account.preferences', [$business->id]) : null,
                    // Historial IA: sus rutas pertenecían al módulo Ai y se retiraron de la tienda.
                    'deleteHistoryUrl' => null,
                    'preferences' => $preferences?->only(['personalized_recommendations', 'operational_emails', 'marketing_emails']) ?? [],
                ],
            ]
        );

        return view('ecommerce::storefront.account.index', [
            'pageTitle' => 'Mi cuenta | '.$business->name,
            'frontendData' => $frontendData,
            'orders' => $orders,
            'quotations' => $quotations,
            'recommendations' => $recommendations,
        ]);
    }

    public function updateAccountProfile(Request $request, $business_id)
    {
        [$business, $location] = $this->resolveStorefront($business_id);
        $customer = $this->currentCustomerContact($business);

        if (empty($customer)) {
            return redirect()->route('ecommerce.storefront.login', [$business_id]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:50',
            'address' => 'nullable|string|max:1000',
            'current_password' => 'nullable|string',
            'new_password' => ['nullable', 'string', 'confirmed', Password::defaults()],
        ]);

        if (! empty($validated['new_password'])) {
            if (empty($validated['current_password']) || ! Hash::check($validated['current_password'], $customer->password ?? '')) {
                throw ValidationException::withMessages([
                    'current_password' => 'La contraseña actual no es correcta.',
                ]);
            }
            $customer->password = Hash::make($validated['new_password']);
        }

        $customer->name = trim($validated['name']);
        $customer->mobile = trim($validated['phone']);
        if (array_key_exists('address', $validated)) {
            $customer->address_line_1 = trim((string) $validated['address']);
            $customer->shipping_address = trim((string) $validated['address']);
        }
        $customer->save();

        return redirect()->route('ecommerce.storefront.account', [$business->id])
            ->with('status', [
                'success' => 1,
                'msg' => 'Tu perfil ha sido actualizado correctamente.',
            ]);
    }

    public function updateAccountPreferences(Request $request, $business_id)
    {
        [$business, $location] = $this->resolveStorefront($business_id);
        $customer = $this->currentCustomerContact($business);
        abort_unless($customer, 401);

        $preference = $this->customerAiMemory->preference((int) $business->id, (int) $customer->id);
        $preference->update([
            'personalized_recommendations' => $request->boolean('personalized_recommendations'),
            'operational_emails' => $request->boolean('operational_emails'),
            'marketing_emails' => $request->boolean('marketing_emails'),
        ]);
        if (! $preference->personalized_recommendations) {
            \Modules\Ecommerce\Entities\EcommerceCustomerActivity::where('business_id', $business->id)
                ->where('contact_id', $customer->id)->delete();
        }

        return redirect()->route('ecommerce.storefront.account', [$business->id])
            ->with('status', ['success' => 1, 'msg' => 'Tus preferencias fueron actualizadas.']);
    }

    public function catalog(Request $request, $business_id)
    {
        [$business, $location, $settings] = $this->resolveStorefront($business_id);
        $allowOverselling = $this->ecommerceUtil->allowsOverselling($business);
        $automation = $this->buildAutomationMeta((int) $business->id, $settings, $allowOverselling);

        $products = $this->baseProductQuery($business_id)
            ->when($request->filled('q'), function ($query) use ($request) {
                $search = trim((string) $request->input('q'));
                $query->where(function ($sub) use ($search) {
                    $sub->where('products.name', 'like', "%{$search}%")
                        ->orWhere('products.sku', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('category_id'), function ($query) use ($request) {
                $query->where('category_id', $request->input('category_id'));
            })
            ->orderBy('name')
            ->get()
            ->filter(function ($product) use ($settings, $allowOverselling) {
                return ! empty($settings['show_out_of_stock_products']) || $this->productHasAvailableStock($product, $allowOverselling);
            })
            ->values();

        // Marcas presentes en los resultados (antes de filtrar por marca).
        $brandOptions = \App\Models\Brands::where('business_id', $business_id)
            ->whereIn('id', $products->pluck('brand_id')->filter()->unique()->all())
            ->orderBy('name')
            ->pluck('name', 'id');

        $brandId = $request->filled('brand_id') ? (int) $request->input('brand_id') : null;
        if ($brandId) {
            $products = $products->where('brand_id', $brandId)->values();
        }

        // Rangos de precio calculados con los productos disponibles.
        $productPrice = fn ($p) => (float) $p->variations->min('sell_price_inc_tax');
        $priceRanges = $this->buildPriceRanges($products->map($productPrice)->all());
        $priceFilter = (string) $request->input('price', '');
        if ($priceFilter !== '' && preg_match('/^(\d+(?:\.\d+)?)?-(\d+(?:\.\d+)?)?$/', $priceFilter, $priceMatch)) {
            $priceMin = ($priceMatch[1] ?? '') !== '' ? (float) $priceMatch[1] : null;
            $priceMax = ($priceMatch[2] ?? '') !== '' ? (float) $priceMatch[2] : null;
            $products = $products->filter(function ($p) use ($productPrice, $priceMin, $priceMax) {
                $price = $productPrice($p);

                return ($priceMin === null || $price >= $priceMin) && ($priceMax === null || $price <= $priceMax);
            })->values();
        } else {
            $priceFilter = '';
        }

        // Rango de precios libre (mínimo / máximo escritos por el cliente).
        $parsePrice = function ($value): ?float {
            $value = str_replace(',', '.', trim((string) $value));

            return is_numeric($value) && (float) $value >= 0 ? (float) $value : null;
        };
        $priceMinInput = $parsePrice($request->input('price_min'));
        $priceMaxInput = $parsePrice($request->input('price_max'));
        if ($priceMinInput !== null && $priceMaxInput !== null && $priceMinInput > $priceMaxInput) {
            [$priceMinInput, $priceMaxInput] = [$priceMaxInput, $priceMinInput];
        }
        if ($priceMinInput !== null || $priceMaxInput !== null) {
            $products = $products->filter(function ($p) use ($productPrice, $priceMinInput, $priceMaxInput) {
                $price = $productPrice($p);

                return ($priceMinInput === null || $price >= $priceMinInput) && ($priceMaxInput === null || $price <= $priceMaxInput);
            })->values();
        }

        $sort = (string) $request->input('sort', 'default');
        if (! empty($settings['enable_catalog_sorting'])) {
            if ($sort === 'newest') {
                $products = $products->sortByDesc('id')->values();
            } elseif ($sort === 'price_asc') {
                $products = $products->sortBy(function ($p) {
                    return (float) optional($p->variations->first())->sell_price_inc_tax;
                })->values();
            } elseif ($sort === 'price_desc') {
                $products = $products->sortByDesc(function ($p) {
                    return (float) optional($p->variations->first())->sell_price_inc_tax;
                })->values();
            } elseif ($sort === 'name_asc') {
                $products = $products->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
            }
        }

        $categories = Category::where('business_id', $business_id)
            ->where('category_type', 'product')
            ->orderBy('name')
            ->pluck('name', 'id');

        $perPage = 12;
        $currentPage = max(1, (int) $request->input('page', 1));
        $total = $products->count();
        $paginatedProducts = $products->forPage($currentPage, $perPage)->values();
        $lastPage = (int) ceil($total / $perPage);

        if (! empty($automation['ai_installed']) && ($customer = $this->currentCustomerContact($business))) {
            $this->customerAiMemory->recordActivity($customer, (int) $business->id, (int) $location->id, 'catalog_search', [
                'query' => trim((string) $request->input('q', '')),
                'category_id' => $request->filled('category_id') ? (int) $request->input('category_id') : null,
                'result_count' => $total,
            ]);
        }

        $cart = $this->getCart($business_id);
        $catalogUrl = route('ecommerce.storefront.catalog', [$business->id]);

        $frontendData = array_merge(
            $this->buildCommonFrontendPayload($business, $location, $settings, $automation, $cart, 'catalog'),
            [
                'catalog' => [
                    'products' => $paginatedProducts->map(function ($product) use ($allowOverselling, $business, $location) {
                        return $this->serializeProductCard($product, $allowOverselling, $business, $location);
                    })->all(),
                    'categories' => $categories->map(function ($name, $id) use ($catalogUrl) {
                        return [
                            'id' => (int) $id,
                            'name' => $name,
                            'url' => $catalogUrl.'?'.http_build_query(['category_id' => $id]),
                        ];
                    })->values()->all(),
                    'filters' => [
                        'query' => trim((string) $request->input('q', '')),
                        'categoryId' => $request->filled('category_id') ? (int) $request->input('category_id') : null,
                        'brandId' => $brandId,
                        'price' => $priceFilter,
                        'priceMin' => $priceMinInput,
                        'priceMax' => $priceMaxInput,
                        'sort' => $sort,
                    ],
                    'brands' => $brandOptions->map(fn ($name, $id) => ['id' => (int) $id, 'name' => $name])->values()->all(),
                    'priceRanges' => $priceRanges,
                    'pagination' => [
                        'total' => $total,
                        'perPage' => $perPage,
                        'currentPage' => $currentPage,
                        'lastPage' => $lastPage,
                        'from' => $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0,
                        'to' => min($currentPage * $perPage, $total),
                        'baseUrl' => $catalogUrl,
                        'prevUrl' => $currentPage > 1 ? $catalogUrl.'?'.http_build_query(array_merge($request->except('page'), ['page' => $currentPage - 1])) : null,
                        'nextUrl' => $currentPage < $lastPage ? $catalogUrl.'?'.http_build_query(array_merge($request->except('page'), ['page' => $currentPage + 1])) : null,
                    ],
                ],
            ]
        );

        return view('ecommerce::storefront.catalog.index', [
            'pageTitle' => 'Tienda Online | '.$business->name,
            'frontendData' => $frontendData,
        ]);
    }

    public function addToCart(Request $request, $business_id)
    {
        [$business, $location, $settings] = $this->resolveStorefront($business_id);

        $validated = $request->validate([
            'variation_id' => 'required|integer',
            'quantity' => 'nullable|integer|min:1|max:999',
        ]);

        $quantity = (int) ($validated['quantity'] ?? 1);
        $variation = $this->findVariation($business_id, (int) $validated['variation_id']);
        $cart = $this->getCart($business_id);
        $key = (string) $variation->id;
        $requestedQuantity = $quantity + (int) ($cart[$key]['quantity'] ?? 0);

        $this->ensureStockAvailable($business, $variation, $requestedQuantity);

        $cart[$key] = [
            'variation_id' => $variation->id,
            'product_id' => $variation->product_id,
            'product_name' => $variation->product->name,
            'variation_name' => $variation->product->type === 'variable' ? $variation->name : null,
            'category' => optional($variation->product->category)->name,
            'sku' => $variation->sub_sku,
            'image_url' => $variation->product->image_url,
            'price' => (float) $variation->sell_price_inc_tax,
            'quantity' => $requestedQuantity,
            'line_total' => (float) $variation->sell_price_inc_tax * $requestedQuantity,
        ];

        session()->put($this->cartSessionKey($business_id), $cart);

        if ($this->moduleUtil->isModuleInstalled('Ai') && ($customer = $this->currentCustomerContact($business))) {
            $this->customerAiMemory->recordActivity($customer, (int) $business->id, (int) $location->id, 'cart_add', [
                'product_id' => (int) $variation->product_id,
                'variation_id' => (int) $variation->id,
                'quantity' => $quantity,
                'name' => (string) $variation->product->name,
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json(array_merge(
                $this->buildJsonCartState($business, $location, $settings, $cart),
                [
                    'status' => 'ok',
                    'message' => __('ecommerce::lang.item_added_to_cart'),
                ]
            ));
        }

        return redirect()
            ->back()
            ->with('status', [
                'success' => 1,
                'msg' => __('ecommerce::lang.item_added_to_cart'),
            ]);
    }

    public function updateCartItem(Request $request, $business_id, $variation_id)
    {
        [$business, $location, $settings] = $this->resolveStorefront($business_id);

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1|max:999',
        ]);

        $cart = $this->getCart($business_id);
        $key = (string) $variation_id;

        if (! isset($cart[$key])) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => __('messages.something_went_wrong'),
                ], 404);
            }

            return redirect()
                ->back()
                ->with('status', [
                    'success' => 0,
                    'msg' => __('messages.something_went_wrong'),
                ]);
        }

        $variation = $this->findVariation($business_id, (int) $variation_id);
        $quantity = (int) $validated['quantity'];

        $this->ensureStockAvailable($business, $variation, $quantity);

        $cart[$key]['quantity'] = $quantity;
        $cart[$key]['line_total'] = $cart[$key]['price'] * $quantity;

        session()->put($this->cartSessionKey($business_id), $cart);

        if ($request->expectsJson()) {
            return response()->json(array_merge(
                $this->buildJsonCartState($business, $location, $settings, $cart),
                [
                    'status' => 'ok',
                    'message' => __('ecommerce::lang.cart_updated'),
                ]
            ));
        }

        return redirect()
            ->back()
            ->with('status', [
                'success' => 1,
                'msg' => __('ecommerce::lang.cart_updated'),
            ]);
    }

    public function removeFromCart($business_id, $variation_id)
    {
        [$business, $location, $settings] = $this->resolveStorefront($business_id);

        $cart = $this->getCart($business_id);
        unset($cart[(string) $variation_id]);
        session()->put($this->cartSessionKey($business_id), $cart);

        if (request()->expectsJson()) {
            return response()->json(array_merge(
                $this->buildJsonCartState($business, $location, $settings, $cart),
                [
                    'status' => 'ok',
                    'message' => __('ecommerce::lang.item_removed_from_cart'),
                ]
            ));
        }

        return redirect()
            ->back()
            ->with('status', [
                'success' => 1,
                'msg' => __('ecommerce::lang.item_removed_from_cart'),
            ]);
    }

    public function checkout(Request $request, $business_id)
    {
        [$business, $location, $settings] = $this->resolveStorefront($business_id);
        $customer = $this->currentCustomerContact($business);

        if (empty($customer)) {
            return $this->redirectCustomerToLogin(
                $request,
                $business,
                $location,
                'Necesitas iniciar sesion o crear tu cuenta para confirmar el pedido y guardar tu historial.',
                'cart'
            );
        }

        $cart = $this->getCart($business_id);

        if (empty($cart)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => __('ecommerce::lang.cart_empty'),
                ], 422);
            }

            return redirect()
                ->route('ecommerce.cart', [$business_id])
                ->with('status', [
                    'success' => 0,
                    'msg' => __('ecommerce::lang.cart_empty'),
                ]);
        }

        $availablePaymentMethods = $this->ecommerceUtil->availablePaymentMethods($settings);

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'nullable|email|max:255',
            'customer_phone' => 'required|string|max:50',
            'customer_address' => 'required|string|max:1000',
            'notes' => 'nullable|string|max:1000',
            'payment_method' => ['required', Rule::in(array_keys($availablePaymentMethods))],
            'payment_reference' => 'nullable|string|max:100',
        ]);

        $summary = $this->calculateSummary($cart);
        $contact = $this->syncAuthenticatedCustomerContact($customer, $validated);

        try {
            $order = $this->orderWorkflow->createPendingOrder(
                $business,
                $location,
                $this->storefrontLocationIds,
                $settings,
                $validated,
                $cart,
                $summary,
                $contact
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            Log::error('Error inesperado al confirmar un pedido web.', [
                'business_id' => $business->id,
                'location_id' => $location->id,
                'contact_id' => $contact->id,
                'exception' => $exception,
            ]);

            return $this->checkoutErrorResponse(
                $request,
                $business_id,
                'No pudimos confirmar tu pedido en este momento. Tu carrito sigue guardado; inténtalo nuevamente o solicita una cotización.',
                500
            );
        }

        $this->ecommerceNotifications->orderEvent($order, 'created');

        session()->forget($this->cartSessionKey($business_id));

        if ($this->moduleUtil->isModuleInstalled('Ai')) {
            $this->customerAiMemory->recordActivity($customer, (int) $business->id, (int) $location->id, 'order_created', [
                'order_id' => (int) $order->id,
                'order_number' => (string) $order->order_number,
                'total' => (float) $order->total,
            ]);
        }

        $successUrl = route('ecommerce.order.success', [$business_id, $order->order_number]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'message' => __('ecommerce::lang.order_placed_successfully'),
                'redirectUrl' => $successUrl,
                'orderNumber' => $order->order_number,
            ]);
        }

        return redirect()
            ->to($successUrl)
            ->with('status', [
                'success' => 1,
                'msg' => __('ecommerce::lang.order_placed_successfully'),
            ]);
    }

    private function checkoutErrorResponse(
        Request $request,
        int $businessId,
        string $message,
        int $statusCode
    ) {
        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'error',
                'message' => $message,
            ], $statusCode);
        }

        return redirect()
            ->route('ecommerce.cart', [$businessId])
            ->withInput()
            ->with('status', [
                'success' => 0,
                'msg' => $message,
            ]);
    }

    public function requestQuotation(Request $request, $business_id)
    {
        [$business, $location] = $this->resolveStorefront($business_id);
        $customer = $this->currentCustomerContact($business);

        $cart = $this->getCart($business_id);
        if (empty($cart)) {
            return response()->json(['status' => 'error', 'message' => __('ecommerce::lang.cart_empty')], 422);
        }

        $validated = $request->validate([
            'notes' => 'nullable|string|max:1000',
            'vision_analysis_id' => 'nullable|integer',
            'customer_name' => 'nullable|string|max:255',
            'customer_email' => 'nullable|email|max:255',
            'customer_phone' => 'nullable|string|max:50',
        ]);

        if (empty($customer)) {
            foreach (['customer_name', 'customer_email', 'customer_phone'] as $field) {
                if (empty(trim((string) ($validated[$field] ?? '')))) {
                    throw ValidationException::withMessages([
                        $field => 'Completa tus datos para recibir la cotización.',
                    ]);
                }
            }

            $customer = $this->resolveGuestQuotationContact($business, $validated);
        }
        $summary = $this->calculateSummary($cart);
        $sellLines = $this->buildSellLines((int) $business->id, $cart);
        $contextNote = ! empty($validated['vision_analysis_id'])
            ? 'Solicitud originada por Visión IA. Análisis #'.(int) $validated['vision_analysis_id']
            : 'Solicitud originada desde la tienda web.';
        $notes = trim($contextNote."\n".(string) ($validated['notes'] ?? ''));

        $transaction = DB::transaction(function () use ($business, $location, $customer, $summary, $sellLines, $notes) {
            $quotationData = [
                'location_id' => $location->id,
                'contact_id' => $customer->id,
                'final_total' => $summary['total'],
                'status' => 'draft',
                'is_quotation' => 1,
                'sub_status' => 'quotation',
                'transaction_date' => now(),
                'customer_group_id' => $customer->customer_group_id,
                'tax_rate_id' => null,
                'sale_note' => $notes,
                'shipping_address' => $customer->shipping_address ?: $customer->address_line_1,
                'products' => $sellLines,
                'is_created_from_api' => 1,
                'is_direct_sale' => 1,
                'source' => 'ecommerce_vision',
                'discount_type' => 'fixed',
                'discount_amount' => 0,
            ];

            $transaction = $this->transactionUtil->createSellTransaction(
                $business->id,
                $quotationData,
                ['total_before_tax' => $summary['subtotal'], 'tax' => 0],
                $business->owner_id,
                false
            );
            $this->transactionUtil->createOrUpdateSellLines(
                $transaction,
                $sellLines,
                $location->id,
                false,
                null,
                [],
                false
            );

            return $transaction->fresh('contact');
        });

        // Public quotation links require an invoice token. Transactions created
        // outside SellPos do not receive one until the URL helper is invoked.
        $quotationUrl = $this->transactionUtil->getInvoiceUrl($transaction->id, $business->id);
        $transaction->refresh()->load('contact');

        session()->forget($this->cartSessionKey($business_id));

        if ($this->moduleUtil->isModuleInstalled('Ai') && $this->currentCustomerContact($business)) {
            $this->customerAiMemory->recordActivity($customer, (int) $business->id, (int) $location->id, 'quotation_created', [
                'quotation_id' => (int) $transaction->id,
                'total' => (float) $transaction->final_total,
            ]);
        }

        $this->ecommerceNotifications->quotationCreated($business, $transaction);

        $response = [
            'status' => 'ok',
            'message' => 'Cotización generada correctamente.',
            'quotationId' => $transaction->id,
            'quotationUrl' => $quotationUrl,
        ];

        return $request->expectsJson()
            ? response()->json($response)
            : redirect($response['quotationUrl']);
    }

    private function resolveGuestQuotationContact(Business $business, array $validated): Contact
    {
        $email = trim((string) $validated['customer_email']);
        $phone = trim((string) $validated['customer_phone']);

        $contact = Contact::where('business_id', $business->id)
            ->whereIn('type', ['customer', 'both'])
            ->where('contact_status', 'active')
            ->where(function ($query) use ($email, $phone) {
                $query->where('email', $email)->orWhere('mobile', $phone);
            })
            ->first();

        if (! empty($contact)) {
            // Never overwrite profile data belonging to an existing customer
            // account from an unauthenticated quotation request.
            if (! empty($contact->password) || (int) $contact->allow_login === 1) {
                throw ValidationException::withMessages([
                    'customer_email' => 'Para proteger esta cuenta, inicia sesión antes de generar la cotización.',
                ]);
            }

            $contact->name = trim((string) $validated['customer_name']);
            $contact->email = $email;
            $contact->mobile = $phone;
            $contact->save();

            return $contact;
        }

        $created = $this->contactUtil->createNewContact([
            'business_id' => $business->id,
            'type' => 'customer',
            'name' => trim((string) $validated['customer_name']),
            'email' => $email,
            'mobile' => $phone,
            'contact_status' => 'active',
            'created_by' => $business->owner_id,
            'allow_login' => 0,
        ]);

        return $created['data'];
    }

    public function continueQuotation($business_id, $quotation_id)
    {
        [$business, $location] = $this->resolveStorefront($business_id);
        $customer = $this->currentCustomerContact($business);

        if (empty($customer)) {
            return redirect()->route('ecommerce.storefront.login', [$business_id]);
        }

        $quotation = Transaction::query()
            ->where('id', $quotation_id)
            ->where('business_id', $business->id)
            ->whereIn('location_id', $this->storefrontLocationIds)
            ->where('contact_id', $customer->id)
            ->where('type', 'sell')
            ->where('is_quotation', 1)
            ->with('sell_lines')
            ->firstOrFail();

        $cart = $this->getCart($business_id);
        foreach ($quotation->sell_lines as $line) {
            $variation = $this->findVariation($business_id, (int) $line->variation_id);
            $key = (string) $variation->id;
            $quantity = max(1, (int) ceil((float) $line->quantity));
            $requestedQuantity = $quantity + (int) ($cart[$key]['quantity'] ?? 0);
            $this->ensureStockAvailable($business, $variation, $requestedQuantity);

            $cart[$key] = [
                'variation_id' => $variation->id,
                'product_id' => $variation->product_id,
                'product_name' => $variation->product->name,
                'variation_name' => $variation->product->type === 'variable' ? $variation->name : null,
                'category' => optional($variation->product->category)->name,
                'sku' => $variation->sub_sku,
                'image_url' => $variation->product->image_url,
                'price' => (float) $variation->sell_price_inc_tax,
                'quantity' => $requestedQuantity,
                'line_total' => (float) $variation->sell_price_inc_tax * $requestedQuantity,
            ];
        }

        session()->put($this->cartSessionKey($business_id), $cart);

        return redirect()->route('ecommerce.cart', [$business_id])
            ->with('status', ['success' => 1, 'msg' => 'Los productos de la cotización se agregaron al carrito. Revisa cantidades y disponibilidad antes de confirmar.']);
    }

    public function orderSuccess($business_id, $order_number)
    {
        [$business, $location, $settings] = $this->resolveStorefront($business_id);

        $customer = $this->currentCustomerContact($business);
        if (empty($customer)) {
            return $this->redirectCustomerToLogin(request(), $business, $location, 'Inicia sesión para revisar este pedido.', 'account');
        }

        $order = EcommerceOrder::where('business_id', $business->id)
            ->where('contact_id', $customer->id)
            ->where('order_number', $order_number)
            ->with(['location', 'contact'])
            ->firstOrFail();

        $allowOverselling = $this->ecommerceUtil->allowsOverselling($business);
        $automation = $this->buildAutomationMeta((int) $business->id, $settings, $allowOverselling);
        $cart = [];

        $paymentMethods = $this->ecommerceUtil->availablePaymentMethods($settings);
        $paymentMethodInfo = $paymentMethods[$order->payment_method] ?? null;

        $frontendData = array_merge(
            $this->buildCommonFrontendPayload($business, $location, $settings, $automation, $cart, 'order-success'),
            [
                'order' => [
                    'orderNumber' => $order->order_number,
                    'status' => $order->status,
                    'statusLabel' => $order->status_label,
                    'paymentStatus' => $order->payment_status,
                    'paymentStatusLabel' => $order->payment_status_label,
                    'paymentMethod' => $order->payment_method,
                    'paymentMethodLabel' => $order->payment_method_label ?? 'A coordinar',
                    'paymentReference' => $order->payment_reference,
                    'customerName' => $order->customer_name,
                    'customerEmail' => $order->customer_email,
                    'customerPhone' => $order->customer_phone,
                    'customerAddress' => $order->customer_address,
                    'notes' => $order->notes,
                    'subtotal' => (float) $order->subtotal,
                    'total' => (float) $order->total,
                    'items' => $order->items ?? [],
                    'placedAt' => optional($order->placed_at)->format('d/m/Y H:i'),
                    'reservationExpiresAt' => optional($order->reservation_expires_at)->format('d/m/Y H:i'),
                    'paymentSubmittedAt' => optional($order->payment_submitted_at)->format('d/m/Y H:i'),
                    'paymentRejectionReason' => $order->payment_rejection_reason,
                ],
                'paymentMethodInfo' => $paymentMethodInfo,
                'paymentProofAction' => route('ecommerce.order.payment-proof.store', [$business->id, $order->order_number]),
                'paymentProofDownloadUrl' => ! empty($order->payment_proof_path)
                    ? route('ecommerce.order.payment-proof.download', [$business->id, $order->order_number])
                    : null,
            ]
        );

        return view('ecommerce::storefront.orders.success', [
            'pageTitle' => 'Pedido '.$order->order_number.' | '.$business->name,
            'frontendData' => $frontendData,
            'order' => $order,
        ]);
    }

    public function uploadPaymentProof(Request $request, $business_id, $order_number)
    {
        [$business, $location] = $this->resolveStorefront($business_id);
        $customer = $this->currentCustomerContact($business);
        abort_if(empty($customer), 401);

        $order = EcommerceOrder::where('business_id', $business->id)
            ->where('contact_id', $customer->id)
            ->where('order_number', $order_number)
            ->firstOrFail();

        $validated = $request->validate([
            'payment_reference' => 'nullable|string|max:100',
            'payment_proof' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        if (! in_array($order->status, ['pending_payment', 'payment_rejected'], true)) {
            throw ValidationException::withMessages(['payment_proof' => 'Este pedido no admite un nuevo comprobante.']);
        }

        if ($order->reservations()->where('status', 'active')->doesntExist()) {
            throw ValidationException::withMessages(['payment_proof' => 'La reserva venció. Vuelve a crear el pedido desde el carrito.']);
        }

        $file = $request->file('payment_proof');
        $extension = strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs(
            'ecommerce/payment-proofs/'.$business->id.'/'.$order->id,
            Str::uuid().'.'.$extension,
            'private'
        );

        $oldPath = $order->payment_proof_path;
        try {
            DB::transaction(function () use ($order, $validated, $file, $path) {
                $expiresAt = now()->addHours(24);
                $order->payment_proof_path = $path;
                $order->payment_proof_original_name = mb_substr($file->getClientOriginalName(), 0, 255);
                $order->payment_proof_mime = $file->getMimeType();
                $order->payment_proof_size = $file->getSize();
                $order->payment_reference = $validated['payment_reference'] ?? $order->payment_reference;
                $order->payment_submitted_at = now();
                $order->payment_status = 'pending';
                $order->payment_rejection_reason = null;
                $order->reservation_expires_at = $expiresAt;
                $order->status = 'payment_review';
                $order->save();

                $order->reservations()->where('status', 'active')->update([
                    'expires_at' => $expiresAt,
                    'updated_at' => now(),
                ]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('private')->delete($path);
            throw $exception;
        }

        if ($oldPath && $oldPath !== $path) {
            Storage::disk($this->paymentProofDisk($oldPath))->delete($oldPath);
        }

        $this->ecommerceNotifications->orderEvent($order->fresh(), 'payment_proof');

        return redirect()->route('ecommerce.order.success', [$business->id, $order->order_number])
            ->with('status', ['success' => 1, 'msg' => 'Comprobante recibido. Lo revisaremos antes de confirmar la venta.']);
    }

    public function downloadPaymentProof($business_id, $order_number)
    {
        [$business, $location] = $this->resolveStorefront($business_id);
        $customer = $this->currentCustomerContact($business);
        abort_if(empty($customer), 401);

        $order = EcommerceOrder::where('business_id', $business->id)
            ->where('contact_id', $customer->id)
            ->where('order_number', $order_number)
            ->firstOrFail();
        $disk = $this->paymentProofDisk($order->payment_proof_path);
        abort_if(empty($order->payment_proof_path) || ! Storage::disk($disk)->exists($order->payment_proof_path), 404);

        return Storage::disk($disk)->download($order->payment_proof_path, $order->payment_proof_original_name);
    }

    public function forgotPasswordPage(Request $request, $business_id)
    {
        [$business, $location, $settings] = $this->resolveStorefront($business_id);
        $currentCustomer = $this->currentCustomerContact($business);

        if (! empty($currentCustomer)) {
            return redirect()->route('ecommerce.storefront.account', [$business_id]);
        }

        $allowOverselling = $this->ecommerceUtil->allowsOverselling($business);
        $automation = $this->buildAutomationMeta((int) $business->id, $settings, $allowOverselling);
        $cart = $this->getCart($business_id);

        $frontendData = array_merge(
            $this->buildCommonFrontendPayload($business, $location, $settings, $automation, $cart, 'forgot-password'),
            [
                'accountView' => [
                    'submitUrl' => route('ecommerce.storefront.password.email', [$business->id]),
                ],
            ]
        );

        return view('ecommerce::storefront.auth.forgot-password', [
            'pageTitle' => 'Recuperar contraseña | '.$business->name,
            'frontendData' => $frontendData,
        ]);
    }

    private function paymentProofDisk(?string $path): string
    {
        if (! empty($path) && Storage::disk('private')->exists($path)) {
            return 'private';
        }

        return 'local';
    }

    public function sendResetLink(Request $request, $business_id)
    {
        [$business, $location] = $this->resolveStorefront($business_id);

        $validated = $request->validate([
            'email' => 'required|email|max:255',
        ]);

        $email = mb_strtolower(trim((string) $validated['email']));
        $contact = Contact::where('business_id', $business->id)
            ->whereIn('type', ['customer', 'both'])
            ->where('email', $email)
            ->where('contact_status', 'active')
            ->where('allow_login', 1)
            ->first();

        if (! empty($contact) && $this->ecommerceNotifications->smtpIsReady($business)) {
            $plainToken = Str::random(64);
            $resetKey = $this->customerResetKey((int) $business->id, $email);
            DB::table('password_resets_contacts')->updateOrInsert(
                ['email' => $resetKey],
                ['token' => Hash::make($plainToken), 'created_at' => now()]
            );

            $resetUrl = route('ecommerce.storefront.password.reset', [
                $business->id,
                $plainToken,
                'email' => $email,
            ]);

            try {
                $this->notificationUtil->configureEmail(['email_settings' => $business->email_settings]);
                \Illuminate\Support\Facades\Mail::raw(
                    "Hola {$contact->name},\n\nRecibimos una solicitud para restablecer tu contraseña en {$business->name}. El enlace vence en 60 minutos:\n\n{$resetUrl}\n\nSi no realizaste esta solicitud, ignora este mensaje.",
                    function ($message) use ($contact, $business) {
                        $message->to($contact->email)
                            ->subject("Restablecer contraseña - {$business->name}");
                    }
                );
            } catch (\Throwable $e) {
                DB::table('password_resets_contacts')->where('email', $resetKey)->delete();
                Log::warning('No se pudo enviar el enlace de recuperación.', [
                    'business_id' => $business->id,
                    'contact_id' => $contact->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return redirect()
            ->route('ecommerce.storefront.password.request', [$business->id])
            ->with('status', [
                'success' => 1,
                'msg' => 'Si el correo corresponde a una cuenta activa, recibirás un enlace válido por 60 minutos.',
            ]);
    }

    public function resetPasswordPage(Request $request, $business_id, $token)
    {
        [$business, $location, $settings] = $this->resolveStorefront($business_id);
        $email = mb_strtolower(trim((string) $request->query('email')));
        abort_unless($this->validCustomerResetToken((int) $business->id, $email, (string) $token), 404);

        $automation = $this->buildAutomationMeta(
            (int) $business->id,
            $settings,
            $this->ecommerceUtil->allowsOverselling($business)
        );
        $frontendData = array_merge(
            $this->buildCommonFrontendPayload($business, $location, $settings, $automation, $this->getCart($business_id), 'reset-password'),
            ['accountView' => ['submitUrl' => route('ecommerce.storefront.password.update', [$business->id])]]
        );

        return view('ecommerce::storefront.auth.reset-password', compact('frontendData', 'email', 'token'))
            ->with('pageTitle', 'Restablecer contraseña | '.$business->name);
    }

    public function resetPassword(Request $request, $business_id)
    {
        [$business, $location] = $this->resolveStorefront($business_id);
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'token' => ['required', 'string', 'size:64'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);
        $email = mb_strtolower(trim((string) $validated['email']));

        if (! $this->validCustomerResetToken((int) $business->id, $email, (string) $validated['token'])) {
            throw ValidationException::withMessages(['email' => 'El enlace es inválido o ha vencido. Solicita uno nuevo.']);
        }

        $contact = Contact::where('business_id', $business->id)
            ->whereIn('type', ['customer', 'both'])
            ->where('contact_status', 'active')
            ->where('allow_login', 1)
            ->where('email', $email)
            ->firstOrFail();

        $resetKey = $this->customerResetKey((int) $business->id, $email);
        DB::transaction(function () use ($contact, $resetKey, $validated) {
            $contact->forceFill([
                'password' => Hash::make((string) $validated['password']),
                'remember_token' => Str::random(60),
            ])->save();
            DB::table('password_resets_contacts')->where('email', $resetKey)->delete();
        });

        Auth::guard('customer')->login($contact);
        $request->session()->regenerate();

        return redirect()->route('ecommerce.storefront.account', [$business->id])
            ->with('status', ['success' => 1, 'msg' => 'Tu contraseña fue actualizada correctamente.']);
    }

    private function validCustomerResetToken(int $businessId, string $email, string $plainToken): bool
    {
        if ($email === '' || strlen($plainToken) !== 64) {
            return false;
        }

        $reset = DB::table('password_resets_contacts')
            ->where('email', $this->customerResetKey($businessId, $email))
            ->where('created_at', '>=', now()->subMinutes(60))
            ->first();

        return ! empty($reset) && Hash::check($plainToken, (string) $reset->token);
    }

    private function customerResetKey(int $businessId, string $email): string
    {
        return hash('sha256', $businessId.'|'.mb_strtolower(trim($email)));
    }

    /**
     * Resuelve la tienda única de la empresa.
     * Devuelve la sucursal principal como contexto (dirección, cotizaciones) y
     * guarda las sucursales habilitadas, que son las que aportan catálogo y stock.
     */
    private function resolveStorefront($business_id)
    {
        $business = Business::with('currency')->findOrFail($business_id);
        $settings = $this->ecommerceUtil->getSettings((int) $business_id);

        abort_unless($this->ecommerceUtil->isStoreEnabled($settings), 404);

        $this->storefrontLocationIds = $this->ecommerceUtil->storefrontLocationIds((int) $business->id, $settings);
        $location = $this->ecommerceUtil->primaryStorefrontLocation((int) $business->id, $settings);

        abort_if(empty($location) || empty($this->storefrontLocationIds), 404);

        return [$business, $location, $settings];
    }

    private function baseProductQuery($business_id)
    {
        $locationIds = $this->storefrontLocationIds;

        return Product::where('business_id', $business_id)
            ->active()
            ->ProductForSales()
            ->whereHas('product_locations', function ($query) use ($locationIds) {
                $query->whereIn('product_locations.location_id', $locationIds);
            })
            ->with([
                'category',
                'variations' => function ($query) use ($locationIds) {
                    $query->orderBy('id')
                        ->with('product_variation')
                        ->with([
                            'variation_location_details' => function ($detailsQuery) use ($locationIds) {
                                $detailsQuery->whereIn('location_id', $locationIds);
                            },
                        ]);
                },
            ]);
    }

    private function findVariation($business_id, int $variation_id)
    {
        $locationIds = $this->storefrontLocationIds;

        return Variation::where('id', $variation_id)
            ->whereHas('product', function ($query) use ($business_id, $locationIds) {
                $query->where('business_id', $business_id)
                    ->active()
                    ->ProductForSales()
                    ->whereHas('product_locations', function ($locationQuery) use ($locationIds) {
                        $locationQuery->whereIn('product_locations.location_id', $locationIds);
                    });
            })
            ->with('product.category')
            ->with([
                'variation_location_details' => function ($query) use ($locationIds) {
                    $query->whereIn('location_id', $locationIds);
                },
            ])
            ->firstOrFail();
    }

    private function ensureStockAvailable(Business $business, Variation $variation, int $requestedQuantity): void
    {
        $allowOverselling = $this->ecommerceUtil->allowsOverselling($business);

        if ($allowOverselling || empty($variation->product->enable_stock)) {
            return;
        }

        $availableQuantity = $this->availableQuantityForVariation($variation);

        if ($requestedQuantity > $availableQuantity) {
            throw ValidationException::withMessages([
                'quantity' => __('ecommerce::lang.insufficient_stock', [
                    'available' => number_format($availableQuantity, 2, '.', ''),
                ]),
            ]);
        }
    }

    /**
     * Stock disponible de la variación sumando todas las sucursales habilitadas,
     * descontando en cada una lo reservado por pedidos web activos.
     */
    private function availableQuantityForVariation(Variation $variation): float
    {
        if (! $variation->relationLoaded('variation_location_details')) {
            $variation->load(['variation_location_details' => function ($query) {
                $query->whereIn('location_id', $this->storefrontLocationIds);
            }]);
        }

        $reserved = $this->reservedMap()[(int) $variation->id] ?? [];
        $available = 0.0;

        foreach ($variation->variation_location_details->groupBy('location_id') as $locationId => $details) {
            if (! in_array((int) $locationId, $this->storefrontLocationIds, true)) {
                continue;
            }

            $available += max(0, (float) $details->sum('qty_available') - (float) ($reserved[(int) $locationId] ?? 0));
        }

        return $available;
    }

    private function reservedMap(): array
    {
        if ($this->reservedMap === null) {
            $businessId = (int) request()->route('business_id');
            $this->reservedMap = $this->orderWorkflow->reservedQuantityMap($businessId);
        }

        return $this->reservedMap;
    }

    /**
     * Rangos de precio "redondos" según los precios de los productos (hasta 4 rangos).
     * Cada rango: ['value' => 'min-max', 'label' => 'S/50 – S/100'].
     */
    private function buildPriceRanges(array $prices): array
    {
        $prices = array_values(array_filter($prices, fn ($price) => $price > 0));
        sort($prices);
        if (count($prices) < 2 || end($prices) <= $prices[0]) {
            return [];
        }

        $nice = function (float $value): float {
            $step = $value >= 1000 ? 100 : ($value >= 100 ? 50 : 10);

            return max($step, round($value / $step) * $step);
        };

        $cuts = [];
        foreach ([0.25, 0.5, 0.75] as $quantile) {
            $cut = $nice($prices[(int) floor($quantile * (count($prices) - 1))]);
            if ($cut > $prices[0] && $cut < end($prices) && ! in_array($cut, $cuts, true)) {
                $cuts[] = $cut;
            }
        }
        if (empty($cuts)) {
            return [];
        }

        $symbol = optional(Business::with('currency')->find(request()->route('business_id'))?->currency)->symbol ?: 'S/';
        $fmt = fn ($n) => $symbol.number_format($n, 0, '.', ',');
        $ranges = [['value' => '-'.$cuts[0], 'label' => 'Hasta '.$fmt($cuts[0])]];
        for ($i = 1; $i < count($cuts); $i++) {
            $ranges[] = ['value' => $cuts[$i - 1].'-'.$cuts[$i], 'label' => $fmt($cuts[$i - 1]).' – '.$fmt($cuts[$i])];
        }
        $ranges[] = ['value' => end($cuts).'-', 'label' => 'Más de '.$fmt(end($cuts))];

        return $ranges;
    }

    /**
     * Dirección de la sucursal para la tienda: "Referencia, Ciudad, Departamento, País, CP",
     * sin campos vacíos y sin valores que no son dirección (p. ej. un correo en Referencia).
     */
    private function storefrontAddress($location): string
    {
        $parts = collect([$location->landmark, $location->city, $location->state, $location->country, $location->zip_code])
            ->map(fn ($part) => trim(preg_replace('/\s+/', ' ', strip_tags((string) $part))))
            ->filter(fn ($part) => $part !== '' && ! str_contains($part, '@'))
            ->unique()
            ->values();

        return $parts->isNotEmpty() ? $parts->implode(', ') : (string) $location->name;
    }

    private function productHasAvailableStock(Product $product, bool $allowOverselling = false): bool
    {
        if ($allowOverselling || empty($product->enable_stock)) {
            return true;
        }

        foreach ($product->variations as $variation) {
            if ($this->availableQuantityForVariation($variation) > 0) {
                return true;
            }
        }

        return false;
    }

    private function syncAuthenticatedCustomerContact(Contact $contact, array $validated): Contact
    {
        $contact->name = $validated['customer_name'];
        $contact->email = $validated['customer_email'] ?? $contact->email;
        $contact->mobile = $validated['customer_phone'];
        $contact->address_line_1 = $validated['customer_address'];
        $contact->shipping_address = $validated['customer_address'];
        $contact->contact_status = 'active';
        $contact->save();

        return $contact;
    }

    private function buildSellLines(int $businessId, array $cart): array
    {
        $variationIds = collect($cart)->pluck('variation_id')->map(function ($variationId) {
            return (int) $variationId;
        })->values()->all();

        $variations = Variation::whereIn('id', $variationIds)
            ->with([
                'product' => function ($query) use ($businessId) {
                    $query->where('business_id', $businessId);
                },
            ])
            ->get()
            ->keyBy('id');

        $sellLines = [];

        foreach ($cart as $item) {
            $variation = $variations->get((int) $item['variation_id']);

            if (empty($variation) || empty($variation->product)) {
                throw ValidationException::withMessages([
                    'variation_id' => __('messages.something_went_wrong'),
                ]);
            }

            $sellLine = [
                'product_id' => $variation->product->id,
                'unit_price_before_discount' => (float) $variation->sell_price_inc_tax,
                'unit_price' => (float) $variation->sell_price_inc_tax,
                'unit_price_inc_tax' => (float) $variation->sell_price_inc_tax,
                'variation_id' => $variation->id,
                'quantity' => (int) $item['quantity'],
                'item_tax' => 0,
                'enable_stock' => (int) $variation->product->enable_stock,
                'tax_id' => null,
                'product_type' => $variation->product->type,
            ];

            if ($variation->product->type === 'combo') {
                $sellLine['combo'] = ! empty($variation->combo_variations)
                    ? (is_array($variation->combo_variations) ? $variation->combo_variations : (json_decode($variation->combo_variations, true) ?: []))
                    : [];
            }

            $sellLines[] = $sellLine;
        }

        return $sellLines;
    }

    // Carrito único por empresa (tienda única). Sin el session id en la clave:
    // regenerate() en login/register cambiaba el id, dejando el carrito huérfano.
    private function cartSessionKey($business_id)
    {
        return "ecommerce.cart.{$business_id}";
    }

    private function getCart($business_id)
    {
        return session()->get($this->cartSessionKey($business_id), []);
    }

    private function getCartCount(array $cart)
    {
        return array_sum(array_column($cart, 'quantity'));
    }

    private function calculateSummary(array $cart)
    {
        $subtotal = collect($cart)->sum('line_total');

        return [
            'subtotal' => round((float) $subtotal, 2),
            'total' => round((float) $subtotal, 2),
        ];
    }

    private function buildJsonCartState(Business $business, BusinessLocation $location, array $settings, array $cart): array
    {
        $summary = $this->calculateSummary($cart);
        $freeShippingThreshold = (float) ($settings['free_shipping_threshold'] ?? 5000);

        return [
            'cartItems' => collect($cart)->values()->map(function ($item) use ($business, $location) {
                return $this->serializeCartItem($item, $business, $location);
            })->all(),
            'summary' => [
                'subtotal' => (float) $summary['subtotal'],
                'total' => (float) $summary['total'],
                'cartCount' => $this->getCartCount($cart),
                'freeShippingThreshold' => $freeShippingThreshold,
                'remainingForFreeShipping' => max(0, $freeShippingThreshold - (float) $summary['total']),
            ],
            'navigation' => [
                'cartCount' => $this->getCartCount($cart),
            ],
            'checkout' => [
                'action' => route('ecommerce.checkout', [$business->id]),
            ],
        ];
    }

    private function buildHomeFrontendPayload(
        Request $request,
        Business $business,
        BusinessLocation $location,
        array $settings,
        array $automation,
        \Illuminate\Support\Collection $products,
        \Illuminate\Support\Collection $categories,
        bool $allowOverselling,
        array $cart
    ): array {
        $featuredProducts = $products->take(4)->values();
        $heroProducts = $products->take(3)->values();
        $categoryIcons = ['Factory', 'Cog', 'Droplets', 'Eye', 'Fan', 'Package'];
        $index = 0;
        $categoryCards = $categories->map(function ($name, $categoryId) use ($business, $location, $categoryIcons, &$index) {
            $index++;

            return [
                'id' => (int) $categoryId,
                'code' => str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                'name' => $name,
                'description' => 'Variedad de opciones y soluciones disponibles en nuestra línea de '.$name.'.',
                'icon' => $categoryIcons[($index - 1) % count($categoryIcons)],
                'url' => route('ecommerce.storefront', [$business->id]).'?'.http_build_query(['category_id' => $categoryId]),
            ];
        })->values()->all();
        $catalogProducts = $products->map(function ($product) use ($allowOverselling, $business, $location) {
            return $this->serializeProductCard($product, $allowOverselling, $business, $location);
        })->values()->all();

        $inStockCount = $products->filter(function ($product) use ($allowOverselling) {
            return $this->productHasAvailableStock($product, $allowOverselling);
        })->count();
        $availabilityPct = $products->count() > 0
            ? (int) round(($inStockCount / $products->count()) * 100)
            : 0;

        return array_merge(
            $this->buildCommonFrontendPayload($business, $location, $settings, $automation, $cart, 'home'),
            [
                'stats' => [
                    ['value' => (string) $products->count(), 'label' => 'Productos', 'icon' => 'package'],
                    ['value' => (string) $categories->count(), 'label' => 'Categorías', 'icon' => 'grid'],
                    ['value' => $availabilityPct.'%', 'label' => 'Disponibilidad', 'icon' => 'zap'],
                ],
                'hero' => [
                    'title' => $settings['hero_title'] ?: ($business->name.' — Tienda Oficial Online'),
                    'subtitle' => $settings['hero_subtitle']
                        ?: 'Compra online con stock en tiempo real, envíos rápidos a domicilio, garantía oficial y múltiples medios de pago.',
                    'terminalLines' => [
                        'Tienda online activa con pedidos y compras directas',
                        'Atención comercial, servicios y soporte directo integrados',
                        ! empty($automation['support_enabled']) || ! empty($automation['vision_enabled'])
                            ? 'Asistencia inteligente lista para orientar tu compra'
                            : 'Plataforma digital rápida, segura y disponible 24/7',
                    ],
                ],

                'benefits' => [
                    ['icon' => 'ShieldCheck', 'title' => 'Garantía y Confianza', 'description' => 'Productos y servicios de alta calidad respaldados con total garantía comercial.'],
                    ['icon' => 'Headset', 'title' => 'Atención Personalizada', 'description' => 'Asesoría y acompañamiento directo para resolver dudas y coordinar pedidos.'],
                    ['icon' => 'Truck', 'title' => 'Envíos y Despacho', 'description' => 'Logística eficiente y coordinación de entregas a nivel local y nacional.'],
                    ['icon' => 'CreditCard', 'title' => 'Pagos Seguros', 'description' => 'Múltiples métodos de pago con confirmación rápida y comprobantes digitales.'],
                    ['icon' => 'Clock', 'title' => 'Disponibilidad Inmediata', 'description' => 'Stock actualizado en tiempo real y respuesta ágil a tus requerimientos.'],
                ],
                'heroBanners' => collect($settings['hero_banners'] ?? [])->map(fn ($banner) => [
                    'url' => asset($banner['image']),
                    'link' => $banner['link'] ?? null,
                    'alt' => $banner['alt'] ?: $business->name,
                ])->values()->all(),
                'heroProducts' => $heroProducts->map(function ($product) use ($allowOverselling, $business, $location) {
                    return $this->serializeProductCard($product, $allowOverselling, $business, $location);
                })->values()->all(),
                'categories' => $categoryCards,
                'featuredProducts' => $featuredProducts->map(function ($product) use ($allowOverselling, $business, $location) {
                    return $this->serializeProductCard($product, $allowOverselling, $business, $location);
                })->values()->all(),
                'services' => [
                    [
                        'id' => '01',
                        'icon' => 'Store',
                        'title' => 'Venta Directa y Envíos',
                        'description' => 'Amplia selección de productos y artículos seleccionados para entrega inmediata a domicilio o recojo en tienda.',
                        'features' => [
                            'Productos de calidad garantizada',
                            'Precios competitivos y transparentes',
                            'Variedad de opciones y modelos',
                        ],
                    ],
                    [
                        'id' => '02',
                        'icon' => 'ClipboardList',
                        'title' => 'Pedidos Especiales y Mayoristas',
                        'description' => 'Preparamos presupuestos personalizados según el volumen, especificaciones o requerimientos de tu proyecto.',
                        'features' => [
                            'Atención a clientes y empresas',
                            'Presupuestos rápidos y detallados',
                            'Opciones según tu presupuesto y zona',
                        ],
                    ],
                    [
                        'id' => '03',
                        'icon' => 'Headphones',
                        'title' => 'Soporte y Asesoría Continua',
                        'description' => 'Acompañamiento post-venta y soporte continuo para asegurar la satisfacción total en cada compra.',
                        'features' => [
                            'Orientación técnica y comercial',
                            'Seguimiento oportuno de pedidos',
                            'Respaldo y garantía de satisfacción',
                        ],
                    ],
                ],
                'aiCards' => array_values(array_filter([
                    ! empty($automation['vision_enabled']) ? [
                        'icon' => 'Eye',
                        'theme' => 'gold',
                        'title' => 'Búsqueda e identificación visual',
                        'description' => 'Sube una fotografía de lo que necesitas y nuestro sistema te orientará para encontrar el producto o repuesto exacto.',
                        'steps' => [
                            'Carga una foto de tu producto o requerimiento',
                            'Análisis inteligente para identificar compatibilidad',
                            'Recomendación inmediata en nuestra tienda online',
                        ],
                    ] : null,
                    ! empty($automation['support_enabled']) ? [
                        'icon' => 'MessageSquare',
                        'theme' => 'blue',
                        'title' => 'Asistencia y soporte en línea',
                        'description' => 'Nuestro asistente virtual responde dudas, informa disponibilidad y te guía en cotizaciones y pedidos.',
                        'steps' => [
                            'Respuestas instantáneas 24/7',
                            'Guía paso a paso para tu compra',
                            'Atención fluida y sin complicaciones',
                        ],
                    ] : null,
                ])),

                'filters' => [
                    'query' => trim((string) $request->input('q', '')),
                    'categoryId' => $request->filled('category_id') ? (int) $request->input('category_id') : null,
                ],
                'catalog' => [
                    'products' => $catalogProducts,
                    'categories' => $categoryCards,
                    'filters' => [
                        'query' => trim((string) $request->input('q', '')),
                        'categoryId' => $request->filled('category_id') ? (int) $request->input('category_id') : null,
                    ],
                ],
            ]
        );
    }

    private function buildProductFrontendPayload(
        Business $business,
        BusinessLocation $location,
        array $settings,
        array $automation,
        Product $product,
        bool $allowOverselling,
        array $cart
    ): array {
        $relatedProducts = $this->baseProductQuery($business->id)
            ->where('products.id', '!=', $product->id)
            ->when(! empty($product->category_id), function ($query) use ($product) {
                $query->where('products.category_id', $product->category_id);
            })
            ->limit(3)
            ->get();

        return array_merge(
            $this->buildCommonFrontendPayload($business, $location, $settings, $automation, $cart, 'product'),
            [
                'product' => $this->serializeProductDetail($product, $allowOverselling, $business, $location),
                'relatedProducts' => $relatedProducts->map(function ($relatedProduct) use ($allowOverselling, $business, $location) {
                    return $this->serializeProductCard($relatedProduct, $allowOverselling, $business, $location);
                })->values()->all(),
            ]
        );
    }

    private function buildCartFrontendPayload(
        Business $business,
        BusinessLocation $location,
        array $settings,
        array $automation,
        array $cart,
        array $summary
    ): array {
        $freeShippingThreshold = (float) ($settings['free_shipping_threshold'] ?? 5000);
        $currentCustomer = $this->currentCustomerContact($business);

        return array_merge(
            $this->buildCommonFrontendPayload($business, $location, $settings, $automation, $cart, 'cart'),
            [
                'cartItems' => collect($cart)->values()->map(function ($item) use ($business, $location) {
                    return $this->serializeCartItem($item, $business, $location);
                })->all(),
                'summary' => [
                    'subtotal' => (float) $summary['subtotal'],
                    'total' => (float) $summary['total'],
                    'cartCount' => $this->getCartCount($cart),
                    'freeShippingThreshold' => $freeShippingThreshold,
                    'remainingForFreeShipping' => max(0, $freeShippingThreshold - (float) $summary['total']),
                ],
                'checkout' => [
                    'action' => route('ecommerce.checkout', [$business->id]),
                    'quotationAction' => route('ecommerce.quote.request', [$business->id]),
                    'requiresAccount' => empty($currentCustomer),
                    'fields' => [
                        'customer_name' => old('customer_name', optional($currentCustomer)->name),
                        'customer_email' => old('customer_email', optional($currentCustomer)->email),
                        'customer_phone' => old('customer_phone', optional($currentCustomer)->mobile),
                        'customer_address' => old('customer_address', optional($currentCustomer)->shipping_address ?: optional($currentCustomer)->address_line_1),
                        'notes' => old('notes'),
                        'payment_method' => old('payment_method'),
                        'payment_reference' => old('payment_reference'),
                    ],
                    'paymentMethods' => $this->ecommerceUtil->availablePaymentMethods($settings),
                    'paymentInstructions' => $settings['payment_instructions'] ?? null,
                ],
            ]
        );
    }

    private function buildCommonFrontendPayload(
        Business $business,
        BusinessLocation $location,
        array $settings,
        array $automation,
        array $cart,
        string $pageType
    ): array {
        $storefrontUrl = route('ecommerce.storefront', [$business->id]);
        $catalogUrl = route('ecommerce.storefront.catalog', [$business->id]);
        $navigationCategories = Category::where('business_id', $business->id)
            ->where('category_type', 'product')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->map(function ($name, $id) use ($catalogUrl) {
                return [
                    'name' => $name,
                    'url' => $catalogUrl.'?category_id='.$id,
                ];
            })
            ->values()
            ->all();
        $footerCategories = array_slice($navigationCategories, 0, 5);
        $cartUrl = route('ecommerce.cart', [$business->id]);
        $accountUrl = route('ecommerce.storefront.account', [$business->id]);
        $currentCustomer = $this->currentCustomerContact($business);
        $whatsAppNumber = ! empty($settings['whatsapp_number']) ? preg_replace('/[^0-9]/', '', (string) $settings['whatsapp_number']) : null;
        $contactPhone = $settings['contact_phone'] ?? null;
        $contactPhoneUrl = ! empty($contactPhone)
            ? 'tel:'.preg_replace('/[^0-9+]/', '', (string) $contactPhone)
            : null;
        $status = session('status');

        return [
            'pageType' => $pageType,
            'csrfToken' => csrf_token(),
            'flash' => ! empty($status['msg']) ? [
                'success' => ! empty($status['success']),
                'message' => (string) $status['msg'],
            ] : null,
            'currency' => [
                'code' => optional($business->currency)->code ?: 'USD',
                'symbol' => optional($business->currency)->symbol ?: '$',
                'precision' => 2,
            ],
            'business' => [
                'name' => $business->name,
                'logo' => ! empty($business->logo) ? asset('uploads/business_logos/'.$business->logo) : null,
                'locationName' => $location->name,
                'subtitle' => ! empty($settings['store_tagline']) ? $settings['store_tagline'] : __('ecommerce::lang.brand_description'),
                'address' => $this->storefrontAddress($location),
                'contactPhone' => $contactPhone,
                'contactPhoneUrl' => $contactPhoneUrl,
                'contactEmail' => $settings['contact_email'] ?? null,
                'hours' => $settings['store_hours'] ?? null,
                // Solo los medios que el checkout acepta de verdad (sin "coordinar con el vendedor").
                'paymentMethods' => collect($this->ecommerceUtil->availablePaymentMethods($settings))
                    ->except('coordinate')
                    ->pluck('label')
                    ->values()
                    ->all(),
                'whatsAppUrl' => ! empty($whatsAppNumber) ? 'https://wa.me/'.$whatsAppNumber : null,
                'whatsAppLabel' => $settings['whatsapp_number'] ?? null,
                'facebookUrl' => ! empty($settings['facebook_url']) ? $settings['facebook_url'] : null,
            ],
            'navigation' => [
                'homeUrl' => $storefrontUrl,
                'catalogUrl' => $catalogUrl,
                'automationUrl' => $storefrontUrl.'#automatizacion',
                'contactUrl' => $storefrontUrl.'#contacto',
                'cartUrl' => $cartUrl,
                'accountUrl' => $accountUrl,
                'loginUrl' => $this->customerEntryUrl($business, $location, 'login', 'account'),
                'registerUrl' => $this->customerEntryUrl($business, $location, 'register', 'account'),
                'cartCount' => $this->getCartCount($cart),
            ],
            'customer' => [
                'authenticated' => ! empty($currentCustomer),
                'name' => optional($currentCustomer)->name,
                'email' => optional($currentCustomer)->email,
                'phone' => optional($currentCustomer)->mobile,
                'address' => optional($currentCustomer)->shipping_address ?: optional($currentCustomer)->address_line_1,
                'accountUrl' => $accountUrl,
                'historyUrl' => $accountUrl,
                'loginUrl' => $this->customerEntryUrl($business, $location, 'login', 'account'),
                'registerUrl' => $this->customerEntryUrl($business, $location, 'register', 'account'),
                'cartLoginUrl' => $this->customerEntryUrl($business, $location, 'login', 'cart'),
                'cartRegisterUrl' => $this->customerEntryUrl($business, $location, 'register', 'cart'),
                'logoutUrl' => route('ecommerce.storefront.logout', [$business->id]),
            ],
            'automation' => [
                'aiInstalled' => ! empty($automation['ai_installed']),
                'supportEnabled' => ! empty($automation['support_enabled']),
                'visionEnabled' => ! empty($automation['vision_enabled']),
                'autonomyScore' => (int) ($automation['autonomy_score'] ?? 0),
                'activeModules' => (int) ($automation['active_modules'] ?? 0),
            ],
            'ai' => [
                'installed' => ! empty($automation['ai_installed']),
                'supportEnabled' => ! empty($automation['support_enabled']),
                'visionEnabled' => ! empty($automation['vision_enabled']),
                'supportUrl' => null,
                'visionUrl' => null,
            ],
            'footerCategories' => $footerCategories,
            'navigationCategories' => $navigationCategories,
            'storeSettings' => [
                'enableFreeShippingBar' => ! empty($settings['enable_free_shipping_bar']),
                'freeShippingThreshold' => (float) ($settings['free_shipping_threshold'] ?? 5000),
                'enableWhatsappBuyButton' => ! empty($settings['enable_whatsapp_buy_button']),
                'enableCatalogSorting' => ! empty($settings['enable_catalog_sorting']),
                'enableHeroSlider' => ! empty($settings['enable_hero_slider']),
                'enableOrderWhatsappNotify' => ! empty($settings['enable_order_whatsapp_notify']),
            ],
        ];
    }

    private function currentCustomerContact(Business $business): ?Contact
    {
        $contactId = Auth::guard('customer')->id();

        if (empty($contactId)) {
            return null;
        }

        return Contact::where('id', $contactId)
            ->where('business_id', $business->id)
            ->whereIn('type', ['customer', 'both'])
            ->where('contact_status', 'active')
            ->first();
    }

    private function registerCustomerContact(Business $business, array $validated): Contact
    {
        $contactByEmail = Contact::where('business_id', $business->id)
            ->whereIn('type', ['customer', 'both'])
            ->where('email', trim((string) $validated['customer_email']))
            ->first();

        $contactByPhone = Contact::where('business_id', $business->id)
            ->whereIn('type', ['customer', 'both'])
            ->where('mobile', trim((string) $validated['customer_phone']))
            ->first();

        if (! empty($contactByEmail) && ! empty($contactByPhone) && $contactByEmail->id !== $contactByPhone->id) {
            throw ValidationException::withMessages([
                'customer_email' => 'Ya existe informacion distinta asociada a ese correo o telefono. Usa otra cuenta o inicia sesion.',
            ]);
        }

        $contact = $contactByEmail ?: $contactByPhone;

        if (! empty($contact) && ! empty($contact->password)) {
            throw ValidationException::withMessages([
                'customer_email' => 'Esa cuenta ya existe. Inicia sesion para continuar.',
            ]);
        }

        if (empty($contact)) {
            $created = $this->contactUtil->createNewContact([
                'business_id' => $business->id,
                'type' => 'customer',
                'name' => $validated['customer_name'],
                'email' => trim((string) $validated['customer_email']),
                'mobile' => trim((string) $validated['customer_phone']),
                'address_line_1' => $validated['customer_address'],
                'shipping_address' => $validated['customer_address'],
                'contact_status' => 'active',
                'created_by' => $business->owner_id,
                'allow_login' => 1,
                'password' => Hash::make((string) $validated['password']),
            ]);

            return $created['data'];
        }

        if (empty($contact->contact_id)) {
            $refCount = $this->contactUtil->setAndGetReferenceCount('contacts', $business->id);
            $contact->contact_id = $this->contactUtil->generateReferenceNumber('contacts', $refCount, $business->id);
        }

        $contact->name = $validated['customer_name'];
        $contact->email = trim((string) $validated['customer_email']);
        $contact->mobile = trim((string) $validated['customer_phone']);
        $contact->address_line_1 = $validated['customer_address'];
        $contact->shipping_address = $validated['customer_address'];
        $contact->contact_status = 'active';
        $contact->allow_login = 1;
        $contact->password = Hash::make((string) $validated['password']);
        $contact->save();

        return $contact;
    }

    private function sanitizeCustomerRedirect(string $target): string
    {
        return in_array($target, ['account', 'cart', 'catalog', 'home'], true) ? $target : 'account';
    }

    private function customerRedirectUrl(Business $business, BusinessLocation $location, string $target): string
    {
        return match ($this->sanitizeCustomerRedirect($target)) {
            'cart' => route('ecommerce.cart', [$business->id]),
            'catalog' => route('ecommerce.storefront.catalog', [$business->id]),
            'home' => route('ecommerce.storefront', [$business->id]),
            default => route('ecommerce.storefront.account', [$business->id]),
        };
    }

    private function customerEntryUrl(Business $business, BusinessLocation $location, string $mode, string $redirect = 'account'): string
    {
        $routeName = $mode === 'register'
            ? 'ecommerce.storefront.register'
            : 'ecommerce.storefront.login';

        return route($routeName, [$business->id]).'?redirect='.$this->sanitizeCustomerRedirect($redirect);
    }

    private function redirectCustomerToLogin(Request $request, Business $business, BusinessLocation $location, string $message, string $redirect = 'cart')
    {
        $redirectUrl = $this->customerEntryUrl($business, $location, 'login', $redirect);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'auth_required',
                'message' => $message,
                'redirectUrl' => $redirectUrl,
            ], 401);
        }

        return redirect($redirectUrl)->with('status', [
            'success' => 0,
            'msg' => $message,
        ]);
    }

    private function serializeProductCard(
        Product $product,
        bool $allowOverselling,
        Business $business,
        BusinessLocation $location
    ): array {
        $singleVariation = $product->variations->count() === 1 ? $product->variations->first() : null;
        $minPrice = (float) $product->variations->min('sell_price_inc_tax');
        $maxPrice = (float) $product->variations->max('sell_price_inc_tax');
        $isInStock = $this->productHasAvailableStock($product, $allowOverselling);
        $singleVariationAvailableQty = ! empty($singleVariation) ? $this->availableQuantityForVariation($singleVariation) : 0;
        $canPurchaseSingleVariation = ! empty($singleVariation)
            && ($allowOverselling || empty($product->enable_stock) || $singleVariationAvailableQty > 0);

        return [
            'id' => (int) $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'url' => route('ecommerce.product.show', [$business->id, $product->id]),
            'category' => optional($product->category)->name ?: __('ecommerce::lang.all_categories'),
            'description' => \Illuminate\Support\Str::limit(trim(strip_tags((string) $product->product_description)), 120),
            'imageUrl' => ! empty($product->image_url) ? $product->image_url : $this->getDefaultProductImageUrl(),
            'priceMin' => $minPrice,
            'priceMax' => $maxPrice,
            'inStock' => $isInStock,
            'statusLabel' => $isInStock ? 'Disponible' : 'Consulta',
            'addToCart' => ! empty($singleVariation) ? [
                'action' => route('ecommerce.cart.add', [$business->id]),
                'variationId' => (int) $singleVariation->id,
                'canPurchase' => $canPurchaseSingleVariation,
            ] : null,
        ];
    }

    private function serializeProductDetail(
        Product $product,
        bool $allowOverselling,
        Business $business,
        BusinessLocation $location
    ): array {
        $isPurchasable = $this->productHasAvailableStock($product, $allowOverselling);
        $priceMin = (float) $product->variations->min('sell_price_inc_tax');
        $priceMax = (float) $product->variations->max('sell_price_inc_tax');

        return [
            'id' => (int) $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'category' => optional($product->category)->name ?: __('ecommerce::lang.all_categories'),
            'brand' => optional($product->brand)->name ?: $business->name,
            // Descripción real del producto (HTML básico y seguro); vacía si no se cargó.
            'description' => $this->productDescriptionHtml($product->product_description),
            'specs' => $this->productSpecs($product, $business),
            'warranty' => optional($product->warranty)->display_name ?? null,
            'imageUrl' => ! empty($product->image_url) ? $product->image_url : $this->getDefaultProductImageUrl(),
            'priceMin' => $priceMin,
            'priceMax' => $priceMax,
            'inStock' => $isPurchasable,
            'cartUrl' => route('ecommerce.cart', [$business->id]),
            'addToCartAction' => route('ecommerce.cart.add', [$business->id]),
            'variations' => $product->variations->map(function ($variation) use ($allowOverselling, $product) {
                $availableQty = $this->availableQuantityForVariation($variation);

                return [
                    'id' => (int) $variation->id,
                    'name' => $variation->name ?: $variation->product->name,
                    'subSku' => $variation->sub_sku,
                    'price' => (float) $variation->sell_price_inc_tax,
                    'availableQty' => $availableQty,
                    'canPurchase' => $allowOverselling || empty($product->enable_stock) || $availableQty > 0,
                ];
            })->values()->all(),
        ];
    }

    /** Descripción del producto con HTML básico (sin scripts, estilos ni atributos). */
    private function productDescriptionHtml(?string $html): ?string
    {
        $html = trim((string) $html);
        if ($html === '' || trim(strip_tags($html)) === '') {
            return null;
        }

        $html = preg_replace('#<(script|style|iframe|object|embed)[^>]*>.*?</\\1>#is', '', $html);
        $html = strip_tags($html, '<p><br><ul><ol><li><strong><b><em><i><u><h3><h4><h5><table><thead><tbody><tr><th><td>');
        $html = preg_replace('#<(\\w+)\\s[^>]*>#', '<$1>', $html); // quitar atributos (on*, style, etc.)

        return $html;
    }

    /** Especificaciones reales del producto; solo las que tienen valor. */
    private function productSpecs(Product $product, Business $business): array
    {
        $single = $product->variations->count() === 1 ? $product->variations->first() : null;
        $labels = json_decode((string) $business->custom_labels, true)['product'] ?? [];

        $specs = [
            'Marca' => optional($product->brand)->name,
            'Categoría' => trim(collect([optional($product->category)->name, optional($product->sub_category)->name])->filter()->implode(' › ')),
            'Código (SKU)' => optional($single)->sub_sku ?: $product->sku,
            'Unidad' => optional($product->unit)->actual_name,
            'Peso' => $product->weight,
            'Garantía' => optional($product->warranty)->display_name,
        ];

        for ($i = 1; $i <= 4; $i++) {
            $label = trim((string) ($labels['custom_field_'.$i] ?? ''));
            if ($label !== '') {
                $specs[$label] = $product->{'product_custom_field'.$i};
            }
        }

        return collect($specs)
            ->map(fn ($value) => is_scalar($value) ? trim(strip_tags((string) $value)) : null)
            ->filter(fn ($value) => $value !== null && $value !== '')
            ->all();
    }

    private function serializeCartItem(array $item, Business $business, BusinessLocation $location): array
    {
        return [
            'variationId' => (int) $item['variation_id'],
            'productId' => (int) $item['product_id'],
            'productName' => $item['product_name'],
            'variationName' => $item['variation_name'] ?? null,
            'category' => $item['category'] ?? null,
            'sku' => $item['sku'],
            'imageUrl' => ! empty($item['image_url']) ? $item['image_url'] : $this->getDefaultProductImageUrl(),
            'price' => (float) $item['price'],
            'quantity' => (int) $item['quantity'],
            'lineTotal' => (float) $item['line_total'],
            'productUrl' => route('ecommerce.product.show', [$business->id, $item['product_id']]),
            'updateUrl' => route('ecommerce.cart.update', [$business->id, $item['variation_id']]),
            'removeUrl' => route('ecommerce.cart.remove', [$business->id, $item['variation_id']]),
        ];
    }

    private function buildAutomationMeta(int $businessId, array $settings, bool $allowOverselling = false): array
    {
        $readiness = $this->ecommerceUtil->aiReadiness($settings);
        $aiInstalled = $this->moduleUtil->isModuleInstalled('Ai');
        $supportEnabled = $aiInstalled && ! empty($settings['ai_support_enabled']);
        $visionEnabled = $aiInstalled && ! empty($settings['ai_vision_enabled']);

        if ($aiInstalled && class_exists(\Modules\Ai\Utils\AiUtil::class)) {
            try {
                $aiUtil = app(\Modules\Ai\Utils\AiUtil::class);
                $aiSettings = $aiUtil->getSettings($businessId);
                $aiReadiness = $aiUtil->readiness($businessId, $aiSettings);

                $supportEnabled = ! empty($aiSettings['support_enabled']);
                $visionEnabled = ! empty($aiSettings['vision_enabled']);
                $readiness['score'] = (int) ($aiReadiness['score'] ?? ($readiness['score'] ?? 0));
            } catch (\Throwable $e) {
            }
        }

        // La tienda única no expone Soporte IA ni Visión IA: sus pantallas y
        // endpoints pertenecen al módulo Ai, que dependía de una sucursal en la URL.
        $supportEnabled = false;
        $visionEnabled = false;

        $humanChannels = array_filter([
            $settings['contact_phone'] ?? null,
            $settings['contact_email'] ?? null,
            $settings['whatsapp_number'] ?? null,
        ]);

        $activeModules = collect([
            $supportEnabled,
            $visionEnabled,
            true,
            true,
        ])->filter()->count();

        return [
            'ai_installed' => $aiInstalled,
            'readiness_score' => (int) ($readiness['score'] ?? 0),
            'autonomy_score' => max(42, min(98, (int) round((($readiness['score'] ?? 0) * 0.68) + 34))),
            'support_enabled' => $supportEnabled,
            'vision_enabled' => $visionEnabled,
            'allow_overselling' => $allowOverselling,
            'auto_stock_validation' => true,
            'auto_sale_sync' => true,
            'auto_checkout' => true,
            'active_modules' => $activeModules,
            'human_channels_available' => ! empty($humanChannels),
        ];
    }

    private function getDefaultProductImageUrl(): string
    {
        // Fallback image URL for products without an image
        // Using a generic Unsplash product/industrial image
        return 'https://images.unsplash.com/photo-1741993677317-eb15680d30ab?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxjb2ZmZWUlMjByb2FzdGVyJTIwaW5kdXN0cmlhbCUyMG1hY2hpbmV8ZW58MXx8fHwxNzc0NjI0NjY1fDA&ixlib=rb-4.1.0&q=80&w=1080';
    }

    private function supportUnavailableResponse(array $settings, ?string $reason = null): array
    {
        return [
            'status' => 'fallback',
            'provider' => 'internal',
            'model' => '',
            'answer' => $this->supportUnavailableText($settings, $reason),
            'details' => [
                'mode' => 'fallback',
                'reason' => 'module_unavailable',
            ],
        ];
    }

    private function supportUnavailableText(array $settings, ?string $reason = null): string
    {
        $lines = [
            'La asistencia IA no esta disponible en este momento.',
        ];

        if (! empty($settings['contact_phone'])) {
            $lines[] = 'Telefono: '.trim((string) $settings['contact_phone']);
        }

        if (! empty($settings['contact_email'])) {
            $lines[] = 'Correo: '.trim((string) $settings['contact_email']);
        }

        if (! empty($settings['whatsapp_number'])) {
            $lines[] = 'WhatsApp: '.trim((string) $settings['whatsapp_number']);
        }

        if (! empty($reason)) {
            $lines[] = 'Revisa la configuracion del modulo AI o continua por un canal humano.';
        }

        return implode("\n", $lines);
    }
}
