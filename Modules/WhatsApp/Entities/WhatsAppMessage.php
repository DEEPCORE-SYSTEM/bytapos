<?php

namespace Modules\WhatsApp\Entities;

use Illuminate\Database\Eloquent\Model;

class WhatsAppMessage extends Model
{
    public const IN = 'in';

    public const OUT = 'out';

    protected $table = 'whatsapp_messages';

    protected $guarded = ['id'];

    public function scopeForBusiness($query, int $businessId)
    {
        return $query->where('whatsapp_messages.business_id', $businessId);
    }

    public function conversation()
    {
        return $this->belongsTo(WhatsAppConversation::class, 'conversation_id');
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }
}
