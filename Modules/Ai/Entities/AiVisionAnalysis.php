<?php

namespace Modules\Ai\Entities;

use Illuminate\Database\Eloquent\Model;

class AiVisionAnalysis extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'image_paths' => 'array',
        'runtime_meta' => 'array',
    ];

    public function business()
    {
        return $this->belongsTo(\App\Models\Business::class, 'business_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function scopeForBusiness($query, int $businessId)
    {
        return $query->where('business_id', $businessId);
    }

    public function scopeForNotable($query, string $notableType, int $notableId)
    {
        return $query->where('notable_type', $notableType)
            ->where('notable_id', $notableId);
    }
}
