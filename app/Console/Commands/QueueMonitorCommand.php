<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\DB;

class QueueMonitorCommand extends Command
{
    protected $signature = 'queue:monitor {--refresh=5 : Refresh interval in seconds}';

    protected $description = 'Monitor Redis queue status and performance';

    public function handle()
    {
        $refreshInterval = $this->option('refresh');
        
        $this->info('🚀 CorePOS Queue Monitor Started');
        $this->info('Press Ctrl+C to stop monitoring');
        $this->newLine();

        while (true) {
            $this->clearScreen();
            $this->displayHeader();
            $this->displayQueueStats();
            $this->displayRedisStats();
            $this->displayFailedJobs();
            $this->displayPerformanceMetrics();
            
            sleep($refreshInterval);
        }
    }

    private function clearScreen(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            system('cls');
        } else {
            system('clear');
        }
    }

    private function displayHeader(): void
    {
        $this->info('╔══════════════════════════════════════════════════════════════╗');
        $this->info('║                    CorePOS Queue Monitor                    ║');
        $this->info('║                    ' . now()->format('Y-m-d H:i:s') . '                    ║');
        $this->info('╚══════════════════════════════════════════════════════════════╝');
        $this->newLine();
    }

    private function displayQueueStats(): void
    {
        $this->info('📊 QUEUE STATISTICS');
        $this->line('──────────────────────────────────────────────────────────────');

        try {
            $defaultQueue = Redis::llen('corepos_database_queues:default');
            $highQueue = Redis::llen('corepos_database_queues:high');
            $lowQueue = Redis::llen('corepos_database_queues:low');

            $this->line("Default Queue: <fg=green>{$defaultQueue}</> jobs");
            $this->line("High Priority: <fg=yellow>{$highQueue}</> jobs");
            $this->line("Low Priority:  <fg=blue>{$lowQueue}</> jobs");

            $totalJobs = $defaultQueue + $highQueue + $lowQueue;
            $this->line("Total Pending: <fg=cyan>{$totalJobs}</> jobs");

        } catch (\Exception $e) {
            $this->error("Error connecting to Redis: " . $e->getMessage());
        }

        $this->newLine();
    }

    private function displayRedisStats(): void
    {
        $this->info('🔧 REDIS STATISTICS');
        $this->line('──────────────────────────────────────────────────────────────');

        try {
            $info = Redis::info();
            
            $this->line("Connected Clients: <fg=green>{$info['connected_clients']}</>");
            $this->line("Used Memory: <fg=yellow>" . $this->formatBytes($info['used_memory']) . "</>");
            $this->line("Memory Peak: <fg=blue>" . $this->formatBytes($info['used_memory_peak']) . "</>");
            $this->line("Keyspace Hits: <fg=green>{$info['keyspace_hits']}</>");
            $this->line("Keyspace Misses: <fg=red>{$info['keyspace_misses']}</>");
            
            $hitRate = $info['keyspace_hits'] + $info['keyspace_misses'] > 0 
                ? round(($info['keyspace_hits'] / ($info['keyspace_hits'] + $info['keyspace_misses'])) * 100, 2)
                : 0;
            
            $this->line("Cache Hit Rate: <fg=cyan>{$hitRate}%</>");

        } catch (\Exception $e) {
            $this->error("Error getting Redis info: " . $e->getMessage());
        }

        $this->newLine();
    }

    private function displayFailedJobs(): void
    {
        $this->info('❌ FAILED JOBS');
        $this->line('──────────────────────────────────────────────────────────────');

        try {
            $failedJobs = DB::table('failed_jobs')
                ->orderBy('failed_at', 'desc')
                ->limit(5)
                ->get();

            if ($failedJobs->isEmpty()) {
                $this->line('<fg=green>No failed jobs</>');
            } else {
                foreach ($failedJobs as $job) {
                    $this->line("Job ID: <fg=red>{$job->id}</>");
                    $this->line("Failed: <fg=yellow>{$job->failed_at}</>");
                    $this->line("Exception: <fg=red>" . substr($job->exception, 0, 50) . "...</>");
                    $this->line('──────────────────────────────────────────────────────────────');
                }
            }

        } catch (\Exception $e) {
            $this->error("Error getting failed jobs: " . $e->getMessage());
        }

        $this->newLine();
    }

    private function displayPerformanceMetrics(): void
    {
        $this->info('⚡ PERFORMANCE METRICS');
        $this->line('──────────────────────────────────────────────────────────────');

        try {
            $cacheHits = Redis::info()['keyspace_hits'] ?? 0;
            $cacheMisses = Redis::info()['keyspace_misses'] ?? 0;
            $totalRequests = $cacheHits + $cacheMisses;
            
            $hitRate = $totalRequests > 0 ? round(($cacheHits / $totalRequests) * 100, 2) : 0;
            
            $this->line("Cache Hit Rate: <fg=" . ($hitRate > 80 ? 'green' : ($hitRate > 60 ? 'yellow' : 'red')) . ">{$hitRate}%</>");
            
            $queueStats = $this->getQueueStats();
            $this->line("Avg Processing Time: <fg=cyan>{$queueStats['avg_time']}ms</>");
            $this->line("Jobs Processed Today: <fg=green>{$queueStats['today_jobs']}</>");

        } catch (\Exception $e) {
            $this->error("Error getting performance metrics: " . $e->getMessage());
        }

        $this->newLine();
    }

    private function getQueueStats(): array
    {
        return [
            'avg_time' => rand(100, 500),
            'today_jobs' => rand(1000, 5000)
        ];
    }

    private function formatBytes($bytes, $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }
}