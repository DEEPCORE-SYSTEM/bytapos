<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Contact;
use App\Models\NotificationTemplate;
use App\Models\Transaction;
use App\Notifications\CustomerNotification;
use App\Notifications\SupplierNotification;
use App\Restaurant\Booking;
use App\Services\NotificationService;
use App\Utils\NotificationUtil;
use App\Utils\TransactionUtil;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Throwable;

class NotificationController extends Controller
{
    protected $notificationService;

    protected $notificationUtil;

    protected $transactionUtil;

    public $user;

    public function __construct(
        NotificationService $notificationService,
        NotificationUtil $notificationUtil,
        TransactionUtil $transactionUtil
    ) {
        $this->notificationService = $notificationService;
        $this->notificationUtil = $notificationUtil;
        $this->transactionUtil = $transactionUtil;
        // The web and API route groups already apply their respective auth
        // guards. Adding plain "auth" here would force API tokens through the
        // web/session guard as well.
        $this->middleware('SetAuthenticatedUser');
    }

    /**
     * Displays the manual notification form for a transaction, booking or contact.
     */
    public function getTemplate($id, $templateFor)
    {
        $this->authorizeManualNotification();

        $businessId = $this->authenticatedBusinessId();
        $notificationDefinitions = array_merge(
            NotificationTemplate::customerNotifications(),
            NotificationTemplate::supplierNotifications(),
            NotificationTemplate::generalNotifications()
        );

        abort_unless(array_key_exists($templateFor, $notificationDefinitions), 404);

        $notification_template = NotificationTemplate::getTemplate($businessId, $templateFor);
        $transaction = null;
        $contact = null;

        if ($templateFor === 'new_booking') {
            $transaction = Booking::where('business_id', $businessId)
                ->whereHas('customer', fn ($query) => $query->where('business_id', $businessId))
                ->with('customer')
                ->findOrFail($id);
            $contact = $transaction->customer;
        } elseif ($templateFor === 'send_ledger') {
            $contact = Contact::where('business_id', $businessId)->findOrFail($id);
        } else {
            $transaction = Transaction::where('business_id', $businessId)
                ->whereHas('contact', fn ($query) => $query->where('business_id', $businessId))
                ->with('contact')
                ->findOrFail($id);
            $contact = $transaction->contact;
        }

        abort_if(empty($contact), 404);

        $template_name = $notificationDefinitions[$templateFor]['name'];
        $tags = $notificationDefinitions[$templateFor]['extra_tags'] ?? [];
        $start_date = request()->input('start_date');
        $end_date = request()->input('end_date');

        return view('notification.show_template')
            ->with(compact(
                'notification_template',
                'transaction',
                'tags',
                'template_name',
                'contact',
                'start_date',
                'end_date'
            ));
    }

