<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Models\BusinessLocation;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Ecommerce\Entities\EcommerceOrder;
use Modules\Ecommerce\Services\EcommerceOrderWorkflow;
use Modules\Ecommerce\Services\EcommerceNotificationService;
use Modules\Ecommerce\Services\EcommerceAccess;
use Modules\Ecommerce\Utils\EcommerceUtil;

class EcommerceOrderController extends Controller
{
    protected $ecommerceUtil;

    public function __construct(
        EcommerceUtil $ecommerceUtil,
        protected EcommerceOrderWorkflow $orderWorkflow,
        protected EcommerceNotificationService $ecommerceNotifications
    )
    {
        $this->ecommerceUtil = $ecommerceUtil;
    }

    public function index(Request $request)
    {
        $this->authorizeAccess([EcommerceAccess::VIEW_ORDERS]);

        $businessId = (int) session()->get('user.business_id');
        $statusOptions = $this->ecommerceUtil->orderStatusOptions();
        $paymentStatusOptions = $this->ecommerceUtil->paymentStatusOptions();
        $locations = BusinessLocation::where('business_id', $businessId)
            ->active()
            ->orderBy('name')
            ->pluck('name', 'id');

        $baseQuery = EcommerceAccess::restrictOrdersToLocations(EcommerceOrder::forBusiness($businessId), auth()->user())
            ->with(['location', 'contact', 'transaction'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $search = trim((string) $request->input('q'));

                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('order_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_phone', 'like', "%{$search}%")
                        ->orWhere('customer_email', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->input('status'));
            })
            ->when($request->filled('payment_status'), function ($query) use ($request) {
                $query->where('payment_status', $request->input('payment_status'));
            })
            ->when($request->filled('location_id'), function ($query) use ($request) {
                $this->filterByLocation($query, (int) $request->input('location_id'));
            })
            ->when($request->filled('link_status'), function ($query) use ($request) {
                $linkStatus = $request->input('link_status');

                if ($linkStatus === 'linked') {
                    $query->whereNotNull('transaction_id');
                } elseif ($linkStatus === 'unlinked') {
                    $query->whereNull('transaction_id');
                }
            })
            ->when($request->filled('date_from'), function ($query) use ($request) {
                $query->whereDate('placed_at', '>=', $request->input('date_from'));
            })
            ->when($request->filled('date_to'), function ($query) use ($request) {
                $query->whereDate('placed_at', '<=', $request->input('date_to'));
            });

        $summary = [
            'total_orders' => (clone $baseQuery)->count(),
            'total_revenue' => (float) (clone $baseQuery)->sum('total'),
            'linked_orders' => (clone $baseQuery)->whereNotNull('transaction_id')->count(),
            'pending_orders' => (clone $baseQuery)->whereIn('status', ['pending', 'pending_payment', 'payment_review', 'payment_rejected'])->count(),
            'unlinked_orders' => (clone $baseQuery)->whereNull('transaction_id')->count(),
        ];

        $orders = $baseQuery
            ->latest('placed_at')
            ->latest('id')
            ->paginate(20)
            ->appends($request->all());

        $orders->getCollection()->transform(function (EcommerceOrder $order) {
            return $this->ecommerceUtil->syncLinkedTransactionState($order);
        });

        $user = auth()->user();
        $canUpdateStatus = EcommerceAccess::can($user, EcommerceAccess::UPDATE_ORDER_STATUS);
        $canBatchUpdate = EcommerceAccess::can($user, EcommerceAccess::BATCH_UPDATE_STATUS);
        $canCancelOrders = EcommerceAccess::can($user, EcommerceAccess::CANCEL_ORDERS);

        return view('ecommerce::admin.orders.index', compact(
            'canUpdateStatus',
            'canBatchUpdate',
            'canCancelOrders',
            'orders',
            'statusOptions',
            'paymentStatusOptions',
            'locations',
            'summary'
        ));
    }

