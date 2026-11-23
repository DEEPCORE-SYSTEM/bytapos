<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\QueueService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class QueueController extends Controller
{
    public $user;

    public function __construct()
    {
        $this->middleware(['auth', 'SetAuthenticatedUser']);
    }

    public function dashboard()
    {
        $stats = QueueService::getQueueStats();
        $health = QueueService::getQueueHealth();
        
        return view('queue.dashboard', compact('stats', 'health'));
    }

    public function stats(): JsonResponse
    {
        try {
            $stats = QueueService::getQueueStats();
            $health = QueueService::getQueueHealth();
            
            return response()->json([
                'success' => true,
                'data' => [
                    'stats' => $stats,
                    'health' => $health
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error("Failed to get queue stats", [
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error getting queue statistics'
            ], 500);
        }
    }

    public function clear(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'queue' => ['nullable', 'string', 'in:default,high,low'],
            ]);
            $queue = $validated['queue'] ?? null;
            $success = QueueService::clearQueues($queue);
            
            if ($success) {
                $message = $queue 
                    ? "Queue '{$queue}' cleared successfully"
                    : "All queues cleared successfully";
                
                return response()->json([
                    'success' => true,
                    'message' => $message
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to clear queues'
                ], 500);
            }
            
        } catch (\Exception $e) {
            Log::error("Failed to clear queues", [
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error clearing queues'
            ], 500);
        }
    }

    public function retry(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'job_id' => ['nullable', 'integer', 'min:1'],
            ]);
            $jobId = $validated['job_id'] ?? null;
            $success = QueueService::retryFailedJobs($jobId);
            
            if ($success) {
                $message = $jobId 
                    ? "Job {$jobId} retried successfully"
                    : "All failed jobs retried successfully";
                
                return response()->json([
                    'success' => true,
                    'message' => $message
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to retry jobs'
                ], 500);
            }
            
        } catch (\Exception $e) {
            Log::error("Failed to retry jobs", [
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error retrying jobs'
            ], 500);
        }
    }

    public function startWorker(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'queue' => ['nullable', 'string', 'in:default,high,low'],
                'tries' => ['nullable', 'integer', 'min:1', 'max:10'],
                'timeout' => ['nullable', 'integer', 'min:10', 'max:3600'],
            ]);
            $queue = $validated['queue'] ?? 'default';
            $tries = (int) ($validated['tries'] ?? 3);
            $timeout = (int) ($validated['timeout'] ?? 60);

            $command = sprintf(
                '%s %s queue:work redis --queue=%s --tries=%d --timeout=%d',
                escapeshellarg(PHP_BINARY),
                escapeshellarg(base_path('artisan')),
                escapeshellarg($queue),
                $tries,
                $timeout
            );
            
            if (PHP_OS_FAMILY === 'Windows') {
                $command = "start /B \"\" {$command}";
            } else {
                $command = "nohup {$command} > /dev/null 2>&1 &";
            }
            
            exec($command);
            
            Log::info("Queue worker started", [
                'queue' => $queue,
                'tries' => $tries,
                'timeout' => $timeout
            ]);
            
            return response()->json([
                'success' => true,
                'message' => "Worker started for queue '{$queue}'"
            ]);
            
        } catch (\Exception $e) {
            Log::error("Failed to start worker", [
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error starting worker'
            ], 500);
        }
    }

    public function stopWorkers(): JsonResponse
    {
        try {
            Artisan::call('queue:restart');
            
            Log::info("Queue workers restarted");
            
            return response()->json([
                'success' => true,
                'message' => 'Workers restarted successfully'
            ]);
            
        } catch (\Exception $e) {
            Log::error("Failed to restart workers", [
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error restarting workers'
            ], 500);
        }
    }

    public function failedJobs(): JsonResponse
    {
        try {
            $failedJobs = DB::table('failed_jobs')
                ->orderBy('failed_at', 'desc')
                ->limit(50)
                ->get();
            
            return response()->json([
                'success' => true,
                'data' => $failedJobs
            ]);
            
        } catch (\Exception $e) {
            Log::error("Failed to get failed jobs", [
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error getting failed jobs'
            ], 500);
        }
    }

    public function deleteFailedJob(Request $request, $id): JsonResponse
    {
        try {
            $request->merge(['id' => $id]);
            $jobId = (int) $request->validate([
                'id' => ['required', 'integer', 'min:1'],
            ])['id'];
            
            DB::table('failed_jobs')->where('id', $jobId)->delete();
            
            Log::info("Failed job deleted", [
                'job_id' => $jobId
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Failed job deleted successfully'
            ]);
            
        } catch (\Exception $e) {
            Log::error("Failed to delete failed job", [
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error deleting failed job'
            ], 500);
        }
    }

    public function testQueue(Request $request): JsonResponse
    {
        try {
            $user = $this->user;
            $validated = $request->validate([
                'message' => ['nullable', 'string', 'max:1000'],
                'priority' => ['nullable', 'string', 'in:default,high,low'],
            ]);
            $message = $validated['message'] ?? 'Test notification from CorePOS';
            $priority = $validated['priority'] ?? 'default';
            
            $success = QueueService::sendNotification($user, $message, 'test', $priority);
            
            if ($success) {
                return response()->json([
                    'success' => true,
                    'message' => 'Test job queued successfully'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to queue test job'
                ], 500);
            }
            
        } catch (\Exception $e) {
            Log::error("Failed to test queue", [
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error testing queue'
            ], 500);
        }
    }
}
