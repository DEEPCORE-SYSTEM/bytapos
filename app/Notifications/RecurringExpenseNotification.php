<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RecurringExpenseNotification extends Notification
{
    use Queueable;

    public function __construct($expense)
    {
        $this->expense = $expense;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toMail($notifiable) {}

    public function toDatabase($notifiable)
    {
        return [
            'transaction_id' => $this->expense->id,
            'ref_no' => $this->expense->ref_no,
        ];
    }
}
