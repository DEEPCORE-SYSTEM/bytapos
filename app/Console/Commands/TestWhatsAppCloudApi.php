<?php

namespace App\Console\Commands;

use App\Utils\NotificationUtil;
use Illuminate\Console\Command;

class TestWhatsAppCloudApi extends Command
{
    protected $signature = 'whatsapp:test
        {number : Recipient number, with or without the country code}
        {--message=Prueba de alerta desde el sistema CARWASH. : Message to send}';

    protected $description = 'Send a real WhatsApp Cloud API test message';

    public function handle(NotificationUtil $notificationUtil): int
    {
        if (! $notificationUtil->isWhatsappCloudApiEnabled()) {
            $this->error('WhatsApp Cloud API is not configured. Complete the WHATSAPP_CLOUD_* values in .env and set WHATSAPP_CLOUD_ENABLED=true.');

            return self::FAILURE;
        }

        try {
            $result = $notificationUtil->sendWhatsappCloudNotification([
                'mobile_number' => $this->argument('number'),
                'whatsapp_text' => $this->option('message'),
            ]);

            $messageId = data_get($result, 'messages.0.id');
            $this->info('WhatsApp test submitted to Meta successfully.'.($messageId ? ' Message ID: '.$messageId : ''));

            return self::SUCCESS;
        } catch (\Throwable $exception) {
            $this->error('WhatsApp test failed: '.$exception->getMessage());

            return self::FAILURE;
        }
    }
}
