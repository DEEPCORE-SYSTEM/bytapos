<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        \App\Events\TransactionPaymentAdded::class => [
            \App\Listeners\AddAccountTransaction::class,
        ],

        \App\Events\TransactionPaymentUpdated::class => [
            \App\Listeners\UpdateAccountTransaction::class,
        ],

        \App\Events\TransactionPaymentDeleted::class => [
            \App\Listeners\DeleteAccountTransaction::class,
        ],
    ];

    public function boot()
    {
        parent::boot();

        // Monitoreo: inicio, fin y fallos de cada tarea del cron.
        $tasks = \App\Services\Monitoring\ScheduledTaskMonitor::class;
        Event::listen(\Illuminate\Console\Events\ScheduledTaskStarting::class, [$tasks, 'starting']);
        Event::listen(\Illuminate\Console\Events\ScheduledTaskFinished::class, [$tasks, 'finished']);
        Event::listen(\Illuminate\Console\Events\ScheduledTaskFailed::class, [$tasks, 'failed']);
    }
}
