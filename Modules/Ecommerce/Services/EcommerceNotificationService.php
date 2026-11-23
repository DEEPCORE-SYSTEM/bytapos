<?php

namespace Modules\Ecommerce\Services;

use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Modules\Ecommerce\Entities\EcommerceCustomerPreference;
use Modules\Ecommerce\Entities\EcommerceOrder;
use Modules\Ecommerce\Notifications\EcommerceAdminAlert;
use Modules\Ecommerce\Notifications\EcommerceCustomerMail;

class EcommerceNotificationService
{
    public function accountCreated(Business $business, $contact, int $locationId): void
    {
        if (! $contact->email || ! $this->smtpIsReady($business)) return;
        try {
            Notification::route('mail', $contact->email)->notify(new EcommerceCustomerMail([
                'email_settings' => $business->email_settings,
                'subject' => 'Tu cuenta está lista - '.$business->name,
                'greeting' => 'Hola '.$contact->name,
                'message' => 'Tu cuenta fue creada correctamente. Ya puedes consultar tus pedidos, cotizaciones y recomendaciones desde un solo lugar.',
                'action_url' => route('ecommerce.storefront.account', [$business->id, $locationId]),
                'action_text' => 'Ir a mi cuenta',
            ]));
        } catch (\Throwable $exception) {
            Log::warning('No se pudo enviar el correo de bienvenida.', ['contact_id' => $contact->id, 'message' => $exception->getMessage()]);
        }
    }

    public function orderEvent(EcommerceOrder $order, string $event, ?string $detail = null): void
    {
        $order->loadMissing(['business', 'contact']);
        $business = $order->business;
        if (! $business) return;

        $labels = [
            'created' => ['Pedido recibido', 'Recibimos tu pedido. Sube el comprobante para que podamos validar el pago.'],
            'payment_proof' => ['Comprobante recibido', 'Tu comprobante fue recibido y está pendiente de revisión.'],
            'payment_approved' => ['Pago aprobado', 'Tu pago fue aprobado y el pedido quedó confirmado.'],
            'payment_rejected' => ['Comprobante observado', 'No pudimos aprobar el comprobante. Puedes enviar uno nuevo desde el detalle del pedido.'],
            'preparing' => ['Pedido en preparación', 'Tu pedido ya se encuentra en preparación.'],
            'ready' => ['Pedido listo', 'Tu pedido está listo. Pronto coordinaremos la entrega.'],
            'completed' => ['Pedido completado', 'Tu pedido fue marcado como completado.'],
            'cancelled' => ['Pedido cancelado', 'El pedido fue cancelado.'],
            'status_changed' => ['Pedido actualizado', 'El estado de tu pedido fue actualizado a: '.$order->status_label.'.'],
        ];
        [$subject, $message] = $labels[$event] ?? $labels['status_changed'];
        if ($detail) $message .= ' '.$detail;

        $url = route('ecommerce.order.success', [$order->business_id, $order->location_id, $order->order_number]);
        $this->notifyAdmins($business, $subject.' #'.$order->order_number, $message, route('ecommerce.orders.show', $order));

        if (! empty($order->customer_email) && $this->customerAllowsOperationalEmail($order) && $this->smtpIsReady($business)) {
            try {
                Notification::route('mail', $order->customer_email)->notify(new EcommerceCustomerMail([
                    'email_settings' => $business->email_settings,
                    'subject' => $subject.' #'.$order->order_number.' - '.$business->name,
                    'greeting' => 'Hola '.$order->customer_name,
                    'message' => $message,
                    'action_url' => $url,
                    'action_text' => 'Ver pedido',
                ]));
            } catch (\Throwable $exception) {
                Log::warning('No se pudo enviar una notificación de pedido por correo.', [
                    'order_id' => $order->id, 'event' => $event, 'message' => $exception->getMessage(),
                ]);
            }
        }
    }

    public function quotationCreated(Business $business, $transaction): void
    {
        $contact = $transaction->contact;
        $this->notifyAdmins($business, 'Nueva cotización #'.$transaction->invoice_no, 'Se generó una nueva cotización desde la tienda.', url('/sells/quotations'));
        if (! $contact || ! $contact->email || ! $this->smtpIsReady($business)) return;
        $preference = EcommerceCustomerPreference::where('business_id', $business->id)->where('contact_id', $contact->id)->first();
        if ($preference && ! $preference->operational_emails) return;

        try {
            Notification::route('mail', $contact->email)->notify(new EcommerceCustomerMail([
                'email_settings' => $business->email_settings,
                'subject' => 'Cotización generada - '.$business->name,
                'greeting' => 'Hola '.$contact->name,
                'message' => 'Tu cotización fue generada correctamente y ya está disponible.',
                'action_url' => app(\App\Utils\TransactionUtil::class)->getInvoiceUrl($transaction->id, $business->id),
                'action_text' => 'Ver cotización',
            ]));
        } catch (\Throwable $exception) {
            Log::warning('No se pudo enviar la cotización por correo.', ['transaction_id' => $transaction->id, 'message' => $exception->getMessage()]);
        }
    }

    public function smtpIsReady(Business $business): bool
    {
        $settings = (array) ($business->email_settings ?? []);
        if (! empty($settings['use_superadmin_settings'])) return true;
        return ! empty($settings['mail_host']) && ! empty($settings['mail_port'])
            && ! empty($settings['mail_from_address']);
    }

    private function customerAllowsOperationalEmail(EcommerceOrder $order): bool
    {
        $preference = EcommerceCustomerPreference::where('business_id', $order->business_id)
            ->where('contact_id', $order->contact_id)->first();
        return ! $preference || $preference->operational_emails;
    }

    private function notifyAdmins(Business $business, string $title, string $message, string $url): void
    {
        try {
            $users = User::where('business_id', $business->id)->where('status', 'active')->get()
                ->filter(fn ($user) => $user->id === $business->owner_id || $user->canAny(['ecommerce.view_orders', 'ecommerce.update_orders']));
            Notification::send($users, new EcommerceAdminAlert([
                'title' => $title, 'message' => $message, 'url' => $url, 'module' => 'ecommerce',
            ]));
        } catch (\Throwable $exception) {
            Log::warning('No se pudo crear la notificación interna de ecommerce.', ['message' => $exception->getMessage()]);
        }
    }
}
