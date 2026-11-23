<?php

namespace Modules\SecurityAlerts\Services;

use Illuminate\Support\Facades\DB;

class ReceiptService
{
    public function reconcile(string $providerId): void
    {
        $delivery = DB::table('security_alert_deliveries')->where('provider_id', $providerId)->where('channel', 'whatsapp')->first();
        if (! $delivery) return;
        $states = DB::table('security_alert_receipts')->where('provider_id', $providerId)->pluck('status')->all();
        $state = in_array('read', $states, true) ? 'read' : (in_array('delivered', $states, true) ? 'delivered' : (in_array('failed', $states, true) ? 'failed' : 'sent'));
        DB::table('security_alert_deliveries')->where('id', $delivery->id)->update(['status' => $state, 'updated_at' => now()]);
    }
}
