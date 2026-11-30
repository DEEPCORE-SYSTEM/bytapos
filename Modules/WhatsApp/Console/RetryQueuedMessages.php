<?php

namespace Modules\WhatsApp\Console;

use Illuminate\Console\Command;
use Modules\WhatsApp\Entities\WhatsAppMessage;
use Modules\WhatsApp\Jobs\ProcessInboundMessage;

/**
 * Reencola mensajes entrantes que quedaron en "queued" (p. ej. un 429 de Meta
 * con QUEUE_CONNECTION=sync, o un worker caído). Los que ya fueron tomados
 * por un vendedor están en "skipped_manual" y no se tocan.
 */
class RetryQueuedMessages extends Command
{
    protected $signature = 'whatsapp:retry-queued {--older-than=2 : Minutos de espera mínima} {--limit=50}';

    protected $description = 'Reencola mensajes de WhatsApp pendientes de respuesta del bot';

    public function handle(): int
    {
        if (! app(\App\Utils\ModuleUtil::class)->isModuleInstalled('WhatsApp')) {
            return self::SUCCESS;
        }

        $ids = WhatsAppMessage::where('direction', WhatsAppMessage::IN)
            ->where('status', 'queued')
            ->where('attempts', '<', 3)
            ->where('updated_at', '<=', now()->subMinutes(max(1, (int) $this->option('older-than'))))
            ->where('created_at', '>=', now()->subHours((int) config('whatsapp.service_window_hours', 24)))
            ->orderBy('id')
            ->limit(max(1, (int) $this->option('limit')))
            ->pluck('id');

        foreach ($ids as $id) {
            ProcessInboundMessage::dispatch((int) $id);
        }

        $this->info('Reencolados: '.$ids->count());

        return self::SUCCESS;
    }
}
