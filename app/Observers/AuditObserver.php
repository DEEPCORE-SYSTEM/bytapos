<?php

namespace App\Observers;

use App\Services\Audit\AuditRecorder;
use Illuminate\Database\Eloquent\Model;

/** Envía altas, cambios y bajas de los modelos auditados al AuditRecorder. */
class AuditObserver
{
    public function __construct(private readonly AuditRecorder $recorder) {}

    public function created(Model $model): void
    {
        $this->recorder->record($model, 'created');
    }

    public function updated(Model $model): void
    {
        $this->recorder->record($model, 'updated');
    }

    public function deleted(Model $model): void
    {
        $this->recorder->record($model, 'deleted');
    }
}
