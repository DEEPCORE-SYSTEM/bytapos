<?php

namespace App\Services\Licensing;

enum LicenseState: string
{
    /** Licencia vigente y dentro del periodo offline permitido. */
    case Active = 'active';

    /**
     * Licencia auténtica pero fuera de vigencia (vencida, sin renovar a
     * tiempo o con reloj inconsistente). Se permiten consultas e impresión,
     * se bloquean escrituras comerciales nuevas. Nunca se borran datos.
     */
    case Restricted = 'restricted';
}
