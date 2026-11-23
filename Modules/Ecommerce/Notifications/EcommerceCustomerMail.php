<?php

namespace Modules\Ecommerce\Notifications;

use App\Utils\NotificationUtil;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EcommerceCustomerMail extends Notification
{
    use Queueable;

    public function __construct(protected array $notificationInfo)
    {
        (new NotificationUtil)->configureEmail($notificationInfo);
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->notificationInfo['subject'])
            ->greeting($this->notificationInfo['greeting'] ?? 'Hola')
            ->line($this->notificationInfo['message']);

        if (! empty($this->notificationInfo['action_url'])) {
            $mail->action($this->notificationInfo['action_text'] ?? 'Ver detalle', $this->notificationInfo['action_url']);
        }

        return $mail->line('Gracias por confiar en nosotros.');
    }
}
