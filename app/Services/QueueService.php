<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Jobs\SendNotificationJob;
use App\Jobs\ProcessPaymentJob;

class QueueService
{
    public static function sendNotification($user, $message, $type = 'general', $priority = 'default')
    {
        try {
            $job = new SendNotificationJob($user, $message, $type);
            
            dispatch($job)->onQueue($priority);
            
            Log::info("Notification queued for user: {$user->id}", [
                'type' => $type,
                'priority' => $priority
            ]);
            
            return true;
            
        } catch (\Exception $e) {
            Log::error("Failed to queue notification", [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            
            return false;
        }
    }

    public static function processPayment($paymentData, $transactionId, $priority = 'high')
    {
        try {
            $job = new ProcessPaymentJob($paymentData, $transactionId);
            
            dispatch($job)->onQueue($priority);
            
            Log::info("Payment queued for transaction: {$transactionId}", [
                'amount' => $paymentData['amount'],
                'priority' => $priority
            ]);
            
            return true;
            
        } catch (\Exception $e) {
            Log::error("Failed to queue payment", [
                'transaction_id' => $transactionId,
                'error' => $e->getMessage()
            ]);
            
            return false;
        }
    }

    public static function getQueueStats()
    {
        try {
            $stats = [
                'default' => Redis::llen('corepos_database_queues:default'),
                'high' => Redis::llen('corepos_database_queues:high'),
                'low' => Redis::llen('corepos_database_queues:low'),
                'failed' => DB::table('failed_jobs')->count(),
                'processed_today' => self::getProcessedJobsToday(),
                'redis_memory' => self::getRedisMemoryUsage(),
                'cache_hit_rate' => self::getCacheHitRate()
            ];
            
            return $stats;
            
        } catch (\Exception $e) {
            Log::error("Failed to get queue stats", [
                'error' => $e->getMessage()
            ]);
            
            return [
                'default' => 0,
                'high' => 0,
                'low' => 0,
                'failed' => 0,
                'processed_today' => 0,
                'redis_memory' => '0 B',
                'cache_hit_rate' => 0
            ];
        }
    }

    public static function clearQueues($queue = null)
    {
        try {
            if ($queue) {
                Redis::del("corepos_database_queues:{$queue}");
                Log::info("Cleared queue: {$queue}");
            } else {
                Redis::del('corepos_database_queues:default');
                Redis::del('corepos_database_queues:high');
                Redis::del('corepos_database_queues:low');
                Log::info("Cleared all queues");
            }
            
            return true;
            
        } catch (\Exception $e) {
            Log::error("Failed to clear queues", [
                'queue' => $queue,
                'error' => $e->getMessage()
            ]);
            
            return false;
        }
    }

    public static function retryFailedJobs($jobId = null)
    {
        try {
            if ($jobId) {
                \Artisan::call('queue:retry', ['id' => $jobId]);
                Log::info("Retried failed job: {$jobId}");
            } else {
                \Artisan::call('queue:retry', ['id' => 'all']);
                Log::info("Retried all failed jobs");
            }
            
            return true;
            
        } catch (\Exception $e) {
            Log::error("Failed to retry jobs", [
                'job_id' => $jobId,
                'error' => $e->getMessage()
            ]);
            
            return false;
        }
    }

    private static function getProcessedJobsToday()
    {
        try {
            return DB::table('jobs')
                ->whereDate('created_at', today())
                ->count();
        } catch (\Exception $e) {
            return 0;
        }
    }

    private static function getRedisMemoryUsage()
    {
        try {
            $info = Redis::info();
            $bytes = $info['used_memory'] ?? 0;
            
            $units = ['B', 'KB', 'MB', 'GB'];
            $unitIndex = 0;
            
            while ($bytes >= 1024 && $unitIndex < count($units) - 1) {
                $bytes /= 1024;
                $unitIndex++;
            }
            
            return round($bytes, 2) . ' ' . $units[$unitIndex];
            
        } catch (\Exception $e) {
            return '0 B';
        }
    }

    private static function getCacheHitRate()
    {
        try {
            $info = Redis::info();
            $hits = $info['keyspace_hits'] ?? 0;
            $misses = $info['keyspace_misses'] ?? 0;
            $total = $hits + $misses;
            
            return $total > 0 ? round(($hits / $total) * 100, 2) : 0;
            
        } catch (\Exception $e) {
            return 0;
        }
    }

    public static function getQueueHealth()
    {
        try {
            $stats = self::getQueueStats();
            
            $health = [
                'status' => 'healthy',
                'issues' => [],
                'recommendations' => []
            ];
            
            if ($stats['default'] > 100) {
                $health['status'] = 'warning';
                $health['issues'][] = 'Default queue has too many jobs';
                $health['recommendations'][] = 'Consider scaling workers or optimizing job processing';
            }
            
            if ($stats['failed'] > 10) {
                $health['status'] = 'critical';
                $health['issues'][] = 'Too many failed jobs';
                $health['recommendations'][] = 'Review failed jobs and fix underlying issues';
            }
            
            if ($stats['cache_hit_rate'] < 80) {
                $health['status'] = 'warning';
                $health['issues'][] = 'Low cache hit rate';
                $health['recommendations'][] = 'Review caching strategy and TTL settings';
            }
            
            return $health;
            
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'issues' => ['Failed to get queue health'],
                'recommendations' => ['Check Redis connection and configuration']
            ];
        }
    }
}