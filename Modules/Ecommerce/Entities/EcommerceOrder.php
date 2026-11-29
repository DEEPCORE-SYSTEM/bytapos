<?php

namespace Modules\Ecommerce\Entities;

use Illuminate\Database\Eloquent\Model;

class EcommerceOrder extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'items' => 'array',
        'placed_at' => 'datetime',
        'payment_submitted_at' => 'datetime',
        'payment_reviewed_at' => 'datetime',
        'reservation_expires_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'fulfilled_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function business()
    {
        return $this->belongsTo(\App\Models\Business::class, 'business_id');
    }

    public function location()
    {
        return $this->belongsTo(\App\Models\BusinessLocation::class, 'location_id');
    }

    public function contact()
    {
        return $this->belongsTo(\App\Models\Contact::class, 'contact_id');
    }

    public function transaction()
    {
        return $this->belongsTo(\App\Models\Transaction::class, 'transaction_id');
    }

    public function statusUpdater()
    {
        return $this->belongsTo(\App\Models\User::class, 'status_updated_by');
    }

    public function reservations()
    {
        return $this->hasMany(EcommerceInventoryReservation::class, 'ecommerce_order_id');
    }

    /**
     * Ventas por sucursal generadas al aprobar el pago (una por sucursal que despacha).
     */
    public function sales()
    {
        return $this->hasMany(EcommerceOrderSale::class, 'ecommerce_order_id');
    }

    public function paymentReviewer()
    {
        return $this->belongsTo(\App\Models\User::class, 'payment_reviewed_by');
    }

    public function scopeForBusiness($query, int $businessId)
    {
        return $query->where('business_id', $businessId);
    }

    public function getStatusLabelAttribute(): string
    {
        return (string) __('ecommerce::lang.' . $this->status);
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return (string) __('ecommerce::lang.payment_' . $this->payment_status);
    }

    public function getPaymentMethodLabelAttribute(): ?string
    {
        if (empty($this->payment_method)) {
            return null;
        }

        return (string) __('ecommerce::lang.payment_method_' . $this->payment_method);
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'pending_payment' => 'badge text-bg-warning',
            'payment_review' => 'badge text-bg-info',
            'confirmed' => 'badge text-bg-info',
            'preparing' => 'badge text-bg-primary',
            'ready' => 'badge text-bg-warning',
            'completed' => 'label bg-success text-white',
            'cancelled' => 'label bg-secondary text-white',
            default => 'label bg-secondary text-white',
        };
    }

    public function getPaymentStatusBadgeClassAttribute(): string
    {
        return match ($this->payment_status) {
            'paid' => 'label bg-success text-white',
            'partial' => 'badge text-bg-warning',
            'failed' => 'badge text-bg-danger',
            'refunded' => 'label bg-secondary text-white',
            default => 'badge text-bg-info',
        };
    }
}
