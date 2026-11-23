<?php

namespace Modules\Facturacion\Entities;

use Illuminate\Database\Eloquent\Model;

class Comprobante extends Model
{
    protected $table = 'facturacion_comprobantes';

    protected $guarded = ['id'];

    protected $casts = [
        'sunat_notes' => 'array',
        'enviado_at' => 'datetime',
        'processing_started_at' => 'datetime',
        'last_attempt_at' => 'datetime',
        'accepted_at' => 'datetime',
        'voided_at' => 'datetime',
        'attempt_count' => 'integer',
    ];

    public function transaction()
    {
        return $this->belongsTo(\App\Models\Transaction::class, 'transaction_id');
    }

    public function business()
    {
        return $this->belongsTo(\App\Models\Business::class, 'business_id');
    }

    public function getTipoNombreAttribute(): string
    {
        return match ($this->tipo_doc) {
            '01' => 'Factura',
            '03' => 'Boleta',
            '07' => 'Nota de crédito',
            '08' => 'Nota de débito',
            default => 'Comprobante',
        };
    }

    public function getEstadoBadgeAttribute(): string
    {
        return match ($this->estado) {
            'aceptado' => 'success',
            'aceptado_observado' => 'success',
            'rechazado' => 'danger',
            'envio_incierto' => 'warning',
            'enviando' => 'info',
            'firmado' => 'info',
            'anulado' => 'default',
            'error' => 'warning',
            default => 'secondary',
        };
    }
}