    public function kanban(Request $request)
    {
        $this->authorizeAccess([EcommerceAccess::VIEW_ORDERS]);

        $businessId = (int) session()->get('user.business_id');
        $statusOptions = $this->ecommerceUtil->orderStatusOptions();
        $paymentStatusOptions = $this->ecommerceUtil->paymentStatusOptions();
        $locations = BusinessLocation::where('business_id', $businessId)
            ->active()
            ->orderBy('name')
            ->pluck('name', 'id');

        $query = EcommerceAccess::restrictOrdersToLocations(EcommerceOrder::forBusiness($businessId), auth()->user())
            ->with(['location', 'contact', 'transaction'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $search = trim((string) $request->input('q'));
                $q->where(function ($subQuery) use ($search) {
                    $subQuery->where('order_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_phone', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('location_id'), function ($q) use ($request) {
                $this->filterByLocation($q, (int) $request->input('location_id'));
            });

        $orders = $query->latest('placed_at')->latest('id')->get();
        $orders->transform(function (EcommerceOrder $order) {
            return $this->ecommerceUtil->syncLinkedTransactionState($order);
        });

        $kanbanColumns = [];
        foreach ($statusOptions as $statusKey => $statusLabel) {
            $kanbanColumns[$statusKey] = [
                'label' => $statusLabel,
                'orders' => $orders->where('status', $statusKey)->values(),
            ];
        }

        $summary = [
            'total_orders' => $orders->count(),
            'total_revenue' => (float) $orders->sum('total'),
            'linked_orders' => $orders->whereNotNull('transaction_id')->count(),
            'pending_orders' => $orders->whereIn('status', ['pending', 'pending_payment', 'payment_review', 'payment_rejected'])->count(),
            'unlinked_orders' => $orders->whereNull('transaction_id')->count(),
        ];

        $user = auth()->user();
        $canUpdateStatus = EcommerceAccess::can($user, EcommerceAccess::UPDATE_ORDER_STATUS);
        $canBatchUpdate = EcommerceAccess::can($user, EcommerceAccess::BATCH_UPDATE_STATUS);
        $canCancelOrders = EcommerceAccess::can($user, EcommerceAccess::CANCEL_ORDERS);

        return view('ecommerce::admin.orders.kanban', compact(
            'canUpdateStatus',
            'canBatchUpdate',
            'canCancelOrders',
            'kanbanColumns',
            'statusOptions',
            'paymentStatusOptions',
            'locations',
            'summary'
        ));
    }

    public function quickUpdateStatus(Request $request, EcommerceOrder $order)
    {
        $this->authorizeAccess([EcommerceAccess::UPDATE_ORDER_STATUS]);
        $this->ensureOrderBelongsToCurrentBusiness($order);

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys($this->ecommerceUtil->orderStatusOptions()))],
        ]);
        $this->authorizeStatusChange($order->status, $validated['status']);

        $order->loadMissing('transaction');
        $newStatus = $validated['status'];
        $this->guardManualStatusTransition($order, $newStatus);
        $order->status = $newStatus;
        $order->status_updated_by = auth()->id();

        $this->syncStatusTimestamps($order, $newStatus, null);
        $this->syncLinkedTransactionOrderState($order);
        $order->save();
        if ($newStatus === 'cancelled') {
            $this->orderWorkflow->release($order);
        }
        $this->ecommerceNotifications->orderEvent($order->fresh(), $newStatus);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'msg' => __('ecommerce::lang.quick_status_updated', [
                    'order' => $order->order_number,
                    'status' => $order->status_label,
                ]),
                'order' => [
                    'id' => $order->id,
                    'status' => $order->status,
                    'status_label' => $order->status_label,
                    'status_badge_class' => $order->status_badge_class,
                ],
            ]);
        }

        return redirect()->back()->with('status', [
            'success' => 1,
            'msg' => __('ecommerce::lang.order_updated_successfully'),
        ]);
    }

    public function batchUpdateStatus(Request $request)
    {
        $this->authorizeAccess([EcommerceAccess::BATCH_UPDATE_STATUS]);
        $businessId = (int) session()->get('user.business_id');

        $validated = $request->validate([
            'order_ids' => 'required|array',
            'order_ids.*' => 'integer',
            'status' => ['required', Rule::in(array_keys($this->ecommerceUtil->orderStatusOptions()))],
        ]);

        $this->authorizeStatusChange(null, $validated['status']);

        $orders = EcommerceAccess::restrictOrdersToLocations(EcommerceOrder::forBusiness($businessId), auth()->user())
            ->whereIn('id', $validated['order_ids'])
            ->get();

        $count = 0;
        foreach ($orders as $order) {
            $this->guardManualStatusTransition($order, $validated['status']);
            $order->status = $validated['status'];
            $order->status_updated_by = auth()->id();
            $this->syncStatusTimestamps($order, $validated['status'], null);
            $this->syncLinkedTransactionOrderState($order);
            $order->save();
            if ($validated['status'] === 'cancelled') {
                $this->orderWorkflow->release($order);
            }
            $this->ecommerceNotifications->orderEvent($order->fresh(), $validated['status']);
            $count++;
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'msg' => __('ecommerce::lang.batch_update_success', ['count' => $count]),
            ]);
        }

        return redirect()->back()->with('status', [
            'success' => 1,
            'msg' => __('ecommerce::lang.batch_update_success', ['count' => $count]),
        ]);
    }

    public function show(EcommerceOrder $order)
    {
        $this->authorizeAccess([EcommerceAccess::VIEW_ORDERS]);
        $this->ensureOrderBelongsToCurrentBusiness($order);

        $order->load(['location', 'contact', 'statusUpdater', 'transaction', 'sales.location', 'sales.transaction', 'reservations']);
        $fulfillmentLocations = \App\Models\BusinessLocation::where('business_id', $order->business_id)
            ->whereIn('id', $order->reservations->pluck('location_id')->unique()->all())
            ->pluck('name', 'id');
        $order = $this->ecommerceUtil->syncLinkedTransactionState($order);

        $statusOptions = $this->ecommerceUtil->orderStatusOptions();
        $paymentStatusOptions = $this->ecommerceUtil->paymentStatusOptions();
        $user = auth()->user();
        $canUpdateOrders = EcommerceAccess::can($user, EcommerceAccess::UPDATE_ORDER_STATUS);
        $canCancelOrders = EcommerceAccess::can($user, EcommerceAccess::CANCEL_ORDERS);
        $canViewPaymentProof = EcommerceAccess::can($user, EcommerceAccess::VIEW_PAYMENT_PROOF);
        $canApprovePayments = EcommerceAccess::can($user, EcommerceAccess::APPROVE_PAYMENTS);
        if (! $canCancelOrders && $order->status !== 'cancelled') {
            unset($statusOptions['cancelled']);
        }

        return view('ecommerce::admin.orders.show', compact(
            'order', 'statusOptions', 'paymentStatusOptions', 'fulfillmentLocations',
            'canUpdateOrders', 'canCancelOrders', 'canViewPaymentProof', 'canApprovePayments'
        ));
    }

    public function update(Request $request, EcommerceOrder $order)
    {
        $this->authorizeAccess([EcommerceAccess::UPDATE_ORDER_STATUS]);
        $this->ensureOrderBelongsToCurrentBusiness($order);

        $this->authorizeStatusChange($order->status, (string) $request->input('status'));
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys($this->ecommerceUtil->orderStatusOptions()))],
            'payment_status' => ['required', Rule::in(array_keys($this->ecommerceUtil->paymentStatusOptions()))],
            'admin_notes' => 'nullable|string|max:2000',
            'cancel_reason' => 'nullable|string|max:1000',
        ]);

        $order->loadMissing('transaction');
        $this->guardManualStatusTransition($order, $validated['status']);
        if (empty($order->transaction_id) && $validated['payment_status'] === 'paid') {
            throw ValidationException::withMessages([
                'payment_status' => 'El pago solo puede marcarse como pagado mediante la aprobación del comprobante.',
            ]);
        }

        $order->status = $validated['status'];
        $order->payment_status = ! empty($order->transaction)
            ? $this->ecommerceUtil->mapTransactionPaymentStatus(\App\Models\Transaction::getPaymentStatus($order->transaction))
            : $validated['payment_status'];
        $order->admin_notes = $validated['admin_notes'] ?? null;
        $order->status_updated_by = auth()->id();

        $this->syncStatusTimestamps($order, $validated['status'], $validated['cancel_reason'] ?? null);
        $this->syncLinkedTransactionOrderState($order);
        $order->save();
        if ($validated['status'] === 'cancelled') {
            $this->orderWorkflow->release($order);
        }
        $this->ecommerceNotifications->orderEvent($order->fresh(), $validated['status']);

        return redirect()
            ->route('ecommerce.orders.show', $order)
            ->with('status', [
                'success' => 1,
                'msg' => __('ecommerce::lang.order_updated_successfully'),
            ]);
    }

    public function downloadPaymentProof(EcommerceOrder $order)
    {
        $this->authorizeAccess([EcommerceAccess::VIEW_PAYMENT_PROOF]);
        $this->ensureOrderBelongsToCurrentBusiness($order);
        $disk = ! empty($order->payment_proof_path) && Storage::disk('private')->exists($order->payment_proof_path)
            ? 'private'
            : 'local';
        abort_if(empty($order->payment_proof_path) || ! Storage::disk($disk)->exists($order->payment_proof_path), 404);

        return Storage::disk($disk)->download($order->payment_proof_path, $order->payment_proof_original_name);
    }

    public function approvePayment(EcommerceOrder $order)
    {
        $this->authorizeAccess([EcommerceAccess::APPROVE_PAYMENTS]);
        $this->ensureOrderBelongsToCurrentBusiness($order);

        try {
            $order = $this->orderWorkflow->approvePayment($order, (int) auth()->id());
        } catch (ValidationException $exception) {
            return redirect()->back()->withErrors($exception->errors());
        } catch (\Throwable $exception) {
            Log::error('No se pudo aprobar el pago del pedido e-commerce.', [
                'order_id' => $order->id,
                'exception' => $exception,
            ]);

            return redirect()->back()->with('status', [
                'success' => 0,
                'msg' => 'No se pudo confirmar la venta. Revisa el inventario contable y vuelve a intentarlo.',
            ]);
        }

        $this->ecommerceNotifications->orderEvent($order, 'payment_approved');

        return redirect()->route('ecommerce.orders.show', $order)->with('status', [
            'success' => 1,
            'msg' => 'Pago aprobado, venta creada y reserva convertida en salida de inventario.',
        ]);
    }

    public function rejectPayment(Request $request, EcommerceOrder $order)
    {
        $this->authorizeAccess([EcommerceAccess::APPROVE_PAYMENTS]);
        $this->ensureOrderBelongsToCurrentBusiness($order);
        $validated = $request->validate(['reason' => 'required|string|max:1000']);

        if ($order->status !== 'payment_review') {
            throw ValidationException::withMessages(['payment' => 'Este comprobante ya fue revisado.']);
        }

        $expiresAt = now()->addHours(24);
        $order->status = 'payment_rejected';
        $order->payment_status = 'failed';
        $order->payment_rejection_reason = $validated['reason'];
        $order->payment_reviewed_at = now();
        $order->payment_reviewed_by = auth()->id();
        $order->reservation_expires_at = $expiresAt;
        $order->status_updated_by = auth()->id();
        $order->save();
        $order->reservations()->where('status', 'active')->update(['expires_at' => $expiresAt, 'updated_at' => now()]);
        $this->ecommerceNotifications->orderEvent($order->fresh(), 'payment_rejected', 'Motivo: '.$validated['reason']);

        return redirect()->route('ecommerce.orders.show', $order)->with('status', [
            'success' => 1,
            'msg' => 'Comprobante rechazado. El cliente podrá enviar uno nuevo durante las próximas 24 horas.',
        ]);
    }

    private function syncStatusTimestamps(EcommerceOrder $order, string $status, ?string $cancelReason): void
    {
        if (in_array($status, ['confirmed', 'preparing', 'ready', 'completed'], true) && empty($order->confirmed_at)) {
            $order->confirmed_at = now();
        }

        if ($status === 'completed' && empty($order->fulfilled_at)) {
            $order->fulfilled_at = now();
        }

        if ($status !== 'completed') {
            $order->fulfilled_at = null;
        }

        if ($status === 'cancelled') {
            $order->cancelled_at = now();
            $order->cancel_reason = $cancelReason;
        } else {
            $order->cancelled_at = null;
            $order->cancel_reason = null;
        }
    }

    private function guardManualStatusTransition(EcommerceOrder $order, string $newStatus): void
    {
        if (empty($order->transaction_id) && in_array($newStatus, ['confirmed', 'preparing', 'ready', 'completed'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Primero debes aprobar el comprobante. Esa acción crea la venta y descuenta el inventario de forma segura.',
            ]);
        }
    }

    private function ensureOrderBelongsToCurrentBusiness(EcommerceOrder $order): void
    {
        abort_if((int) $order->business_id !== (int) session()->get('user.business_id'), 404);
        abort_unless(EcommerceAccess::canSeeOrderLocation(auth()->user(), (int) $order->location_id), 404);
    }

    /** Cancelar un pedido exige su propio permiso, además del de cambiar estado. */
    private function authorizeStatusChange(?string $currentStatus, string $newStatus): void
    {
        if ($newStatus === 'cancelled' && $currentStatus !== 'cancelled') {
            $this->authorizeAccess([EcommerceAccess::CANCEL_ORDERS]);
        }
    }

    private function syncLinkedTransactionOrderState(EcommerceOrder $order): void
    {
        if (empty($order->transaction)) {
            return;
        }

        $shippingStatus = $this->ecommerceUtil->mapOrderStatusToShippingStatus($order->status);

        if (! empty($shippingStatus) && $order->transaction->shipping_status !== $shippingStatus) {
            $order->transaction->shipping_status = $shippingStatus;
        }

        $paymentStatus = $this->ecommerceUtil->mapTransactionPaymentStatus(
            \App\Models\Transaction::getPaymentStatus($order->transaction)
        );
        if ($order->payment_status !== $paymentStatus) {
            $order->payment_status = $paymentStatus;
        }

        if ($order->transaction->isDirty()) {
            $order->transaction->save();
        }

        // Pedido despachado desde varias sucursales: mantener el mismo estado de
        // envío en la venta de cada sucursal.
        if (! empty($shippingStatus)) {
            $order->loadMissing('sales.transaction');
            foreach ($order->sales as $sale) {
                $transaction = $sale->transaction;
                if ($transaction && (int) $transaction->id !== (int) $order->transaction->id && $transaction->shipping_status !== $shippingStatus) {
                    $transaction->shipping_status = $shippingStatus;
                    $transaction->save();
                }
            }
        }
    }

    /**
     * Pedidos de una sucursal: los que tienen ahí su sucursal principal o
     * alguna línea reservada/despachada desde ella.
     */
    private function filterByLocation($query, int $locationId): void
    {
        $query->where(function ($subQuery) use ($locationId) {
            $subQuery->where('location_id', $locationId)
                ->orWhereHas('reservations', fn ($reservationQuery) => $reservationQuery->where('location_id', $locationId));
        });
    }

    private function authorizeAccess(array $abilities = [])
    {
        abort_unless(
            $this->ecommerceUtil->userCanAccess(auth()->user(), $abilities),
            403,
            'Unauthorized action.'
        );
    }
}
