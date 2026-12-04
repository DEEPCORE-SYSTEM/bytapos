<?php

namespace Modules\Facturacion\Services;

use App\Models\User;

/**
 * Permisos del módulo de Facturación Electrónica.
 *
 * Se usa siempre `$user->can()` porque pasa por Gate::before, que concede todo
 * al rol Admin del negocio; hasAnyPermission() de Spatie no lo hace.
 */
class FacturacionAccess
{
    public const VIEW_ALL = 'facturacion.view_all';
    public const VIEW_OWN = 'facturacion.view_own';
    public const DOWNLOAD = 'facturacion.download';
    public const EMIT_BOLETA = 'facturacion.emit_boleta';
    public const EMIT_FACTURA = 'facturacion.emit_factura';
    public const RESEND = 'facturacion.resend';
    public const RECOVER_CDR = 'facturacion.recover_cdr';
    public const SETTINGS_EMISOR = 'facturacion.settings_emisor';
    public const SETTINGS_SERIES = 'facturacion.settings_series';
    public const SETTINGS_CREDENTIALS = 'facturacion.settings_credentials';

    /** Tipo de comprobante SUNAT => permiso necesario para emitirlo. */
    public const EMIT_BY_TYPE = [
        '01' => self::EMIT_FACTURA,
        '03' => self::EMIT_BOLETA,
    ];

    /** Campos de Ajustes SUNAT agrupados por el permiso que los controla. */
    public const SETTINGS_FIELDS = [
        self::SETTINGS_EMISOR => [
            'ruc', 'razon_social', 'nombre_comercial', 'direccion',
            'ubigeo', 'departamento', 'provincia', 'distrito',
        ],
        self::SETTINGS_SERIES => [
            'serie_factura', 'serie_boleta', 'afectacion_igv_default',
            'unidad_sunat_default', 'campo_placa',
        ],
        self::SETTINGS_CREDENTIALS => [
            'usuario_sol', 'ambiente',
        ],
    ];

    public static function all(): array
    {
        return [
            self::VIEW_ALL, self::VIEW_OWN, self::DOWNLOAD,
            self::EMIT_BOLETA, self::EMIT_FACTURA,
            self::RESEND, self::RECOVER_CDR,
            self::SETTINGS_EMISOR, self::SETTINGS_SERIES, self::SETTINGS_CREDENTIALS,
        ];
    }

    public static function can(?User $user, string $permission): bool
    {
        return $user !== null && ($user->can('superadmin') || $user->can($permission));
    }

    public static function canAny(?User $user, array $permissions): bool
    {
        if ($user === null) {
            return false;
        }

        foreach ($permissions as $permission) {
            if (self::can($user, $permission)) {
                return true;
            }
        }

        return false;
    }

    public static function canViewComprobantes(?User $user): bool
    {
        return self::canAny($user, [self::VIEW_ALL, self::VIEW_OWN]);
    }

    public static function canAccessSettings(?User $user): bool
    {
        return self::canAny($user, array_keys(self::SETTINGS_FIELDS));
    }

    /** Tipos de comprobante electrónico que el usuario puede emitir. */
    public static function emittableTypes(?User $user): array
    {
        return array_keys(array_filter(
            self::EMIT_BY_TYPE,
            fn (string $permission) => self::can($user, $permission)
        ));
    }
}
