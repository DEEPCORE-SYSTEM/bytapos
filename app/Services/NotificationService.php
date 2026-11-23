<?php

namespace App\Services;

use App\Models\User;
use App\Models\Business;
use App\Models\Transaction;
use App\Models\Product;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class NotificationService
{
    public function sendNewSaleNotification($transactionId, $businessId)
    {
        try {
            $transaction = Transaction::with(['contact', 'business'])
                ->where('id', $transactionId)
                ->where('business_id', $businessId)
                ->first();

            if (!$transaction) {
                return false;
            }

            $notificationData = [
                'type' => 'new_sale',
                'title' => 'Nueva Venta Realizada',
                'body' => "Venta #{$transaction->invoice_no} por {$transaction->final_total}",
                'data' => [
                    'transaction_id' => $transaction->id,
                    'amount' => $transaction->final_total,
                    'customer_name' => $transaction->contact->name ?? 'Cliente General',
                    'business_id' => $businessId
                ],
                'icon' => '/images/icon-192x192.png',
                'badge' => '/images/badge-72x72.png',
                'actions' => [
                    [
                        'action' => 'view',
                        'title' => 'Ver Detalles',
                        'icon' => '/images/view-icon.png'
                    ],
                    [
                        'action' => 'print',
                        'title' => 'Imprimir',
                        'icon' => '/images/print-icon.png'
                    ]
                ]
            ];

            return $this->sendToBusinessUsers($businessId, $notificationData);
        } catch (\Exception $e) {
            Log::error('Error enviando notificación de nueva venta: ' . $e->getMessage());
            return false;
        }
    }

    public function sendLowStockNotification($productId, $businessId)
    {
        try {
            $product = Product::with(['variations.variation_location_details'])
                ->where('id', $productId)
                ->where('business_id', $businessId)
                ->first();

            if (!$product) {
                return false;
            }

            $lowStockVariations = $product->variations->filter(function ($variation) {
                return $variation->variation_location_details->sum('qty_available') <= 10;
            });

            if ($lowStockVariations->isEmpty()) {
                return false;
            }

            $notificationData = [
                'type' => 'low_stock',
                'title' => 'Stock Bajo Detectado',
                'body' => "El producto '{$product->name}' tiene stock bajo",
                'data' => [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'current_stock' => $lowStockVariations->first()->variation_location_details->sum('qty_available'),
                    'business_id' => $businessId
                ],
                'icon' => '/images/warning-icon.png',
                'badge' => '/images/badge-72x72.png',
                'actions' => [
                    [
                        'action' => 'reorder',
                        'title' => 'Reabastecer',
                        'icon' => '/images/reorder-icon.png'
                    ],
                    [
                        'action' => 'view',
                        'title' => 'Ver Producto',
                        'icon' => '/images/view-icon.png'
                    ]
                ]
            ];

            return $this->sendToBusinessUsers($businessId, $notificationData);
        } catch (\Exception $e) {
            Log::error('Error enviando notificación de stock bajo: ' . $e->getMessage());
            return false;
        }
    }

    public function sendPaymentReceivedNotification($transactionId, $businessId, $amount)
    {
        try {
            $transaction = Transaction::with(['contact'])
                ->where('id', $transactionId)
                ->where('business_id', $businessId)
                ->first();

            if (!$transaction) {
                return false;
            }

            $notificationData = [
                'type' => 'payment_received',
                'title' => 'Pago Recibido',
                'body' => "Pago de {$amount} recibido para la venta #{$transaction->invoice_no}",
                'data' => [
                    'transaction_id' => $transaction->id,
                    'amount' => $amount,
                    'customer_name' => $transaction->contact->name ?? 'Cliente General',
                    'business_id' => $businessId
                ],
                'icon' => '/images/payment-icon.png',
                'badge' => '/images/badge-72x72.png',
                'actions' => [
                    [
                        'action' => 'view',
                        'title' => 'Ver Transacción',
                        'icon' => '/images/view-icon.png'
                    ]
                ]
            ];

            return $this->sendToBusinessUsers($businessId, $notificationData);
        } catch (\Exception $e) {
            Log::error('Error enviando notificación de pago recibido: ' . $e->getMessage());
            return false;
        }
    }

    public function sendNewCustomerNotification($customerId, $businessId)
    {
        try {
            $customer = \App\Models\Contact::where('id', $customerId)
                ->where('business_id', $businessId)
                ->where('type', 'customer')
                ->first();

            if (!$customer) {
                return false;
            }

            $notificationData = [
                'type' => 'new_customer',
                'title' => 'Nuevo Cliente Registrado',
                'body' => "Se ha registrado un nuevo cliente: {$customer->name}",
                'data' => [
                    'customer_id' => $customer->id,
                    'customer_name' => $customer->name,
                    'customer_email' => $customer->email,
                    'business_id' => $businessId
                ],
                'icon' => '/images/customer-icon.png',
                'badge' => '/images/badge-72x72.png',
                'actions' => [
                    [
                        'action' => 'view',
                        'title' => 'Ver Cliente',
                        'icon' => '/images/view-icon.png'
                    ]
                ]
            ];

            return $this->sendToBusinessUsers($businessId, $notificationData);
        } catch (\Exception $e) {
            Log::error('Error enviando notificación de cliente nuevo: ' . $e->getMessage());
            return false;
        }
    }

    public function sendGoalAchievedNotification($businessId, $goalType, $value)
    {
        try {
            $business = Business::find($businessId);
            if (!$business) {
                return false;
            }

            $goalMessages = [
                'daily_sales' => "¡Meta diaria de ventas alcanzada! Total: {$value}",
                'monthly_sales' => "¡Meta mensual de ventas alcanzada! Total: {$value}",
                'customer_count' => "¡Meta de clientes alcanzada! Total: {$value}",
                'transaction_count' => "¡Meta de transacciones alcanzada! Total: {$value}"
            ];

            $notificationData = [
                'type' => 'goal_achieved',
                'title' => '¡Meta Alcanzada!',
                'body' => $goalMessages[$goalType] ?? "Meta {$goalType} alcanzada: {$value}",
                'data' => [
                    'goal_type' => $goalType,
                    'value' => $value,
                    'business_id' => $businessId
                ],
                'icon' => '/images/celebration-icon.png',
                'badge' => '/images/badge-72x72.png',
                'actions' => [
                    [
                        'action' => 'view',
                        'title' => 'Ver Dashboard',
                        'icon' => '/images/dashboard-icon.png'
                    ]
                ]
            ];

            return $this->sendToBusinessUsers($businessId, $notificationData);
        } catch (\Exception $e) {
            Log::error('Error enviando notificación de meta alcanzada: ' . $e->getMessage());
            return false;
        }
    }

    public function sendBackupCompletedNotification($businessId, $backupType = 'automatic')
    {
        try {
            $notificationData = [
                'type' => 'backup_completed',
                'title' => 'Backup Completado',
                'body' => "El backup {$backupType} se ha completado exitosamente",
                'data' => [
                    'backup_type' => $backupType,
                    'business_id' => $businessId,
                    'timestamp' => now()->toISOString()
                ],
                'icon' => '/images/backup-icon.png',
                'badge' => '/images/badge-72x72.png',
                'actions' => [
                    [
                        'action' => 'view',
                        'title' => 'Ver Backups',
                        'icon' => '/images/view-icon.png'
                    ]
                ]
            ];

            return $this->sendToBusinessUsers($businessId, $notificationData);
        } catch (\Exception $e) {
            Log::error('Error enviando notificación de backup completado: ' . $e->getMessage());
            return false;
        }
    }

    public function sendSystemErrorNotification($businessId, $errorMessage, $errorType = 'general')
    {
        try {
            $notificationData = [
                'type' => 'system_error',
                'title' => 'Error del Sistema',
                'body' => "Se ha detectado un error: {$errorMessage}",
                'data' => [
                    'error_type' => $errorType,
                    'error_message' => $errorMessage,
                    'business_id' => $businessId,
                    'timestamp' => now()->toISOString()
                ],
                'icon' => '/images/error-icon.png',
                'badge' => '/images/badge-72x72.png',
                'actions' => [
                    [
                        'action' => 'report',
                        'title' => 'Reportar',
                        'icon' => '/images/report-icon.png'
                    ]
                ]
            ];

            return $this->sendToBusinessUsers($businessId, $notificationData);
        } catch (\Exception $e) {
            Log::error('Error enviando notificación de error del sistema: ' . $e->getMessage());
            return false;
        }
    }

    public function sendCustomNotification($businessId, $title, $body, $data = [], $type = 'custom')
    {
        try {
            $notificationData = [
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'data' => array_merge($data, ['business_id' => $businessId]),
                'icon' => '/images/icon-192x192.png',
                'badge' => '/images/badge-72x72.png'
            ];

            return $this->sendToBusinessUsers($businessId, $notificationData);
        } catch (\Exception $e) {
            Log::error('Error enviando notificación personalizada: ' . $e->getMessage());
            return false;
        }
    }

    private function sendToBusinessUsers($businessId, $notificationData)
    {
        try {
            $users = User::where('business_id', $businessId)
                ->where('status', 'active')
                ->get();

            $results = [];
            foreach ($users as $user) {
                $result = $this->sendToUser($user, $notificationData);
                $results[] = $result;
            }

            $this->saveNotificationToDatabase($businessId, $notificationData);

            return in_array(true, $results);
        } catch (\Exception $e) {
            Log::error('Error enviando notificaciones a usuarios del negocio: ' . $e->getMessage());
            return false;
        }
    }

    private function sendToUser($user, $notificationData)
    {
        try {
            $pushResult = $this->sendPushNotification($user, $notificationData);

            $emailResult = $this->sendEmailNotification($user, $notificationData);

            $smsResult = $this->sendSMSNotification($user, $notificationData);

            return $pushResult || $emailResult || $smsResult;
        } catch (\Exception $e) {
            Log::error('Error enviando notificación a usuario: ' . $e->getMessage());
            return false;
        }
    }

    private function sendPushNotification($user, $notificationData)
    {
        try {
            $subscriptions = DB::table('push_subscriptions')
                ->where('user_id', $user->id)
                ->where('active', true)
                ->get();

            if ($subscriptions->isEmpty()) {
                return false;
            }

            $results = [];
            foreach ($subscriptions as $subscription) {
                $result = $this->sendToPushEndpoint($subscription->endpoint, $notificationData);
                $results[] = $result;
            }

            return in_array(true, $results);
        } catch (\Exception $e) {
            Log::error('Error enviando notificación push: ' . $e->getMessage());
            return false;
        }
    }

    private function sendToPushEndpoint($endpoint, $notificationData)
    {
        try {
            Log::info('Enviando notificación push', [
                'endpoint' => $endpoint,
                'notification' => $notificationData
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Error enviando a endpoint push: ' . $e->getMessage());
            return false;
        }
    }

    private function sendEmailNotification($user, $notificationData)
    {
        try {
            if (!$user->email_notifications_enabled) {
                return false;
            }

            Log::info('Enviando notificación por email', [
                'user_email' => $user->email,
                'notification' => $notificationData
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Error enviando notificación por email: ' . $e->getMessage());
            return false;
        }
    }

    private function sendSMSNotification($user, $notificationData)
    {
        try {
            if (!$user->sms_notifications_enabled || !$user->phone) {
                return false;
            }

            Log::info('Enviando notificación por SMS', [
                'user_phone' => $user->phone,
                'notification' => $notificationData
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Error enviando notificación por SMS: ' . $e->getMessage());
            return false;
        }
    }

    private function saveNotificationToDatabase($businessId, $notificationData)
    {
        try {
            DB::table('notifications')->insert([
                'business_id' => $businessId,
                'type' => $notificationData['type'],
                'title' => $notificationData['title'],
                'body' => $notificationData['body'],
                'data' => json_encode($notificationData['data']),
                'created_at' => now(),
                'updated_at' => now()
            ]);
        } catch (\Exception $e) {
            Log::error('Error guardando notificación en base de datos: ' . $e->getMessage());
        }
    }

    public function getBusinessNotifications($businessId, $limit = 50, $offset = 0)
    {
        try {
            return DB::table('notifications')
                ->where('business_id', $businessId)
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->offset($offset)
                ->get()
                ->map(function ($notification) {
                    $notification->data = json_decode($notification->data, true);
                    return $notification;
                });
        } catch (\Exception $e) {
            Log::error('Error obteniendo notificaciones: ' . $e->getMessage());
            return collect();
        }
    }

    public function markAsRead($notificationId, $userId)
    {
        try {
            DB::table('notification_reads')->insertOrIgnore([
                'notification_id' => $notificationId,
                'user_id' => $userId,
                'read_at' => now()
            ]);
        } catch (\Exception $e) {
            Log::error('Error marcando notificación como leída: ' . $e->getMessage());
        }
    }

    public function getUnreadNotifications($businessId, $userId)
    {
        try {
            return DB::table('notifications as n')
                ->leftJoin('notification_reads as nr', function ($join) use ($userId) {
                    $join->on('n.id', '=', 'nr.notification_id')
                         ->where('nr.user_id', '=', $userId);
                })
                ->where('n.business_id', $businessId)
                ->whereNull('nr.id')
                ->orderBy('n.created_at', 'desc')
                ->select('n.*')
                ->get()
                ->map(function ($notification) {
                    $notification->data = json_decode($notification->data, true);
                    return $notification;
                });
        } catch (\Exception $e) {
            Log::error('Error obteniendo notificaciones no leídas: ' . $e->getMessage());
            return collect();
        }
    }

    public function cleanOldNotifications(int $businessId, int $days = 30): int
    {
        if ($businessId <= 0) {
            throw new \InvalidArgumentException('A valid business ID is required.');
        }

        if ($days < 1 || $days > 3650) {
            throw new \InvalidArgumentException('Days must be between 1 and 3650.');
        }

        try {
            $cutoffDate = Carbon::now()->subDays($days);

            $deleted = DB::table('notifications')
                ->where('business_id', $businessId)
                ->where('created_at', '<', $cutoffDate)
                ->delete();

            Log::info("Limpieza de notificaciones: {$deleted} notificaciones eliminadas", [
                'business_id' => $businessId,
                'retention_days' => $days,
            ]);

            return $deleted;
        } catch (\Exception $e) {
            Log::error('Error limpiando notificaciones antiguas: ' . $e->getMessage());
            return 0;
        }
    }
}
