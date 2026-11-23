<?php

namespace Modules\SecurityAlerts\Console;

use App\Utils\ModuleUtil;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Modules\SecurityAlerts\Services\EventCatalog;

class SendAlerts extends Command
{
    protected $signature = 'security-alerts:send';
    protected $description = 'Procesar alertas de seguridad pendientes';

    public function handle(): int
    {
        if (! app(ModuleUtil::class)->isModuleInstalled('SecurityAlerts')) return self::SUCCESS;
        DB::table('security_alert_deliveries')->where('status', 'sending')->where('claimed_at', '<', now()->subMinutes(5))
            ->update(['status' => 'unknown', 'last_error' => 'No se pudo confirmar el resultado; compruebe el destino antes de reenviar.', 'updated_at' => now()]);
        $ids = DB::table('security_alert_deliveries')->where('status', 'pending')->where('available_at', '<=', now())->orderBy('id')->limit(100)->pluck('id');
        foreach ($ids as $id) {
            $claimed = DB::table('security_alert_deliveries')->where('id', $id)->where('status', 'pending')->update(['status' => 'sending', 'claimed_at' => now(), 'updated_at' => now()]);
            if (! $claimed) continue;
            $delivery = DB::table('security_alert_deliveries')->where('id', $id)->first();
            try {
                $settings = DB::table('security_alert_settings')->where('business_id', $delivery->business_id)->first();
                $event = DB::table('security_alert_events')->where('id', $delivery->event_id)->where('business_id', $delivery->business_id)->first();
                if (! $settings || ! $settings->enabled || ! $event || ! app(ModuleUtil::class)->hasBusinessSubscriptionPermission((int) $delivery->business_id, 'securityalerts_module')) {
                    DB::table('security_alert_deliveries')->where('id', $id)->update(['status' => 'cancelled', 'updated_at' => now()]);
                    continue;
                }
                $currentRecipient = $delivery->channel === 'email' ? $settings->email_recipient : $settings->whatsapp_recipient;
                $channelEnabled = $delivery->channel === 'email' ? $settings->email_enabled : $settings->whatsapp_enabled;
                if (! $channelEnabled || $delivery->recipient !== $currentRecipient) {
                    DB::table('security_alert_deliveries')->where('id', $id)->update(['status' => 'cancelled', 'updated_at' => now()]);
                    continue;
                }
                $details = json_decode($event->details, true) ?: [];
                $label = EventCatalog::LABELS[$event->type] ?? $event->type;
                $body = $label.' | '.collect($details)->map(fn ($value, $key) => $key.': '.$value)->implode(' | ').' | Fecha: '.$event->occurred_at;
                $providerId = null;
                if ($delivery->channel === 'email') {
                    Mail::raw($body, fn ($message) => $message->to($delivery->recipient)->subject('Alerta de seguridad: '.$label));
                } else {
                    $response = Http::withToken(Crypt::decryptString($settings->access_token))->timeout(15)
                        ->post('https://graph.facebook.com/'.$settings->api_version.'/'.$settings->phone_number_id.'/messages', [
                            'messaging_product' => 'whatsapp', 'to' => $delivery->recipient, 'type' => 'template',
                            'template' => ['name' => $settings->template_name, 'language' => ['code' => $settings->template_language],
                                'components' => [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $body]]]]],
                        ]);
                    if ($response->status() === 429 && $delivery->attempts < 4) {
                        DB::table('security_alert_deliveries')->where('id', $id)->update([
                            'status' => 'pending', 'attempts' => $delivery->attempts + 1,
                            'available_at' => now()->addMinutes(2 ** ($delivery->attempts + 1)),
                            'last_error' => 'Meta limitó temporalmente las solicitudes; se reintentará.', 'updated_at' => now(),
                        ]);
                        continue;
                    }
                    $response->throw();
                    $providerId = $response->json('messages.0.id');
                    if (! $providerId) throw new \RuntimeException('Meta no devolvió un identificador de mensaje.');
                }
                DB::table('security_alert_deliveries')->where('id', $id)->update(['status' => 'sent', 'provider_id' => $providerId, 'attempts' => $delivery->attempts + 1, 'last_error' => null, 'updated_at' => now()]);
                if ($providerId) app(\Modules\SecurityAlerts\Services\ReceiptService::class)->reconcile($providerId);
            } catch (\Throwable $e) {
                // Transport errors may occur after acceptance; avoid automatic duplicates.
                $definitive = $e instanceof \Illuminate\Http\Client\RequestException && $e->response->status() >= 400 && $e->response->status() < 500;
                DB::table('security_alert_deliveries')->where('id', $id)->update(['status' => $definitive ? 'failed' : 'unknown', 'attempts' => $delivery->attempts + 1, 'last_error' => 'No se pudo confirmar el envío; revise la configuración y los registros del servidor.', 'updated_at' => now()]);
                report($e);
            }
        }
        return self::SUCCESS;
    }
}
