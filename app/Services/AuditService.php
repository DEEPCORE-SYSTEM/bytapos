<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Utils\SecurityUtil;
use Illuminate\Support\Str;

class AuditService
{
    public function logEvent($action, $entityType, $entityId = null, $data = [], $metadata = [])
    {
        try {
            $user = Auth::user();
            if (!$user) {
                return false;
            }

            $auditData = [
                'user_id' => $user->id,
                'business_id' => $user->business_id,
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'data' => json_encode(SecurityUtil::redactSensitiveData((array) $data)),
                'metadata' => json_encode(SecurityUtil::redactSensitiveData((array) $metadata)),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'url' => SecurityUtil::sanitizeUrlForLog(request()->fullUrl()),
                'method' => request()->method(),
                'created_at' => now(),
                'updated_at' => now()
            ];

            DB::table('audit_logs')->insert($auditData);

            Log::channel('audit')->info('Audit Event', $auditData);

            return true;
        } catch (\Exception $e) {
            Log::error('Error logging audit event: ' . $e->getMessage());
            return false;
        }
    }

    public function logCreate($entityType, $entityId, $data = [])
    {
        return $this->logEvent('create', $entityType, $entityId, $data, [
            'description' => "Created {$entityType} with ID {$entityId}"
        ]);
    }

    public function logUpdate($entityType, $entityId, $oldData = [], $newData = [])
    {
        $changes = $this->getChanges($oldData, $newData);
        
        return $this->logEvent('update', $entityType, $entityId, [
            'old_data' => $oldData,
            'new_data' => $newData,
            'changes' => $changes
        ], [
            'description' => "Updated {$entityType} with ID {$entityId}",
            'changed_fields' => array_keys($changes)
        ]);
    }

    public function logDelete($entityType, $entityId, $data = [])
    {
        return $this->logEvent('delete', $entityType, $entityId, $data, [
            'description' => "Deleted {$entityType} with ID {$entityId}"
        ]);
    }

    public function logLogin($userId, $success = true, $reason = null)
    {
        return $this->logEvent('login', 'user', $userId, [
            'success' => $success,
            'reason' => $reason
        ], [
            'description' => $success ? 'User logged in successfully' : 'Failed login attempt'
        ]);
    }

    public function logLogout($userId)
    {
        return $this->logEvent('logout', 'user', $userId, [], [
            'description' => 'User logged out'
        ]);
    }

    public function logSensitiveAccess($entityType, $entityId, $dataType)
    {
        return $this->logEvent('sensitive_access', $entityType, $entityId, [
            'data_type' => $dataType
        ], [
            'description' => "Accessed sensitive {$dataType} data for {$entityType} {$entityId}"
        ]);
    }

    public function logDataExport($entityType, $filters = [], $format = 'csv')
    {
        return $this->logEvent('data_export', $entityType, null, [
            'filters' => $filters,
            'format' => $format
        ], [
            'description' => "Exported {$entityType} data in {$format} format"
        ]);
    }

    public function logConfigurationChange($configType, $oldValue, $newValue)
    {
        return $this->logEvent('config_change', 'configuration', null, [
            'config_type' => $configType,
            'old_value' => $oldValue,
            'new_value' => $newValue
        ], [
            'description' => "Changed configuration: {$configType}"
        ]);
    }

    public function logFinancialActivity($activityType, $amount, $entityType, $entityId, $details = [])
    {
        return $this->logEvent('financial_activity', $entityType, $entityId, [
            'activity_type' => $activityType,
            'amount' => $amount,
            'details' => $details
        ], [
            'description' => "Financial activity: {$activityType} - Amount: {$amount}"
        ]);
    }

    public function getAuditLogs($businessId, $filters = [], $limit = 50, $offset = 0)
    {
        $query = DB::table('audit_logs')
            ->join('users', 'audit_logs.user_id', '=', 'users.id')
            ->where('audit_logs.business_id', $businessId)
            ->select(
                'audit_logs.*',
                'users.first_name',
                'users.last_name',
                'users.email'
            );

        if (isset($filters['user_id'])) {
            $query->where('audit_logs.user_id', $filters['user_id']);
        }

        if (isset($filters['action'])) {
            $query->where('audit_logs.action', $filters['action']);
        }

        if (isset($filters['entity_type'])) {
            $query->where('audit_logs.entity_type', $filters['entity_type']);
        }

        if (isset($filters['date_from'])) {
            $query->where('audit_logs.created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('audit_logs.created_at', '<=', $filters['date_to']);
        }

        if (isset($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->where('audit_logs.action', 'like', '%' . $searchTerm . '%')
                  ->orWhere('audit_logs.entity_type', 'like', '%' . $searchTerm . '%')
                  ->orWhere('users.first_name', 'like', '%' . $searchTerm . '%')
                  ->orWhere('users.last_name', 'like', '%' . $searchTerm . '%');
            });
        }

        return $query->orderBy('audit_logs.created_at', 'desc')
            ->limit($limit)
            ->offset($offset)
            ->get()
            ->map(function ($log) {
                $log->data = json_decode($log->data, true);
                $log->metadata = json_decode($log->metadata, true);
                return $log;
            });
    }

