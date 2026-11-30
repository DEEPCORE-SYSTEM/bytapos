<?php

namespace Modules\WhatsApp\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\WhatsApp\Entities\WhatsAppConversation;
use Modules\WhatsApp\Entities\WhatsAppMessage;
use Modules\WhatsApp\Services\QuoteBot;

class ProcessInboundMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public readonly int $messageId)
    {
        $this->onQueue(config('whatsapp.queue', 'whatsapp'));
    }

    public function backoff(): array
    {
        return [15, 60];
    }

    public function handle(QuoteBot $bot): void
    {
        $bot->handle($this->messageId);
    }

    public function failed(?\Throwable $e): void
    {
        $message = WhatsAppMessage::find($this->messageId);
        if (! $message) {
            return;
        }

        WhatsAppMessage::whereKey($message->id)->whereIn('status', ['queued', 'processing'])
            ->update(['status' => 'failed', 'error_code' => 'job_failed', 'updated_at' => now()]);
        WhatsAppConversation::whereKey($message->conversation_id)->update(['needs_attention' => true]);
    }

    /** Con cola "sync" se responde a Meta primero y luego se procesa. */
    public static function queue(int $messageId): void
    {
        if (config('queue.default') === 'sync') {
            static::dispatchAfterResponse($messageId);
        } else {
            static::dispatch($messageId);
        }
    }
}
