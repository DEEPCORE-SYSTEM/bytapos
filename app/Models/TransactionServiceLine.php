<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Línea de "Servicio / mano de obra" de una venta. No es un producto.
 */
class TransactionServiceLine extends Model
{
    public const DESCRIPTION = 'Servicio';

    public function getDescriptionAttribute($value): string
    {
        return trim((string) $value) ?: self::DESCRIPTION;
    }

    public const SUNAT_CODE = 'SERV-MO';

    protected $guarded = ['id'];

    protected $casts = [
        'quantity' => 'float',
        'unit_price' => 'float',
        'unit_price_inc_tax' => 'float',
        'item_tax' => 'float',
    ];

    public function transaction()
    {
        return $this->belongsTo(\App\Models\Transaction::class);
    }

    public function line_tax()
    {
        return $this->belongsTo(\App\Models\TaxRate::class, 'tax_id');
    }

    /**
     * Sin descuentos de línea: el precio antes de descuento es el mismo precio.
     */
    public function getUnitPriceBeforeDiscountAttribute(): float
    {
        return (float) $this->unit_price;
    }
}