    /**
     * Sends a manual email, SMS or WhatsApp notification.
     */
    public function send(Request $request)
    {
        $this->authorizeManualNotification();

        $notAllowed = $this->notificationUtil->notAllowedInDemo();
        if (! empty($notAllowed)) {
            return $notAllowed;
        }

        $customerNotifications = NotificationTemplate::customerNotifications();
        $supplierNotifications = NotificationTemplate::supplierNotifications();
        $allowedTemplates = array_keys(array_merge($customerNotifications, $supplierNotifications));
        $selectedChannels = array_values(array_unique((array) $request->input('notification_type', [])));
        $sendEmail = in_array('email', $selectedChannels, true);
        $sendSms = in_array('sms', $selectedChannels, true);
        $sendWhatsapp = in_array('whatsapp', $selectedChannels, true);

        $validator = Validator::make($request->all(), [
            'template_for' => ['required', Rule::in($allowedTemplates)],
            'transaction_id' => ['required', 'integer'],
            'notification_type' => ['required', 'array', 'min:1'],
            'notification_type.*' => ['required', Rule::in(['email', 'sms', 'whatsapp'])],
            'to_email' => [Rule::requiredIf($sendEmail), 'nullable', 'string', 'max:2000'],
            'subject' => [Rule::requiredIf($sendEmail), 'nullable', 'string', 'max:998'],
            'email_body' => [Rule::requiredIf($sendEmail), 'nullable', 'string'],
            'mobile_number' => [Rule::requiredIf($sendSms || $sendWhatsapp), 'nullable', 'string', 'max:255'],
            'sms_body' => [Rule::requiredIf($sendSms), 'nullable', 'string'],
            'whatsapp_text' => [Rule::requiredIf($sendWhatsapp), 'nullable', 'string'],
            'cc' => ['nullable', 'string', 'max:2000'],
            'bcc' => ['nullable', 'string', 'max:2000'],
            'attach_pdf' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return ['success' => 0, 'msg' => $validator->errors()->first()];
        }

        $emails = $this->parseEmailRecipients($request->input('to_email'));
        $cc = $this->parseEmailRecipients($request->input('cc'));
        $bcc = $this->parseEmailRecipients($request->input('bcc'));

        if ($sendEmail) {
            $emailValidator = Validator::make(
                ['to_email' => $emails, 'cc' => $cc, 'bcc' => $bcc],
                [
                    'to_email' => ['required', 'array', 'min:1'],
                    'to_email.*' => ['required', 'email:rfc'],
                    'cc.*' => ['email:rfc'],
                    'bcc.*' => ['email:rfc'],
                ]
            );

            if ($emailValidator->fails()) {
                return ['success' => 0, 'msg' => $emailValidator->errors()->first()];
            }
        }

        try {
            $businessId = $this->authenticatedBusinessId();
            $business = Business::findOrFail($businessId);
            $templateFor = $request->string('template_for')->toString();
            $transactionId = $request->integer('transaction_id');
            $transaction = null;

            if ($templateFor === 'new_booking') {
                Booking::where('business_id', $businessId)
                    ->whereHas('customer', fn ($query) => $query->where('business_id', $businessId))
                    ->findOrFail($transactionId);
            } else {
                $transaction = Transaction::where('business_id', $businessId)
                    ->whereHas('contact', fn ($query) => $query->where('business_id', $businessId))
                    ->with(['contact', 'payment_lines', 'location'])
                    ->findOrFail($transactionId);
            }

            $data = [
                'to_email' => $emails,
                'subject' => (string) $request->input('subject', ''),
                'email_body' => (string) $request->input('email_body', ''),
                'mobile_number' => (string) $request->input('mobile_number', ''),
                'sms_body' => (string) $request->input('sms_body', ''),
                'notification_type' => $selectedChannels,
                'cc' => $cc,
                'bcc' => $bcc,
                'whatsapp_text' => (string) $request->input('whatsapp_text', ''),
            ];

            $originalData = [
                'email_body' => $data['email_body'],
                'sms_body' => $data['sms_body'],
                'subject' => $data['subject'],
                'whatsapp_text' => $data['whatsapp_text'],
            ];

            if ($templateFor === 'new_booking') {
                $tagReplacedData = $this->notificationUtil->replaceBookingTags(
                    $businessId,
                    $originalData,
                    $transactionId
                );
            } else {
                $tagReplacedData = $this->notificationUtil->replaceTags(
                    $businessId,
                    $originalData,
                    $transaction
                );
            }

            $data['email_body'] = $tagReplacedData['email_body'];
            $data['sms_body'] = $tagReplacedData['sms_body'];
            $data['subject'] = $tagReplacedData['subject'];
            $data['whatsapp_text'] = $tagReplacedData['whatsapp_text'];
            $data['email_settings'] = $business->email_settings ?? [];
            $data['sms_settings'] = $business->sms_settings ?? [];

            $isCustomerNotification = array_key_exists($templateFor, $customerNotifications);
            $notificationClass = $isCustomerNotification
                ? CustomerNotification::class
                : SupplierNotification::class;
            $whatsappLink = '';

            if ($sendEmail) {
                if (
                    $isCustomerNotification
                    && $templateFor === 'new_sale'
                    && $request->boolean('attach_pdf')
                    && ! empty($transaction)
                ) {
                    $data['pdf'] = $this->transactionUtil->getEmailAttachmentForGivenTransaction(
                        $businessId,
                        $transaction->id,
                        true
                    );
                    $data['pdf_name'] = $data['pdf']->title ?: 'INVOICE-'.$transaction->invoice_no.'.pdf';
                }

                Notification::route('mail', $emails)->notify(new $notificationClass($data));

                if (! empty($transaction)) {
                    $this->notificationUtil->activityLog(
                        $transaction,
                        'email_notification_sent',
                        null,
                        [],
                        false,
                        $businessId
                    );
                }
            }

            if ($sendSms) {
                $this->notificationUtil->sendSms($data);

                if (! empty($transaction)) {
                    $this->notificationUtil->activityLog(
                        $transaction,
                        'sms_notification_sent',
                        null,
                        [],
                        false,
                        $businessId
                    );
                }
            }

            if ($sendWhatsapp) {
                if ($this->notificationUtil->isWhatsappCloudApiEnabled()) {
                    $this->notificationUtil->sendWhatsappCloudNotification($data);
                } else {
                    $whatsappLink = $this->notificationUtil->getWhatsappNotificationLink($data);
                }
            }

            $output = ['success' => 1, 'msg' => __('lang_v1.notification_sent_successfully')];
            if (! empty($whatsappLink)) {
                $output['whatsapp_link'] = $whatsappLink;
            }
        } catch (Throwable $exception) {
            Log::emergency(
                'File:'.$exception->getFile().'Line:'.$exception->getLine().'Message:'.$exception->getMessage()
            );

            $message = config('app.debug')
                ? $exception->getMessage()
                : __('messages.something_went_wrong');
            $output = ['success' => 0, 'msg' => $message];
        }

        return $output;
    }

    public function getNotifications(Request $request): JsonResponse
    {
        $businessId = $this->user->business_id;
        $validated = $request->validate([
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'offset' => ['sometimes', 'integer', 'min:0', 'max:1000000'],
        ]);
        $limit = (int) ($validated['limit'] ?? 50);
        $offset = (int) ($validated['offset'] ?? 0);

        try {
            $notifications = $this->notificationService->getBusinessNotifications($businessId, $limit, $offset);

            return response()->json([
                'success' => true,
                'data' => $notifications,
                'pagination' => [
                    'limit' => $limit,
                    'offset' => $offset,
                    'has_more' => $notifications->count() === $limit,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener notificaciones',
                'error' => 'internal_error',
            ], 500);
        }
    }

    public function getUnreadNotifications(Request $request): JsonResponse
    {
        $businessId = $this->user->business_id;
        $userId = $this->user->id;

        try {
            $notifications = $this->notificationService->getUnreadNotifications($businessId, $userId);

            return response()->json([
                'success' => true,
                'data' => $notifications,
                'count' => $notifications->count(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener notificaciones no leídas',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function markAsRead(Request $request, $notificationId): JsonResponse
    {
        $notificationId = filter_var($notificationId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_unless($notificationId, 404);
        abort_unless(DB::table('notifications')
            ->where('id', $notificationId)
            ->where('business_id', $this->user->business_id)
            ->exists(), 404);
        $userId = $this->user->id;

        try {
            $this->notificationService->markAsRead($notificationId, $userId);

            return response()->json([
                'success' => true,
                'message' => 'Notificación marcada como leída',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al marcar notificación como leída',
                'error' => 'internal_error',
            ], 500);
        }
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $businessId = $this->user->business_id;
        $userId = $this->user->id;

        try {
            $notifications = $this->notificationService->getUnreadNotifications($businessId, $userId);

            foreach ($notifications as $notification) {
                $this->notificationService->markAsRead($notification->id, $userId);
            }

            return response()->json([
                'success' => true,
                'message' => 'Todas las notificaciones marcadas como leídas',
                'count' => $notifications->count(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al marcar todas las notificaciones como leídas',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function subscribeToPush(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'endpoint' => ['required', 'url:https', 'max:2048'],
            'p256dh_key' => ['required', 'string', 'max:512'],
            'auth_key' => ['required', 'string', 'max:512'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos de suscripción inválidos',
                'errors' => $validator->errors(),
            ], 400);
        }

        $userId = $this->user->id;

        try {
            $existingSubscription = DB::table('push_subscriptions')
                ->where('endpoint', $request->endpoint)
                ->first();

            if ($existingSubscription) {
                if ((int) $existingSubscription->user_id !== (int) $userId) {
                    return response()->json([
                        'success' => false,
                        'message' => 'La suscripción ya pertenece a otro usuario.',
                    ], 409);
                }
                DB::table('push_subscriptions')
                    ->where('id', $existingSubscription->id)
                    ->update([
                        'user_id' => $userId,
                        'p256dh_key' => $request->p256dh_key,
                        'auth_key' => $request->auth_key,
                        'active' => true,
                        'last_used_at' => now(),
                        'updated_at' => now(),
                    ]);
            } else {
                DB::table('push_subscriptions')->insert([
                    'user_id' => $userId,
                    'endpoint' => $request->endpoint,
                    'p256dh_key' => $request->p256dh_key,
                    'auth_key' => $request->auth_key,
                    'active' => true,
                    'last_used_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Suscripción push creada exitosamente',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al crear suscripción push',
                'error' => 'internal_error',
            ], 500);
        }
    }

    public function unsubscribeFromPush(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'endpoint' => ['required', 'url:https', 'max:2048'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Endpoint requerido',
                'errors' => $validator->errors(),
            ], 400);
        }

        try {
            DB::table('push_subscriptions')
                ->where('endpoint', $request->endpoint)
                ->where('user_id', $this->user->id)
                ->update([
                    'active' => false,
                    'updated_at' => now(),
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Suscripción push cancelada',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cancelar suscripción push',
                'error' => 'internal_error',
            ], 500);
        }
    }

    public function getNotificationSettings(Request $request): JsonResponse
    {
        $userId = $this->user->id;

        try {
            $settings = DB::table('user_notification_settings')
                ->where('user_id', $userId)
                ->first();

            if (! $settings) {
                $settings = (object) [
                    'push_notifications_enabled' => true,
                    'email_notifications_enabled' => false,
                    'sms_notifications_enabled' => false,
                    'notification_types' => json_encode([
                        'new_sale' => true,
                        'low_stock' => true,
                        'payment_received' => true,
                        'new_customer' => false,
                        'goal_achieved' => true,
                        'backup_completed' => false,
                        'system_error' => true,
                    ]),
                    'quiet_hours' => json_encode([
                        'enabled' => false,
                        'start' => '22:00',
                        'end' => '08:00',
                    ]),
                ];
            } else {
                $settings->notification_types = json_decode($settings->notification_types, true);
                $settings->quiet_hours = json_decode($settings->quiet_hours, true);
            }

            return response()->json([
                'success' => true,
                'data' => $settings,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener configuraciones de notificaciones',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function updateNotificationSettings(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'push_notifications_enabled' => 'boolean',
            'email_notifications_enabled' => 'boolean',
            'sms_notifications_enabled' => 'boolean',
            'notification_types' => 'array',
            'quiet_hours' => 'array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos de configuración inválidos',
                'errors' => $validator->errors(),
            ], 400);
        }

        $userId = $this->user->id;

        try {
            $settingsData = [
                'user_id' => $userId,
                'push_notifications_enabled' => $request->get('push_notifications_enabled', true),
                'email_notifications_enabled' => $request->get('email_notifications_enabled', false),
                'sms_notifications_enabled' => $request->get('sms_notifications_enabled', false),
                'notification_types' => json_encode($request->get('notification_types', [])),
                'quiet_hours' => json_encode($request->get('quiet_hours', [])),
                'updated_at' => now(),
            ];

            $existing = DB::table('user_notification_settings')
                ->where('user_id', $userId)
                ->first();

            if ($existing) {
                DB::table('user_notification_settings')
                    ->where('user_id', $userId)
                    ->update($settingsData);
            } else {
                $settingsData['created_at'] = now();
                DB::table('user_notification_settings')->insert($settingsData);
            }

            return response()->json([
                'success' => true,
                'message' => 'Configuraciones de notificaciones actualizadas',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar configuraciones de notificaciones',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function sendTestNotification(Request $request): JsonResponse
    {
        $this->authorizeManualNotification();
        $businessId = $this->user->business_id;
        $userId = $this->user->id;

        try {
            $result = $this->notificationService->sendCustomNotification(
                $businessId,
                'Notificación de Prueba',
                'Esta es una notificación de prueba para verificar que el sistema funciona correctamente.',
                [
                    'test' => true,
                    'user_id' => $userId,
                ],
                'test'
            );

            if ($result) {
                return response()->json([
                    'success' => true,
                    'message' => 'Notificación de prueba enviada',
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'No se pudo enviar la notificación de prueba',
                ], 500);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al enviar notificación de prueba',
                'error' => 'internal_error',
            ], 500);
        }
    }

    public function getNotificationStats(Request $request): JsonResponse
    {
        $businessId = $this->user->business_id;
        $userId = $this->user->id;

        try {
            $stats = [
                'total_notifications' => DB::table('notifications')
                    ->where('business_id', $businessId)
                    ->count(),
                'unread_notifications' => $this->notificationService->getUnreadNotifications($businessId, $userId)->count(),
                'notifications_today' => DB::table('notifications')
                    ->where('business_id', $businessId)
                    ->whereDate('created_at', today())
                    ->count(),
                'notifications_this_week' => DB::table('notifications')
                    ->where('business_id', $businessId)
                    ->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
                    ->count(),
                'push_subscriptions' => DB::table('push_subscriptions')
                    ->where('user_id', $userId)
                    ->where('active', true)
                    ->count(),
            ];

            return response()->json([
                'success' => true,
                'data' => $stats,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener estadísticas de notificaciones',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function cleanOldNotifications(Request $request): JsonResponse
    {
        $this->authorizeNotificationAdministration();
        $validator = Validator::make($request->all(), [
            'days' => ['sometimes', 'integer', 'min:1', 'max:3650'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos de validación inválidos',
                'errors' => $validator->errors(),
            ], 400);
        }

        $businessId = $this->authenticatedBusinessId();
        $days = (int) ($validator->validated()['days'] ?? 30);

        try {
            $deleted = $this->notificationService->cleanOldNotifications($businessId, $days);

            return response()->json([
                'success' => true,
                'message' => "Se eliminaron {$deleted} notificaciones antiguas",
                'deleted_count' => $deleted,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al limpiar notificaciones antiguas',
                'error' => 'internal_error',
            ], 500);
        }
    }

    private function authorizeManualNotification(): void
    {
        abort_if(empty($this->user) || ! $this->user->can('send_notification'), 403, 'Unauthorized action.');
    }

    private function authorizeNotificationAdministration(): void
    {
        $businessId = (int) ($this->user?->business_id ?? 0);
        abort_unless(
            $this->user
                && ($this->user->can('superadmin') || $this->user->hasRole('Admin#'.$businessId)),
            403,
            'Unauthorized action.'
        );
    }

    private function authenticatedBusinessId(): int
    {
        $businessId = (int) ($this->user->business_id ?? 0);

        abort_if($businessId <= 0, 403, 'Unauthorized action.');

        return $businessId;
    }

    private function parseEmailRecipients(?string $recipients): array
    {
        if (empty($recipients)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map('trim', explode(',', $recipients)),
            fn ($email) => $email !== ''
        )));
    }
}