    public function getAuditStats($businessId, $period = '30_days')
    {
        $dateRange = $this->getDateRange($period);

        $stats = [
            'total_events' => DB::table('audit_logs')
                ->where('business_id', $businessId)
                ->whereBetween('created_at', $dateRange)
                ->count(),
            'events_by_action' => DB::table('audit_logs')
                ->where('business_id', $businessId)
                ->whereBetween('created_at', $dateRange)
                ->select('action', DB::raw('count(*) as count'))
                ->groupBy('action')
                ->get(),
            'events_by_entity' => DB::table('audit_logs')
                ->where('business_id', $businessId)
                ->whereBetween('created_at', $dateRange)
                ->select('entity_type', DB::raw('count(*) as count'))
                ->groupBy('entity_type')
                ->get(),
            'events_by_user' => DB::table('audit_logs')
                ->join('users', 'audit_logs.user_id', '=', 'users.id')
                ->where('audit_logs.business_id', $businessId)
                ->whereBetween('audit_logs.created_at', $dateRange)
                ->select(
                    'users.id',
                    'users.first_name',
                    'users.last_name',
                    DB::raw('count(*) as count')
                )
                ->groupBy('users.id', 'users.first_name', 'users.last_name')
                ->orderBy('count', 'desc')
                ->limit(10)
                ->get(),
            'events_by_day' => DB::table('audit_logs')
                ->where('business_id', $businessId)
                ->whereBetween('created_at', $dateRange)
                ->select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('count(*) as count')
                )
                ->groupBy(DB::raw('DATE(created_at)'))
                ->orderBy('date')
                ->get()
        ];

