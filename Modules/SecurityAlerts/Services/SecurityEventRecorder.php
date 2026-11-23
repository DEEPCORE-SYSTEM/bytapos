<?php

namespace Modules\SecurityAlerts\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Utils\ModuleUtil;

/** Records an event in the caller's transaction, without sending messages. */
class SecurityEventRecorder
{
    public function record(int $businessId, string $type, array $details, ?int $actorId = null, ?int $locationId = null): void
    {
        $modules = app(ModuleUtil::class);
        if (! $modules->isModuleInstalled('SecurityAlerts') || ! $modules->hasBusinessSubscriptionPermission($businessId, 'securityalerts_module')) {
            return;
        }
        $settings = DB::table('security_alert_settings')->where('business_id', $businessId)->first();
        if (! $settings || ! $settings->enabled) {
            return;
        }

        $events = json_decode($settings->events ?? '[]', true);
        if (! is_array($events) || ! in_array($type, $events, true)) {
            return;
        }

        DB::transaction(function () use ($businessId, $type, $details, $actorId, $locationId, $settings) {
        $eventId = DB::table('security_alert_events')->insertGetId([
            'event_key' => (string) Str::uuid(),
            'business_id' => $businessId,
            'location_id' => $locationId,
            'actor_id' => $actorId,
            'type' => $type,
            'details' => json_encode($details, JSON_THROW_ON_ERROR),
            'occurred_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        foreach (['whatsapp' => $settings->whatsapp_recipient, 'email' => $settings->email_recipient] as $channel => $recipient) {
            $enabled = $channel.'_enabled';
            if ($settings->$enabled && $recipient) {
                DB::table('security_alert_deliveries')->insert([
                    'event_id' => $eventId, 'business_id' => $businessId, 'channel' => $channel,
                    'recipient' => $recipient, 'status' => 'pending', 'available_at' => now(),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        });
    }
}
