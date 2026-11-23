<?php

namespace Modules\Ecommerce\Entities;

use Illuminate\Database\Eloquent\Model;

class EcommerceAiConversation extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['last_message_at' => 'datetime'];

    public function messages()
    {
        return $this->hasMany(EcommerceAiMessage::class, 'conversation_id');
    }
}
