<?php

namespace Modules\Ecommerce\Entities;

use Illuminate\Database\Eloquent\Model;

class EcommerceAiMessage extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['metadata' => 'array'];

    public function conversation()
    {
        return $this->belongsTo(EcommerceAiConversation::class, 'conversation_id');
    }
}
