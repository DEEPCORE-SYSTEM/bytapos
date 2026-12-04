<?php

namespace Modules\WhatsApp\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Modules\WhatsApp\Entities\WhatsAppConnection;
use Modules\WhatsApp\Services\PriceQuoteService;
use Modules\WhatsApp\Services\WhatsAppAccess;

class SettingsController extends Controller
{
    public function __construct(private readonly WhatsAppAccess $access, private readonly PriceQuoteService $quotes) {}

    private function businessId(): int
    {
        $businessId = (int) session('user.business_id');
        abort_unless($this->access->canConfigure(auth()->user(), $businessId), 403);

        return $businessId;
    }

    public function index()
    {
        $businessId = $this->businessId();
        $connection = WhatsAppConnection::forBusiness($businessId)->first();

        $locations = DB::table('business_locations')->where('business_id', $businessId)
            ->where('is_active', 1)->orderBy('name')->pluck('name', 'id');
        $priceGroups = $this->quotes->availablePriceGroups($businessId);
        $credentialRefs = array_keys((array) config('whatsapp.credentials', []));

        $secrets = [
            'access_token' => (bool) $connection?->hasSecret('access_token'),
            'app_secret' => (bool) $connection?->hasSecret('app_secret'),
            'verify_token' => (bool) $connection?->hasSecret('verify_token'),
        ];

        $webhookUrl = $connection ? route('whatsapp.webhook.receive', ['webhookKey' => $connection->webhook_key]) : null;

        // Usuarios que pueden figurar como creadores de los pedidos de WhatsApp.
        $orderUsers = DB::table('users')->where('business_id', $businessId)->whereNull('deleted_at')
            ->where('user_type', 'user')->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name', 'username'])
            ->mapWithKeys(fn ($u) => [$u->id => trim($u->first_name.' '.$u->last_name) ?: $u->username]);

        return view('whatsapp::settings.index', compact('connection', 'locations', 'priceGroups', 'credentialRefs', 'secrets', 'webhookUrl', 'orderUsers'));
    }

