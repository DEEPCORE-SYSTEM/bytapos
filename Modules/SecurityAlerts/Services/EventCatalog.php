<?php

namespace Modules\SecurityAlerts\Services;

class EventCatalog
{
    public const LABELS = [
        'login' => 'Inicio de sesión',
        'sale_deleted' => 'Venta eliminada',
        'sale_delete_blocked' => 'Intento bloqueado de eliminar comprobante SUNAT',
        'sell_return_created' => 'Devolución de venta creada',
        'sell_return_updated' => 'Devolución de venta modificada',
        'sunat_return_blocked' => 'Devolución SUNAT bloqueada',
    ];
}
