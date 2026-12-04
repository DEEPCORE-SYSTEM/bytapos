<?php

namespace Modules\WhatsApp\Entities;

use Illuminate\Database\Eloquent\Model;

class WhatsAppConversation extends Model
{
    public const MODE_BOT = 'bot';

    public const MODE_MANUAL = 'manual';

    protected $table = 'whatsapp_conversations';

    protected $guarded = ['id'];

    protected $casts = [
        'needs_attention' => 'boolean',
        'bot_context' => 'array',
        'taken_at' => 'datetime',
        'last_inbound_at' => 'datetime',
        'last_message_at' => 'datetime',
    ];

    public function scopeForBusiness($query, int $businessId)
    {
        return $query->where('whatsapp_conversations.business_id', $businessId);
    }

    public function connection()
    {
        return $this->belongsTo(WhatsAppConnection::class, 'connection_id');
    }

    public function messages()
    {
        return $this->hasMany(WhatsAppMessage::class, 'conversation_id');
    }

    public function assignedUser()
    {
        return $this->belongsTo(\App\Models\User::class, 'assigned_user_id');
    }

    /** Cliente vinculado en Contactos (permiso "Registrar clientes"). */
    public function contact()
    {
        return $this->belongsTo(\App\Models\Contact::class, 'contact_id');
    }

    public function isManual(): bool
    {
        return $this->mode === self::MODE_MANUAL;
    }

    public function withinServiceWindow(): bool
    {
        return $this->last_inbound_at !== null
            && $this->last_inbound_at->gt(now()->subHours((int) config('whatsapp.service_window_hours', 24)));
    }
}