        return $stats;
    }

    public function getUserActivity($userId, $businessId, $limit = 50)
    {
        return DB::table('audit_logs')
            ->where('user_id', $userId)
            ->where('business_id', $businessId)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($log) {
                $log->data = json_decode($log->data, true);
                $log->metadata = json_decode($log->metadata, true);
                return $log;
            });
    }

    public function getEntityHistory($entityType, $entityId, $businessId)
    {
        return DB::table('audit_logs')
            ->join('users', 'audit_logs.user_id', '=', 'users.id')
            ->where('audit_logs.entity_type', $entityType)
            ->where('audit_logs.entity_id', $entityId)
            ->where('audit_logs.business_id', $businessId)
            ->select(
                'audit_logs.*',
                'users.first_name',
                'users.last_name',
                'users.email'
            )
            ->orderBy('audit_logs.created_at', 'desc')
            ->get()
            ->map(function ($log) {
                $log->data = json_decode($log->data, true);
                $log->metadata = json_decode($log->metadata, true);
                return $log;
            });
    }

    public function detectSuspiciousActivity($businessId, $userId = null)
    {
        $suspiciousActivities = [];

        $failedLogins = DB::table('audit_logs')
            ->where('business_id', $businessId)
            ->where('action', 'login')
            ->where('created_at', '>=', now()->subHour())
            ->whereRaw("JSON_EXTRACT(data, '$.success') = false")
            ->when($userId, function ($query) use ($userId) {
                return $query->where('user_id', $userId);
            })
            ->count();

        if ($failedLogins >= 5) {
            $suspiciousActivities[] = [
                'type' => 'multiple_failed_logins',
                'description' => "Multiple failed login attempts ({$failedLogins} in the last hour)",
                'severity' => 'high'
            ];
        }

        $sensitiveAccess = DB::table('audit_logs')
            ->where('business_id', $businessId)
            ->where('action', 'sensitive_access')
            ->where('created_at', '>=', now()->subDay())
            ->whereRaw("HOUR(created_at) NOT BETWEEN 8 AND 18")
            ->when($userId, function ($query) use ($userId) {
                return $query->where('user_id', $userId);
            })
            ->count();

        if ($sensitiveAccess >= 3) {
            $suspiciousActivities[] = [
                'type' => 'after_hours_sensitive_access',
                'description' => "Sensitive data accessed outside business hours ({$sensitiveAccess} times)",
                'severity' => 'medium'
            ];
        }

        $dataExports = DB::table('audit_logs')
            ->where('business_id', $businessId)
            ->where('action', 'data_export')
            ->where('created_at', '>=', now()->subDay())
            ->when($userId, function ($query) use ($userId) {
                return $query->where('user_id', $userId);
            })
            ->count();

        if ($dataExports >= 5) {
            $suspiciousActivities[] = [
                'type' => 'excessive_data_export',
                'description' => "Excessive data exports ({$dataExports} in the last day)",
                'severity' => 'high'
            ];
        }

        return $suspiciousActivities;
    }

    public function cleanOldLogs(int $businessId, int $days = 365): int
    {
        if ($businessId <= 0) {
            throw new \InvalidArgumentException('A valid business ID is required.');
        }

        if ($days < 30 || $days > 3650) {
            throw new \InvalidArgumentException('Days must be between 30 and 3650.');
        }

        try {
            $cutoffDate = Carbon::now()->subDays($days);

            $deleted = DB::table('audit_logs')
                ->where('business_id', $businessId)
                ->where('created_at', '<', $cutoffDate)
                ->delete();

            Log::info("Audit cleanup: {$deleted} old logs deleted", [
                'business_id' => $businessId,
                'retention_days' => $days,
            ]);

            return $deleted;
        } catch (\Exception $e) {
            Log::error('Error cleaning old audit logs: ' . $e->getMessage());
            return 0;
        }
    }

    public function exportAuditLogs($businessId, $filters = [], $format = 'csv')
    {
        $logs = $this->getAuditLogs($businessId, $filters, 10000, 0);

        if ($format === 'csv') {
            return $this->exportToCSV($logs);
        } elseif ($format === 'json') {
            return $this->exportToJSON($logs);
        }

        throw new \Exception('Unsupported export format');
    }

    private function getChanges($oldData, $newData)
    {
        $changes = [];
        
        foreach ($newData as $key => $newValue) {
            $oldValue = $oldData[$key] ?? null;
            
            if ($oldValue !== $newValue) {
                $changes[$key] = [
                    'old' => $oldValue,
                    'new' => $newValue
                ];
            }
        }
        
        return $changes;
    }

    private function getDateRange($period)
    {
        switch ($period) {
            case '7_days':
                return [now()->subDays(7), now()];
            case '30_days':
                return [now()->subDays(30), now()];
            case '90_days':
                return [now()->subDays(90), now()];
            case '1_year':
                return [now()->subYear(), now()];
            default:
                return [now()->subDays(30), now()];
        }
    }

    private function exportToCSV($logs)
    {
        $filename = 'audit_logs_'.Str::uuid().'.csv';
        $filepath = storage_path('app/exports/' . $filename);
        
        if (!file_exists(dirname($filepath))) {
            mkdir(dirname($filepath), 0755, true);
        }
        
        $file = fopen($filepath, 'w');
        
        fputcsv($file, [
            'ID', 'User', 'Action', 'Entity Type', 'Entity ID', 
            'IP Address', 'User Agent', 'URL', 'Method', 'Created At'
        ]);
        
        foreach ($logs as $log) {
            fputcsv($file, array_map([$this, 'sanitizeSpreadsheetCell'], [
                $log->id,
                $log->first_name . ' ' . $log->last_name,
                $log->action,
                $log->entity_type,
                $log->entity_id,
                $log->ip_address,
                $log->user_agent,
                $log->url,
                $log->method,
                $log->created_at
            ]));
        }
        
        fclose($file);
        chmod($filepath, 0600);
        
        return $filepath;
    }

    private function exportToJSON($logs)
    {
        $filename = 'audit_logs_'.Str::uuid().'.json';
        $filepath = storage_path('app/exports/' . $filename);
        
        if (!file_exists(dirname($filepath))) {
            mkdir(dirname($filepath), 0755, true);
        }
        
        file_put_contents($filepath, json_encode($logs, JSON_PRETTY_PRINT));
        chmod($filepath, 0600);
        
        return $filepath;
    }

    private function sanitizeSpreadsheetCell($value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@]/', $value) ? "'".$value : $value;
    }
}
