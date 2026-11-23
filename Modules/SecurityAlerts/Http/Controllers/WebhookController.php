<?php

namespace Modules\SecurityAlerts\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\SecurityAlerts\Services\ReceiptService;

class WebhookController extends Controller
{
    public function verify(Request $request)
    {
        $token = config('securityalerts.webhook_verify_token');
        $provided = $request->query('hub_verify_token', $request->query('hub.verify_token'));
        $mode = $request->query('hub_mode', $request->query('hub.mode'));
        abort_unless(is_string($token) && $token !== '' && is_string($provided) && hash_equals($token, $provided) && $mode === 'subscribe', 403);
        return response((string) $request->query('hub_challenge', $request->query('hub.challenge')), 200)->header('Content-Type', 'text/plain');
    }

    public function receive(Request $request, ReceiptService $receipts)
    {
        $secret = config('securityalerts.meta_app_secret');
        $signature = $request->header('X-Hub-Signature-256', '');
        abort_unless(is_string($secret) && $secret !== '' && is_string($signature) && hash_equals('sha256='.hash_hmac('sha256', $request->getContent(), $secret), $signature), 403);
        foreach ($request->input('entry', []) as $entry) {
            foreach (($entry['changes'] ?? []) as $change) {
                foreach (($change['value']['statuses'] ?? []) as $status) {
                    $id = $status['id'] ?? null;
                    $state = $status['status'] ?? null;
                    $timestamp = $status['timestamp'] ?? null;
                    if (! is_string($id) || strlen($id) > 255 || ! in_array($state, ['sent', 'delivered', 'read', 'failed'], true) || ! is_numeric($timestamp)) continue;
                    DB::table('security_alert_receipts')->insertOrIgnore(['provider_id' => $id, 'status' => $state, 'provider_timestamp' => (int) $timestamp, 'created_at' => now(), 'updated_at' => now()]);
                    $receipts->reconcile($id);
                }
            }
        }
        return response('EVENT_RECEIVED', 200);
    }
}
