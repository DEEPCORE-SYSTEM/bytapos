<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RecurringInvoiceNotification extends Notification
{
    use Queueable;

    protected $invoice;

    public function __construct($invoice)
    {
        $this->invoice = $invoice;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toMail($notifiable) {}

    public function toDatabase($notifiable)
    {
        return [
            'transaction_id' => $this->invoice->id,
            'invoice_no' => $this->invoice->invoice_no,
            'invoice_status' => $this->invoice->status,
            'out_of_stock_product' => ! empty($this->invoice->out_of_stock_product) ? $this->invoice->out_of_stock_product : null,
            'subscription_no' => $this->invoice->subscription_no,
        ];
    }
}
