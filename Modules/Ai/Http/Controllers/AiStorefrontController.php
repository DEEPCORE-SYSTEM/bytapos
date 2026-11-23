<?php

namespace Modules\Ai\Http\Controllers;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Product;
use App\Models\Variation;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Modules\Ecommerce\Services\CustomerAiMemoryService;
use Modules\Ecommerce\Utils\EcommerceUtil;

class AiStorefrontController extends Controller
{
    public function __construct(protected EcommerceUtil $ecommerceUtil) {}

    public function soporteIaPage($business_id, $location_id)
    {
        [$business, $location, $settings] = $this->resolveStorefront($business_id, $location_id);
        $allowOverselling = $this->ecommerceUtil->allowsOverselling($business);
        $automation = $this->buildAutomationMeta((int) $business->id, $settings, $allowOverselling);
        abort_unless(! empty($automation['support_enabled']), 404);
        $cart = $this->getCart($business_id, $location_id);
        $frontendData = $this->buildCommonFrontendPayload($business, $location, $settings, $automation, $cart, 'soporte-ia');

        return view('ai::storefront.soporte-ia', [
            'pageTitle' => 'Soporte IA | '.$business->name,
            'frontendData' => $frontendData,
            'supportResources' => $this->buildSupportResources((int) $business->id),
        ]);
    }

    public function visionIaPage($business_id, $location_id)
    {
        [$business, $location, $settings] = $this->resolveStorefront($business_id, $location_id);
        $allowOverselling = $this->ecommerceUtil->allowsOverselling($business);
        $automation = $this->buildAutomationMeta((int) $business->id, $settings, $allowOverselling);
        abort_unless(! empty($automation['vision_enabled']), 404);
        $cart = $this->getCart($business_id, $location_id);
        $frontendData = $this->buildCommonFrontendPayload($business, $location, $settings, $automation, $cart, 'vision-ia');

        return view('ai::storefront.vision-ia', [
            'pageTitle' => 'Vision IA | '.$business->name,
            'frontendData' => $frontendData,
        ]);
    }

