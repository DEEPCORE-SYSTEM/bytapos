<?php

namespace Modules\SecurityAlerts\Http\Controllers;

use App\Utils\ModuleUtil;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Modules\SecurityAlerts\Services\EventCatalog;

class SettingsController extends Controller
{
    private function authorizeAccess(string $permission): int
    {
        $user = auth()->user();
        $businessId = (int) session('user.business_id');
        abort_unless($user && $businessId && (app(ModuleUtil::class)->is_admin($user, $businessId) || $user->can('superadmin') || $user->can($permission)), 403);
        return $businessId;
    }

    public function index()
    {
        $businessId = (int) session('user.business_id');
        $user = auth()->user();
        abort_unless($user && $businessId && (app(ModuleUtil::class)->is_admin($user, $businessId) || $user->can('superadmin') || $user->canAny(['securityalerts.view', 'securityalerts.configure'])), 403);
        $settings = DB::table('security_alert_settings')->where('business_id', $businessId)->first();
        $canView = app(ModuleUtil::class)->is_admin($user, $businessId) || $user->can('superadmin') || $user->can('securityalerts.view');
        $deliveries = DB::table('security_alert_deliveries as d')->join('security_alert_events as e', 'e.id', '=', 'd.event_id')
            ->where('d.business_id', $businessId)->where('e.business_id', $businessId)
            ->when(! $canView, fn ($query) => $query->whereRaw('1 = 0'))
            ->select('d.*', 'e.type', 'e.occurred_at')->orderByDesc('d.id')->paginate(30);
        $canConfigure = app(ModuleUtil::class)->is_admin(auth()->user(), $businessId) || auth()->user()->can('superadmin') || auth()->user()->can('securityalerts.configure');
        return view('securityalerts::index', compact('settings', 'deliveries', 'canConfigure'));
    }

    public function save(Request $request)
    {
        $businessId = $this->authorizeAccess('securityalerts.configure');
        $data = $request->validate([
            'enabled' => 'nullable|boolean', 'whatsapp_enabled' => 'nullable|boolean', 'email_enabled' => 'nullable|boolean',
            'events' => 'nullable|array', 'events.*' => [Rule::in(array_keys(EventCatalog::LABELS))],
            'whatsapp_recipient' => ['nullable', 'regex:/^[1-9][0-9]{7,14}$/'],
            'email_recipient' => 'nullable|email|max:255', 'phone_number_id' => 'nullable|digits_between:1,64',
            'access_token' => 'nullable|string|max:4096', 'template_name' => 'nullable|regex:/^[a-z0-9_]{1,128}$/',
            'template_language' => 'required|regex:/^[A-Za-z_]{2,20}$/', 'api_version' => 'required|regex:/^v[0-9]{1,3}\\.[0-9]{1,2}$/',
        ]);
        $existing = DB::table('security_alert_settings')->where('business_id', $businessId)->first();
        $token = ! empty($data['access_token']) ? Crypt::encryptString($data['access_token']) : ($existing->access_token ?? null);
        if ($request->boolean('whatsapp_enabled') && (empty($data['whatsapp_recipient']) || empty($data['phone_number_id']) || empty($data['template_name']) || ! $token)) {
            return back()->withErrors(['whatsapp_enabled' => 'Complete destinatario, identificador, token y plantilla de WhatsApp.'])->withInput($request->except('access_token'));
        }
        if ($request->boolean('email_enabled') && empty($data['email_recipient'])) {
            return back()->withErrors(['email_recipient' => 'Indique el correo destinatario.'])->withInput($request->except('access_token'));
        }
        DB::table('security_alert_settings')->updateOrInsert(['business_id' => $businessId], [
            'enabled' => $request->boolean('enabled'), 'whatsapp_enabled' => $request->boolean('whatsapp_enabled'),
            'email_enabled' => $request->boolean('email_enabled'), 'events' => json_encode($data['events'] ?? []),
            'whatsapp_recipient' => $data['whatsapp_recipient'] ?? null, 'email_recipient' => $data['email_recipient'] ?? null,
            'phone_number_id' => $data['phone_number_id'] ?? null, 'access_token' => $token,
            'template_name' => $data['template_name'] ?? null, 'template_language' => $data['template_language'],
            'api_version' => $data['api_version'], 'updated_at' => now(), 'created_at' => $existing->created_at ?? now(),
        ]);
        activity('security_alerts')->causedBy(auth()->user())->withProperties(['business_id' => $businessId])->log('settings_updated');
        return back()->with('status', ['success' => 1, 'msg' => 'Configuración guardada.']);
    }
}
