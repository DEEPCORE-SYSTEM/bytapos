<?php

namespace Modules\WhatsApp\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class WhatsAppConnection extends Model
{
    public const MODE_AUTOMATIC = 'automatic';

    public const MODE_MANUAL = 'manual';

    /** Automático con asistente IA (ARIA) que conversa usando los precios del POS. */
    public const MODE_AI_AGENT = 'ai_agent';

    /** Niveles del permiso "ver stock" del asistente IA. */
    public const STOCK_NONE = 'none';

    public const STOCK_AVAILABILITY = 'availability';

    public const STOCK_EXACT = 'exact';

    /**
     * Permisos del asistente IA y sus valores por defecto. Productos, precio,
     * base de conocimiento, aviso y paso a asesor vienen encendidos porque así
     * funcionaba el asistente antes de existir estos permisos.
     */
    public const AI_PERMISSION_DEFAULTS = [
        'search_products' => true,
        'sell_price' => true,
        'stock' => self::STOCK_NONE,
        'hide_out_of_stock' => false,
        'knowledge' => true,
        'notify_staff' => true,
        'handoff' => true,
        'save_customers' => false,
        'create_orders' => false,
        'order_user_id' => null,
        'instructions' => '',
    ];

    /** Largo máximo de las instrucciones propias del agente de WhatsApp. */
    public const AI_INSTRUCTIONS_MAX = 2000;

    protected $table = 'whatsapp_connections';

    protected $guarded = ['id'];

    // Los secretos nunca se serializan (toArray/JSON/logs).
    protected $hidden = ['access_token', 'app_secret', 'verify_token'];

    protected $casts = [
        'is_active' => 'boolean',
        'ai_interpretation' => 'boolean',
        'price_lists' => 'array',
        'ai_permissions' => 'array',
        'access_token' => 'encrypted',
        'app_secret' => 'encrypted',
        'verify_token' => 'encrypted',
        'last_webhook_at' => 'datetime',
    ];

    public static function newWebhookKey(): string
    {
        return Str::random(48);
    }

    public function scopeForBusiness($query, int $businessId)
    {
        return $query->where('business_id', $businessId);
    }

    public function location()
    {
        return $this->belongsTo(\App\Models\BusinessLocation::class, 'location_id');
    }

    public function conversations()
    {
        return $this->hasMany(WhatsAppConversation::class, 'connection_id');
    }

    /** El bot atiende (cotizador o asistente IA). */
    public function isAutomatic(): bool
    {
        return in_array($this->mode, [self::MODE_AUTOMATIC, self::MODE_AI_AGENT], true);
    }

    public function isAiAgent(): bool
    {
        return $this->mode === self::MODE_AI_AGENT;
    }

    /** Permisos del asistente IA, completados con los valores por defecto. */
    public function aiPermissions(): array
    {
        return array_merge(self::AI_PERMISSION_DEFAULTS, array_intersect_key(
            (array) ($this->ai_permissions ?? []),
            self::AI_PERMISSION_DEFAULTS
        ));
    }

    public function aiPermission(string $key): mixed
    {
        return $this->aiPermissions()[$key] ?? null;
    }

    public function aiAllows(string $key): bool
    {
        return (bool) $this->aiPermission($key);
    }

    /** Usuario que figura como creador de los pedidos (borradores) de WhatsApp. */
    public function orderUserId(): ?int
    {
        $id = (int) $this->aiPermission('order_user_id');
        if ($id > 0 && \App\Models\User::where('id', $id)->where('business_id', (int) $this->business_id)->exists()) {
            return $id;
        }

        $owner = (int) \Illuminate\Support\Facades\DB::table('business')->where('id', (int) $this->business_id)->value('owner_id');

        return $owner > 0 ? $owner : null;
    }

    /** "none" | "availability" | "exact" */
    public function aiStockLevel(): string
    {
        $level = (string) $this->aiPermission('stock');

        return in_array($level, [self::STOCK_AVAILABILITY, self::STOCK_EXACT], true) ? $level : self::STOCK_NONE;
    }

    /**
     * Lee un secreto: primero la configuración segura referenciada (variables de
     * entorno del servidor) y, si no hay referencia, el valor cifrado en BD.
     */
    public function secret(string $name): ?string
    {
        if (! in_array($name, ['access_token', 'app_secret', 'verify_token'], true)) {
            return null;
        }

        if (! empty($this->credentials_ref)) {
            $value = config('whatsapp.credentials.'.$this->credentials_ref.'.'.$name);
        } else {
            try {
                $value = $this->getAttribute($name);
            } catch (\Throwable $e) {
                // APP_KEY cambió: el secreto ya no puede descifrarse.
                $value = null;
            }
        }

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function hasSecret(string $name): bool
    {
        return $this->secret($name) !== null;
    }

    /** @return list<string> */
    public function authorizedPriceLists(): array
    {
        return array_values(array_filter(
            array_map('strval', (array) $this->price_lists),
            fn ($v) => $v === 'default' || ctype_digit($v)
        ));
    }

    public function isReadyForTraffic(): bool
    {
        return $this->is_active
            && ! empty($this->phone_number_id)
            && ! empty($this->location_id)
            && $this->hasSecret('access_token')
            && $this->hasSecret('app_secret');
    }
}
