<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected $commands = [
    ];

    protected function schedule(Schedule $schedule)
    {
        // Latido para el monitoreo: si deja de actualizarse, el cron del servidor no corre.
        $schedule->call(fn () => app(\App\Services\Monitoring\ScheduledTaskMonitor::class)->heartbeat())
            ->everyMinute()
            ->name(\App\Services\Monitoring\ScheduledTaskMonitor::HEARTBEAT_TASK);

        if (is_file(base_path('Modules/Ecommerce/Services/EcommerceOrderWorkflow.php'))) {
            $schedule->command('ecommerce:release-expired-reservations')->everyFifteenMinutes()->withoutOverlapping();
        }
        $schedule->command('facturacion:check-certificates --days=30')->dailyAt('08:00')->withoutOverlapping();
        if (class_exists(\Modules\SecurityAlerts\Console\SendAlerts::class)) {
            $schedule->command('security-alerts:send')->everyMinute()->withoutOverlapping();
        }

        $env = config('app.env');
        $email = config('mail.username');

        if (in_array($env, ['live', 'production'], true)) {
            $schedule->command('backup:run')->dailyAt('23:50');
            $schedule->command('backup:clean')->dailyAt('00:30');
            $schedule->command('backup:monitor')->dailyAt('01:00');

            $schedule->command('pos:generateSubscriptionInvoices')->dailyAt('23:30');
            $schedule->command('pos:updateRewardPoints')->dailyAt('23:45');
        }

        if ($env === 'demo' && ! empty($email)) {
            $schedule->command('pos:dummyBusiness')
                ->cron('0 */3 * * *')
                ->emailOutputTo($email);
        }
    }

    protected function commands()
    {
        $this->load(__DIR__.'/Commands');
        require base_path('routes/console.php');
    }
}
