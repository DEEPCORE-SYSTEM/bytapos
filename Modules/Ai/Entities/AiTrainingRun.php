<?php

namespace Modules\Ai\Entities;

use Illuminate\Database\Eloquent\Model;

class AiTrainingRun extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'runtime_synced_at' => 'datetime',
        'training_params' => 'array',
        'runtime_meta' => 'array',
    ];

    public function business()
    {
        return $this->belongsTo(\App\Models\Business::class, 'business_id');
    }

    public function dataset()
    {
        return $this->belongsTo(AiVisionDataset::class, 'dataset_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function scopeForBusiness($query, int $businessId)
    {
        return $query->where('business_id', $businessId);
    }
}
