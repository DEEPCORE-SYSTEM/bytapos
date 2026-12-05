<?php

namespace App\Services\Monitoring;

use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Event as SchedulingEvent;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Registra cada ejecución del cron (inicio, fin, duración, fallo) para detectar
 * tareas colgadas, fallidas o que dejaron de correr. También guarda el "latido"
 * del scheduler: si deja de actualizarse, el cron del servidor no está corriendo.
 */
class ScheduledTaskMonitor
{
    public const HEARTBEAT_TASK = 'monitor:heartbeat';

    private const HEARTBEAT_KEY = 'monitor:scheduler:heartbeat';

    private const INDEX_KEY = 'monitor:tasks:index';

    public function heartbeat(): void
    {
        Cache::forever(self::HEARTBEAT_KEY, time());
    }

    public function lastHeartbeat(): ?int
    {
        $value = Cache::get(self::HEARTBEAT_KEY);

        return $value === null ? null : (int) $value;
    }

    public function starting(ScheduledTaskStarting $event): void
    {
        $this->record($event->task, fn (array $row) => array_merge($row, [
            'running' => true,
            'started_at' => time(),
        ]));
    }

    public function finished(ScheduledTaskFinished $event): void
    {
        $this->record($event->task, fn (array $row) => array_merge($row, [
            'running' => false,
            'finished_at' => time(),
            'duration_seconds' => round((float) $event->runtime, 2),
            'last_status' => (int) ($event->task->exitCode ?? 0) === 0 ? 'ok' : 'failed',
            'exit_code' => $event->task->exitCode,
            'last_error' => (int) ($event->task->exitCode ?? 0) === 0 ? null : 'Código de salida '.$event->task->exitCode,
        ]));
    }

    public function failed(ScheduledTaskFailed $event): void
    {
        $this->record($event->task, fn (array $row) => array_merge($row, [
            'running' => false,
            'finished_at' => time(),
            'last_status' => 'failed',
            'last_error' => class_basename($event->exception),
        ]));
    }

    /** Estado de todas las tareas que se han visto correr. */
    public function all(): array
    {
        $tasks = [];
        foreach ((array) Cache::get(self::INDEX_KEY, []) as $name) {
            $row = Cache::get($this->taskKey($name));
            if (is_array($row)) {
                $tasks[] = $this->describe($row);
            }
        }

        usort($tasks, fn ($a, $b) => strcmp($a['task'], $b['task']));

        return $tasks;
    }

    /** Nombre legible sin rutas del servidor: "'/usr/bin/php' 'artisan' backup:run" → "backup:run". */
    public static function taskName(SchedulingEvent $task): string
    {
        if ($task instanceof CallbackEvent) {
            return (string) ($task->description ?: 'callback');
        }

        $command = (string) $task->command;
        if (preg_match("/artisan'?\s+(.+)$/", $command, $match)) {
            return trim(str_replace(["'", '"'], '', $match[1]));
        }

        return trim((string) ($task->description ?: basename(strtok($command, ' '))));
    }

    private function describe(array $row): array
    {
        $now = time();
        $running = ! empty($row['running']) && ! empty($row['started_at']);
        $runningMinutes = $running ? (int) floor(($now - (int) $row['started_at']) / 60) : null;
        $base = strtok((string) $row['task'], ' ');
        $limit = (int) (config('monitor.tasks.hung_minutes_by_task.'.$base) ?? config('monitor.tasks.hung_minutes', 30));

        $status = 'ok';
        if ($running && $runningMinutes >= $limit) {
            $status = 'critical';
        } elseif (($row['last_status'] ?? null) === 'failed') {
            $status = 'warning';
        }

        return [
            'task' => $row['task'],
            'status' => $status,
            'schedule' => $row['expression'] ?? null,
            'running' => $running,
            'running_minutes' => $runningMinutes,
            'hung' => $status === 'critical',
            'last_started_at' => isset($row['started_at']) ? date(DATE_ATOM, (int) $row['started_at']) : null,
            'last_finished_at' => isset($row['finished_at']) ? date(DATE_ATOM, (int) $row['finished_at']) : null,
            'last_duration_seconds' => $row['duration_seconds'] ?? null,
            'last_status' => $row['last_status'] ?? null,
            'last_error' => $row['last_error'] ?? null,
        ];
    }

    private function record(SchedulingEvent $task, callable $change): void
    {
        try {
            $name = self::taskName($task);
            if ($name === self::HEARTBEAT_TASK) {
                return;
            }

            $key = $this->taskKey($name);
            $row = (array) Cache::get($key, []);
            $row = $change(array_merge($row, ['task' => $name, 'expression' => $task->expression]));
            Cache::forever($key, $row);

            $index = (array) Cache::get(self::INDEX_KEY, []);
            if (! in_array($name, $index, true)) {
                $index[] = $name;
                Cache::forever(self::INDEX_KEY, $index);
            }
        } catch (Throwable) {
            // El monitoreo nunca debe impedir que corra una tarea.
        }
    }

    private function taskKey(string $name): string
    {
        return 'monitor:task:'.md5($name);
    }
}
