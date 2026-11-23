<?php

namespace Modules\Project\Entities;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class ProjectTimeLog extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'pjt_project_time_logs';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = ['id'];

    protected static $logUnguarded = true;

    protected static $logOnlyDirty = true;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['project_id', 'project_task_id', 'user_id', 'start_datetime', 'end_datetime', 'note']) // Campos del time log
            ->setDescriptionForEvent(fn(string $eventName) => "Se ha {$eventName} un registro de tiempo del proyecto")
            ->logOnlyDirty(); // Solo guarda cambios, no toda la data
    }

    /**
     * Get the task for time log.
     */
    public function task()
    {
        return $this->belongsTo('Modules\Project\Entities\ProjectTask', 'project_task_id');
    }

    /**
     * Get the user for time log.
     */
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    /**
     * Get the user who added time log.
     */
    public function createdBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Return the project for a time log.
     */
    public function project()
    {
        return $this->belongsTo('Modules\Project\Entities\Project', 'project_id');
    }
}