    public function support(Request $request, $business_id, $location_id)
    {
        [$business, $location, $settings] = $this->resolveStorefront($business_id, $location_id);
        $allowOverselling = $this->ecommerceUtil->allowsOverselling($business);
        $automation = $this->buildAutomationMeta((int) $business->id, $settings, $allowOverselling);
        abort_unless(! empty($automation['support_enabled']), 404);
        $customer = $this->currentCustomerContact($business);
        $customerName = optional($customer)->name;

        $validated = $request->validate([
            'question' => 'required|string|max:5000',
            'conversation' => 'nullable|array|max:12',
            'conversation.*.role' => 'required_with:conversation|string|in:user,assistant',
            'conversation.*.content' => 'required_with:conversation|string|max:5000',
        ]);

        if (! class_exists(\Modules\Ai\Utils\SupportAnswerUtil::class)) {
            return response()->json($this->supportUnavailableResponse($settings), 503);
        }

        $conversation = collect($validated['conversation'] ?? [])
            ->map(fn ($m) => [
                'role' => (string) Arr::get($m, 'role', 'user'),
                'content' => trim((string) Arr::get($m, 'content', '')),
            ])
            ->filter(fn ($m) => $m['content'] !== '')
            ->values()
            ->all();

        $memory = app(CustomerAiMemoryService::class);
        if ($customer) {
            $conversation = $memory->conversationContext((int) $business->id, (int) $customer->id, (int) $location->id, 10);
            $memory->append((int) $business->id, (int) $customer->id, (int) $location->id, 'user', trim((string) $validated['question']));
        }

        try {
            $mode = in_array($request->input('mode'), ['chatbot', 'support'], true)
                ? $request->input('mode')
                : 'chatbot';

            $result = app(\Modules\Ai\Utils\SupportAnswerUtil::class)->answer(
                (int) $business_id,
                trim((string) $validated['question']),
                $conversation,
                $mode,
                $customerName
            );

            $responseAction = null;
            if (($result['action']['type'] ?? '') === 'show_products') {
                $query = trim((string) ($result['action']['query'] ?? ''));
                $products = $this->aiSearchProducts(
                    $business_id, $location_id, $query,
                    $settings, $business, $location, $allowOverselling
                );
                $responseAction = ['type' => 'show_products', 'query' => $query, 'products' => $products];
            }

            if ($customer) {
                $activeConversation = $memory->append(
                    (int) $business->id,
                    (int) $customer->id,
                    (int) $location->id,
                    'assistant',
                    (string) ($result['answer'] ?? '')
                );
                $result['conversation_id'] = $activeConversation->id;
                $result['persisted'] = true;
            } else {
                $result['persisted'] = false;
            }

            return response()->json(array_merge($result, ['action' => $responseAction]));
        } catch (\Throwable $e) {
            Log::error('Storefront AI support failed', [
                'business_id' => (int) $business_id,
                'location_id' => (int) $location_id,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return response()->json($this->supportUnavailableResponse($settings, $e->getMessage()), 503);
        }
    }

    public function history($business_id, $location_id)
    {
        [$business, , $settings] = $this->resolveStorefront($business_id, $location_id);
        $automation = $this->buildAutomationMeta((int) $business->id, $settings);
        abort_unless(! empty($automation['support_enabled']), 404);
        $customer = $this->currentCustomerContact($business);
        if (! $customer) {
            return response()->json(['authenticated' => false, 'messages' => []], 401);
        }

        return response()->json(array_merge(
            ['authenticated' => true],
            app(CustomerAiMemoryService::class)->history((int) $business->id, (int) $customer->id)
        ));
    }

    public function newConversation($business_id, $location_id)
    {
        [$business, $location, $settings] = $this->resolveStorefront($business_id, $location_id);
        $automation = $this->buildAutomationMeta((int) $business->id, $settings);
        abort_unless(! empty($automation['support_enabled']), 404);
        $customer = $this->currentCustomerContact($business);
        abort_unless($customer, 401);
        $conversation = app(CustomerAiMemoryService::class)->startNew((int) $business->id, (int) $customer->id, (int) $location->id);

        return response()->json(['success' => true, 'conversation_id' => $conversation->id]);
    }

    public function deleteHistory($business_id, $location_id)
    {
        [$business, , $settings] = $this->resolveStorefront($business_id, $location_id);
        $automation = $this->buildAutomationMeta((int) $business->id, $settings);
        abort_unless(! empty($automation['support_enabled']) || ! empty($automation['vision_enabled']), 404);
        $customer = $this->currentCustomerContact($business);
        abort_unless($customer, 401);
        app(CustomerAiMemoryService::class)->deleteHistory((int) $business->id, (int) $customer->id);

        return response()->json(['success' => true, 'message' => 'El historial del asistente fue eliminado.']);
    }

    public function vision(Request $request, $business_id, $location_id)
    {
        [$business, $location, $settings] = $this->resolveStorefront($business_id, $location_id);
        $allowOverselling = $this->ecommerceUtil->allowsOverselling($business);
        $automation = $this->buildAutomationMeta((int) $business->id, $settings, $allowOverselling);
        abort_unless(! empty($automation['vision_enabled']), 404);

        $validated = $request->validate([
            'image' => 'required|file|mimes:jpg,jpeg,png,webp,bmp|max:10240',
            'use_case' => 'nullable|string|max:255',
            'prompt_override' => 'nullable|string|max:5000',
        ]);

        $customer = $this->currentCustomerContact($business);
        if (empty($customer)) {
            $sessionKey = 'ecom_vision_anon_'.$business_id;
            $count = (int) session($sessionKey, 0);

            if ($count >= 3) {
                return response()->json([
                    'status' => 'auth_required',
                    'analysis' => 'Has utilizado tus 3 análisis gratuitos. Inicia sesión o crea una cuenta para continuar.',
                    'loginUrl' => route('ecommerce.storefront.login', [$business_id, $location_id]),
                    'registerUrl' => route('ecommerce.storefront.register', [$business_id, $location_id]),
                ], 401);
            }

            session([$sessionKey => $count + 1]);
        }

        if (! class_exists(\Modules\Ai\Utils\VisionLabUtil::class)) {
            return response()->json([
                'status' => 'unavailable',
                'analysis' => $this->supportUnavailableText($settings),
            ], 503);
        }

        try {
            $analysis = app(\Modules\Ai\Utils\VisionLabUtil::class)->analyzeUpload(
                (int) $business_id,
                auth()->user(),
                $request->file('image'),
                $validated['prompt_override'] ?? null,
                $validated['use_case'] ?? null,
                'ecommerce_storefront'
            );

            $structured = (array) data_get($analysis->runtime_meta, 'structured', []);
            $products = [];

            if (! empty($structured['buscar_productos']) && is_array($structured['buscar_productos'])) {
                $visionSettings = array_merge($settings, ['show_out_of_stock_products' => true]);
                $seen = [];
                foreach (array_slice($structured['buscar_productos'], 0, 3) as $term) {
                    foreach ($this->aiSearchProducts($business_id, $location_id, (string) $term, $visionSettings, $business, $location, $allowOverselling) as $p) {
                        if (! isset($seen[$p['id']])) {
                            $seen[$p['id']] = true;
                            $products[] = $p;
                        }
                    }
                }
                $products = array_slice($products, 0, 8);
            }

            return response()->json([
                'id' => $analysis->id,
                'status' => $analysis->status,
                'provider' => $analysis->provider,
                'model' => $analysis->model,
                'analysis' => $analysis->analysis,
                'producto' => $structured['producto_identificado'] ?? null,
                'etapa' => $structured['etapa_actual'] ?? null,
                'estado' => $structured['estado'] ?? null,
                'hallazgos' => $structured['hallazgos'] ?? [],
                'procesos' => $structured['procesos_recomendados'] ?? [],
                'recomendaciones' => $structured['recomendaciones'] ?? [],
                'pregunta_asistente' => $structured['pregunta_asistente'] ?? null,
                'products' => $products,
                'details' => array_merge((array) $analysis->runtime_meta, [
                    'source_context' => $analysis->source_context,
                    'created_at' => optional($analysis->created_at)->toIso8601String(),
                ]),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'unavailable',
                'analysis' => $this->supportUnavailableText($settings, $e->getMessage()),
            ], 503);
        }
    }

    // ─── Private helpers ──────────────────────────────────────────────────────

    private function resolveStorefront($business_id, $location_id): array
    {
        $business = Business::with('currency')->findOrFail($business_id);
        $settings = $this->ecommerceUtil->getSettings((int) $business_id);

        abort_unless($this->ecommerceUtil->isStoreEnabled($settings), 404);

        $location = BusinessLocation::where('business_id', $business_id)
            ->active()
            ->findOrFail($location_id);

        abort_unless($this->ecommerceUtil->isLocationEnabled($settings, (int) $location->id), 404);

        return [$business, $location, $settings];
    }

    private function buildAutomationMeta(int $businessId, array $settings, bool $allowOverselling = false): array
    {
        $readiness = $this->ecommerceUtil->aiReadiness($settings);
        $supportEnabled = ! empty($settings['ai_support_enabled']);
        $visionEnabled = ! empty($settings['ai_vision_enabled']);

        if (class_exists(\Modules\Ai\Utils\AiUtil::class)) {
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

        $humanChannels = array_filter([
            $settings['contact_phone'] ?? null,
            $settings['contact_email'] ?? null,
            $settings['whatsapp_number'] ?? null,
        ]);

        $activeModules = collect([$supportEnabled, $visionEnabled, true, true])->filter()->count();

        return [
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

    private function buildCommonFrontendPayload(
        Business $business,
        BusinessLocation $location,
        array $settings,
        array $automation,
        array $cart,
        string $pageType
    ): array {
        $storefrontUrl = route('ecommerce.storefront', [$business->id, $location->id]);
        $catalogUrl = route('ecommerce.storefront.catalog', [$business->id, $location->id]);
        $footerCategories = Category::where('business_id', $business->id)
            ->where('category_type', 'product')
            ->orderBy('name')
            ->limit(5)
            ->pluck('name', 'id')
            ->map(fn ($name, $id) => ['name' => $name, 'url' => $catalogUrl.'?category='.$id])
            ->values()
            ->all();
        $cartUrl = route('ecommerce.cart', [$business->id, $location->id]);
        $accountUrl = route('ecommerce.storefront.account', [$business->id, $location->id]);
        $currentCustomer = $this->currentCustomerContact($business);
        $whatsAppNumber = ! empty($settings['whatsapp_number'])
            ? preg_replace('/[^0-9]/', '', (string) $settings['whatsapp_number'])
            : null;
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
                'locationName' => $location->name,
                'subtitle' => __('ecommerce::lang.brand_description'),
                'address' => ! empty($location->location_address)
                    ? trim(preg_replace('/\s+/', ' ', strip_tags($location->location_address)))
                    : $location->name,
                'contactPhone' => $contactPhone,
                'contactPhoneUrl' => $contactPhoneUrl,
                'contactEmail' => $settings['contact_email'] ?? null,
                'whatsAppUrl' => ! empty($whatsAppNumber) ? 'https://wa.me/'.$whatsAppNumber : null,
                'whatsAppLabel' => $settings['whatsapp_number'] ?? null,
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
                'logoutUrl' => route('ecommerce.storefront.logout', [$business->id, $location->id]),
            ],
            'automation' => [
                'aiInstalled' => true,
                'supportEnabled' => ! empty($automation['support_enabled']),
                'visionEnabled' => ! empty($automation['vision_enabled']),
                'autonomyScore' => (int) ($automation['autonomy_score'] ?? 0),
                'activeModules' => (int) ($automation['active_modules'] ?? 0),
            ],
            'ai' => [
                'installed' => true,
                'supportEnabled' => ! empty($automation['support_enabled']),
                'visionEnabled' => ! empty($automation['vision_enabled']),
                'supportUrl' => ! empty($automation['support_enabled']) ? route('ecommerce.storefront.ai.support', [$business->id, $location->id]) : null,
                'visionUrl' => ! empty($automation['vision_enabled']) ? route('ecommerce.storefront.ai.vision', [$business->id, $location->id]) : null,
                'quotationUrl' => route('ecommerce.quote.request', [$business->id, $location->id]),
            ],
            'footerCategories' => $footerCategories,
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

    private function cartSessionKey($business_id, $location_id): string
    {
        return 'ecommerce.cart.'.$business_id.'.'.$location_id.'.'.session()->getId();
    }

    private function getCart($business_id, $location_id): array
    {
        return session()->get($this->cartSessionKey($business_id, $location_id), []);
    }

    private function getCartCount(array $cart): int
    {
        return (int) array_sum(array_column($cart, 'quantity'));
    }

    private function sanitizeCustomerRedirect(string $target): string
    {
        return in_array($target, ['account', 'cart', 'catalog', 'home'], true) ? $target : 'account';
    }

    private function customerEntryUrl(Business $business, BusinessLocation $location, string $mode, string $redirect = 'account'): string
    {
        $routeName = $mode === 'register'
            ? 'ecommerce.storefront.register'
            : 'ecommerce.storefront.login';

        return route($routeName, [$business->id, $location->id]).'?redirect='.$this->sanitizeCustomerRedirect($redirect);
    }

    private function baseProductQuery($business_id, $location_id)
    {
        return Product::where('business_id', $business_id)
            ->active()
            ->ProductForSales()
            ->forLocation($location_id)
            ->with([
                'category',
                'variations' => function ($query) use ($location_id) {
                    $query->orderBy('id')
                        ->with('product_variation')
                        ->with([
                            'variation_location_details' => function ($q) use ($location_id) {
                                $q->where('location_id', $location_id);
                            },
                        ]);
                },
            ]);
    }

    private function availableQuantityForVariation(Variation $variation): float
    {
        return (float) $variation->variation_location_details->sum('qty_available');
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

    private function aiSearchProducts(
        $business_id,
        $location_id,
        string $query,
        array $settings,
        $business,
        $location,
        bool $allowOverselling
    ): array {
        if ($query === '') {
            return [];
        }

        $products = $this->baseProductQuery($business_id, $location_id)
            ->where(function ($q) use ($query) {
                $q->where('products.name', 'LIKE', "%{$query}%")
                    ->orWhere('products.sku', 'LIKE', "%{$query}%")
                    ->orWhere('products.product_description', 'LIKE', "%{$query}%")
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'LIKE', "%{$query}%"));
            })
            ->take(8)
            ->get()
            ->filter(fn ($p) => ! empty($settings['show_out_of_stock_products']) || $this->productHasAvailableStock($p, $allowOverselling));

        return $products
            ->map(fn ($p) => $this->serializeProductCard($p, $allowOverselling, $business, $location))
            ->values()
            ->all();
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
        $singleVariationQty = ! empty($singleVariation)
            ? (float) $singleVariation->variation_location_details->sum('qty_available')
            : 0;
        $canPurchase = ! empty($singleVariation)
            && ($allowOverselling || empty($product->enable_stock) || $singleVariationQty > 0);

        return [
            'id' => (int) $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'category' => optional($product->category)->name ?: __('ecommerce::lang.all_categories'),
            'description' => \Illuminate\Support\Str::limit(strip_tags($product->product_description ?: __('ecommerce::lang.product_default_description')), 120),
            'imageUrl' => ! empty($product->image_url) ? $product->image_url : $this->getDefaultProductImageUrl(),
            'priceMin' => $minPrice,
            'priceMax' => $maxPrice,
            'inStock' => $isInStock,
            'statusLabel' => $isInStock ? 'Disponible' : 'Consulta',
            'addToCart' => ! empty($singleVariation) ? [
                'action' => route('ecommerce.cart.add', [$business->id, $location->id]),
                'variationId' => (int) $singleVariation->id,
                'canPurchase' => $canPurchase,
            ] : null,
        ];
    }

    private function getDefaultProductImageUrl(): string
    {
        return 'https://images.unsplash.com/photo-1741993677317-eb15680d30ab?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxjb2ZmZWUlMjByb2FzdGVyJTIwaW5kdXN0cmlhbCUyMG1hY2hpbmV8ZW58MXx8fHwxNzc0NjI0NjY1fDA&ixlib=rb-4.1.0&q=80&w=1080';
    }

    private function buildSupportResources(int $businessId): array
    {
        if (! class_exists(\Modules\Ai\Entities\AiKnowledgeDocument::class)) {
            return [];
        }

        try {
            return \Modules\Ai\Entities\AiKnowledgeDocument::query()
                ->forBusiness($businessId)
                ->whereIn('scope', ['support', 'both'])
                ->where('status', 'ready')
                ->orderByDesc('updated_at')
                ->take(6)
                ->get()
                ->map(function ($document) {
                    $sourceReference = trim((string) $document->source_reference);
                    $summary = $sourceReference;

                    if ($summary === '') {
                        $summary = \Illuminate\Support\Str::limit(
                            trim(preg_replace('/\s+/', ' ', strip_tags((string) $document->content))),
                            120,
                            '...'
                        );
                    }

                    return [
                        'name' => (string) $document->title,
                        'sourceType' => ucfirst((string) ($document->source_type ?: 'manual')),
                        'summary' => $summary !== '' ? $summary : null,
                        'sourceUrl' => filter_var($sourceReference, FILTER_VALIDATE_URL) ? $sourceReference : null,
                        'tags' => collect(preg_split('/\s*,\s*/', (string) $document->tags) ?: [])
                            ->map(fn ($tag) => trim((string) $tag))
                            ->filter()
                            ->take(4)
                            ->values()
                            ->all(),
                        'updatedAt' => optional($document->updated_at)->format('d/m/Y'),
                    ];
                })
                ->values()
                ->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function supportUnavailableResponse(array $settings, ?string $reason = null): array
    {
        return [
            'status' => 'fallback',
            'provider' => 'internal',
            'model' => '',
            'answer' => $this->supportUnavailableText($settings, $reason),
            'details' => ['mode' => 'fallback', 'reason' => 'module_unavailable'],
        ];
    }

    private function supportUnavailableText(array $settings, ?string $reason = null): string
    {
        $lines = ['La asistencia IA no esta disponible en este momento.'];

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