    public function save(Request $request)
    {
        $businessId = $this->businessId();
        $credentialRefs = array_keys((array) config('whatsapp.credentials', []));

        $data = $request->validate([
            'is_active' => 'nullable|boolean',
            'mode' => ['required', Rule::in([WhatsAppConnection::MODE_AUTOMATIC, WhatsAppConnection::MODE_AI_AGENT, WhatsAppConnection::MODE_MANUAL])],
            'display_phone' => ['nullable', 'regex:/^\+?[0-9 ]{7,20}$/'],
            'phone_number_id' => ['nullable', 'regex:/^[0-9]{5,64}$/'],
            'waba_id' => ['nullable', 'regex:/^[0-9]{5,64}$/'],
            'api_version' => ['required', 'regex:/^v[0-9]{1,3}\.[0-9]{1,2}$/'],
            'location_id' => ['nullable', 'integer', Rule::exists('business_locations', 'id')->where('business_id', $businessId)],
            'price_lists' => 'nullable|array',
            'price_lists.*' => 'string|max:20',
            'ai_interpretation' => 'nullable|boolean',
            'ai_permissions.stock' => ['nullable', Rule::in([WhatsAppConnection::STOCK_NONE, WhatsAppConnection::STOCK_AVAILABILITY, WhatsAppConnection::STOCK_EXACT])],
            'ai_permissions.hide_out_of_stock' => 'nullable|boolean',
            'ai_permissions.search_products' => 'nullable|boolean',
            'ai_permissions.sell_price' => 'nullable|boolean',
            'ai_permissions.knowledge' => 'nullable|boolean',
            'ai_permissions.notify_staff' => 'nullable|boolean',
            'ai_permissions.handoff' => 'nullable|boolean',
            'ai_permissions.save_customers' => 'nullable|boolean',
            'ai_permissions.create_orders' => 'nullable|boolean',
            'ai_permissions.order_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('business_id', $businessId)],
            'ai_permissions.instructions' => 'nullable|string|max:'.WhatsAppConnection::AI_INSTRUCTIONS_MAX,
            'credentials_ref' => ['nullable', Rule::in($credentialRefs)],
            'access_token' => 'nullable|string|max:4096',
            'app_secret' => 'nullable|string|max:255',
            'verify_token' => 'nullable|string|min:16|max:255',
        ]);

        // Las listas se limitan a las del propio negocio.
        $groupIds = $this->quotes->availablePriceGroups($businessId)->pluck('id')->map(fn ($id) => (string) $id)->all();
        $priceLists = array_values(array_unique(array_filter(
            (array) ($data['price_lists'] ?? []),
            fn ($v) => $v === 'default' || in_array((string) $v, $groupIds, true)
        )));

        // El número no puede estar ya vinculado a otro negocio.
        if (! empty($data['phone_number_id'])
            && WhatsAppConnection::where('phone_number_id', $data['phone_number_id'])->where('business_id', '!=', $businessId)->exists()) {
            return back()->withErrors(['phone_number_id' => __('whatsapp::lang.phone_in_use')])->withInput($request->except(['access_token', 'app_secret', 'verify_token']));
        }

        $connection = WhatsAppConnection::forBusiness($businessId)->first()
            ?? new WhatsAppConnection(['business_id' => $businessId, 'webhook_key' => WhatsAppConnection::newWebhookKey()]);

        $connection->fill([
            'is_active' => $request->boolean('is_active'),
            'mode' => $data['mode'],
            'display_phone' => $data['display_phone'] ?? null,
            'phone_number_id' => $data['phone_number_id'] ?? null,
            'waba_id' => $data['waba_id'] ?? null,
            'api_version' => $data['api_version'],
            'location_id' => $data['location_id'] ?? null,
            'price_lists' => $priceLists,
            'ai_interpretation' => $request->boolean('ai_interpretation'),
            'credentials_ref' => $data['credentials_ref'] ?? null,
        ]);

        // Permisos del asistente IA (requiere la migración ai_permissions).
        if (\Illuminate\Support\Facades\Schema::hasColumn('whatsapp_connections', 'ai_permissions')) {
            $connection->ai_permissions = [
                'search_products' => $request->boolean('ai_permissions.search_products'),
                'sell_price' => $request->boolean('ai_permissions.sell_price'),
                'stock' => $data['ai_permissions']['stock'] ?? WhatsAppConnection::STOCK_NONE,
                'hide_out_of_stock' => $request->boolean('ai_permissions.hide_out_of_stock'),
                'knowledge' => $request->boolean('ai_permissions.knowledge'),
                'notify_staff' => $request->boolean('ai_permissions.notify_staff'),
                'handoff' => $request->boolean('ai_permissions.handoff'),
                'save_customers' => $request->boolean('ai_permissions.save_customers'),
                'create_orders' => $request->boolean('ai_permissions.create_orders'),
                'order_user_id' => ! empty($data['ai_permissions']['order_user_id']) ? (int) $data['ai_permissions']['order_user_id'] : null,
                'instructions' => trim(strip_tags((string) ($data['ai_permissions']['instructions'] ?? ''))),
            ];
        }

        // Campos secretos: vacío = conservar el valor guardado.
        foreach (['access_token', 'app_secret', 'verify_token'] as $secret) {
            if (! empty($data[$secret])) {
                $connection->{$secret} = $data[$secret];
            }
        }

        if ($connection->is_active && ! $connection->isReadyForTraffic()) {
            return back()->withErrors(['is_active' => __('whatsapp::lang.incomplete_settings')])->withInput($request->except(['access_token', 'app_secret', 'verify_token']));
        }

        $connection->save();

        activity('whatsapp')->causedBy(auth()->user())
            ->withProperties(['business_id' => $businessId, 'mode' => $connection->mode, 'is_active' => $connection->is_active])
            ->log('settings_updated');

        return redirect()->route('whatsapp.settings')->with('status', ['success' => 1, 'msg' => __('whatsapp::lang.saved')]);
    }

    public function regenerateWebhookKey()
    {
        $businessId = $this->businessId();
        $connection = WhatsAppConnection::forBusiness($businessId)->firstOrFail();
        $connection->forceFill(['webhook_key' => WhatsAppConnection::newWebhookKey()])->save();

        activity('whatsapp')->causedBy(auth()->user())->withProperties(['business_id' => $businessId])->log('webhook_key_regenerated');

        return redirect()->route('whatsapp.settings')->with('status', ['success' => 1, 'msg' => __('whatsapp::lang.webhook_regenerated')]);
    }
}
