<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class AuditController extends Controller
{
    protected $auditService;

    public $user;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
        // API routes authenticate with Passport's api guard.
        $this->middleware('SetAuthenticatedUser');
        $this->middleware(function ($request, $next) {
            $businessId = (int) ($this->user?->business_id ?? 0);
            $isBusinessAdmin = $businessId > 0 && $this->user?->hasRole('Admin#'.$businessId);
            abort_unless($this->user && ($isBusinessAdmin || $this->user->can('superadmin')), 403, 'Unauthorized action.');

            return $next($request);
        });
    }

    public function getAuditLogs(Request $request): JsonResponse
    {
        $businessId = $this->user->business_id;
        $validatedPagination = $request->validate([
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'offset' => ['sometimes', 'integer', 'min:0', 'max:1000000'],
            'user_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'action' => ['sometimes', 'nullable', 'string', 'max:100'],
            'entity_type' => ['sometimes', 'nullable', 'string', 'max:100'],
            'date_from' => ['sometimes', 'nullable', 'date'],
            'date_to' => ['sometimes', 'nullable', 'date'],
            'search' => ['sometimes', 'nullable', 'string', 'max:200'],
        ]);
        $limit = (int) ($validatedPagination['limit'] ?? 50);
        $offset = (int) ($validatedPagination['offset'] ?? 0);

        $filters = [
            'user_id' => $validatedPagination['user_id'] ?? null,
            'action' => $validatedPagination['action'] ?? null,
            'entity_type' => $validatedPagination['entity_type'] ?? null,
            'date_from' => $validatedPagination['date_from'] ?? null,
            'date_to' => $validatedPagination['date_to'] ?? null,
            'search' => $validatedPagination['search'] ?? null,
        ];

        $filters = array_filter($filters, function ($value) {
            return $value !== null && $value !== '';
        });

        try {
            $logs = $this->auditService->getAuditLogs($businessId, $filters, $limit, $offset);
            
            return response()->json([
                'success' => true,
                'data' => $logs,
                'pagination' => [
                    'limit' => $limit,
                    'offset' => $offset,
                    'has_more' => $logs->count() === $limit
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener logs de auditoría',
                'error' => 'internal_error'
            ], 500);
        }
    }

    public function getAuditStats(Request $request): JsonResponse
    {
        $businessId = $this->user->business_id;
        $period = $request->validate([
            'period' => ['sometimes', 'in:7_days,30_days,90_days,1_year'],
        ])['period'] ?? '30_days';

        try {
            $stats = $this->auditService->getAuditStats($businessId, $period);
            
            return response()->json([
                'success' => true,
                'data' => $stats,
                'period' => $period
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener estadísticas de auditoría',
                'error' => 'internal_error'
            ], 500);
        }
    }

    public function getUserActivity(Request $request, $userId): JsonResponse
    {
        $businessId = $this->user->business_id;
        abort_unless(filter_var($userId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]), 404);
        $limit = (int) ($request->validate([
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ])['limit'] ?? 50);

        try {
            $activity = $this->auditService->getUserActivity($userId, $businessId, $limit);
            
            return response()->json([
                'success' => true,
                'data' => $activity
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener actividad del usuario',
                'error' => 'internal_error'
            ], 500);
        }
    }

    public function getEntityHistory(Request $request, $entityType, $entityId): JsonResponse
    {
        $businessId = $this->user->business_id;
        abort_unless(is_string($entityType) && preg_match('/^[A-Za-z0-9_.-]{1,100}$/', $entityType), 404);
        abort_unless(is_scalar($entityId) && strlen((string) $entityId) <= 100, 404);

        try {
            $history = $this->auditService->getEntityHistory($entityType, $entityId, $businessId);
            
            return response()->json([
                'success' => true,
                'data' => $history
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener historial de la entidad',
                'error' => 'internal_error'
            ], 500);
        }
    }

    public function detectSuspiciousActivity(Request $request): JsonResponse
    {
        $businessId = $this->user->business_id;
        $userId = $request->validate([
            'user_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ])['user_id'] ?? null;

        try {
            $suspiciousActivities = $this->auditService->detectSuspiciousActivity($businessId, $userId);
            
            return response()->json([
                'success' => true,
                'data' => $suspiciousActivities,
                'count' => count($suspiciousActivities)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al detectar actividad sospechosa',
                'error' => 'internal_error'
            ], 500);
        }
    }

    public function exportAuditLogs(Request $request)
    {
        $businessId = $this->user->business_id;
        $validated = $request->validate([
            'format' => ['sometimes', 'in:csv,json'],
            'user_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'action' => ['sometimes', 'nullable', 'string', 'max:100'],
            'entity_type' => ['sometimes', 'nullable', 'string', 'max:100'],
            'date_from' => ['sometimes', 'nullable', 'date'],
            'date_to' => ['sometimes', 'nullable', 'date', 'after_or_equal:date_from'],
            'search' => ['sometimes', 'nullable', 'string', 'max:200'],
        ]);
        $format = $validated['format'] ?? 'csv';

        $filters = [
            'user_id' => $validated['user_id'] ?? null,
            'action' => $validated['action'] ?? null,
            'entity_type' => $validated['entity_type'] ?? null,
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
            'search' => $validated['search'] ?? null,
        ];

        $filters = array_filter($filters, function ($value) {
            return $value !== null && $value !== '';
        });

        try {
            $filepath = $this->auditService->exportAuditLogs($businessId, $filters, $format);
            $filename = basename($filepath);

            return response()->download($filepath, $filename, [
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ])->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al exportar logs de auditoría',
                'error' => 'internal_error'
            ], 500);
        }
    }

    public function cleanOldLogs(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'days' => 'required|integer|min:30|max:3650',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos de validación inválidos',
                'errors' => $validator->errors(),
            ], 400);
        }

        $businessId = (int) ($this->user->business_id ?? 0);
        abort_if($businessId <= 0, 403, 'Unauthorized action.');
        $days = (int) $validator->validated()['days'];

        try {
            $deleted = $this->auditService->cleanOldLogs($businessId, $days);

            return response()->json([
                'success' => true,
                'message' => "Se eliminaron {$deleted} logs antiguos",
                'deleted_count' => $deleted,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al limpiar logs antiguos',
                'error' => 'internal_error',
            ], 500);
        }
    }

    public function getAuditSummary(Request $request): JsonResponse
    {
        $businessId = $this->user->business_id;

        try {
            $summary = [
                'total_events_today' => DB::table('audit_logs')
                    ->where('business_id', $businessId)
                    ->whereDate('created_at', today())
                    ->count(),
                'total_events_week' => DB::table('audit_logs')
                    ->where('business_id', $businessId)
                    ->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
                    ->count(),
                'total_events_month' => DB::table('audit_logs')
                    ->where('business_id', $businessId)
                    ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                    ->count(),
                'active_users_today' => DB::table('audit_logs')
                    ->where('business_id', $businessId)
                    ->whereDate('created_at', today())
                    ->distinct('user_id')
                    ->count('user_id'),
                'most_common_actions' => DB::table('audit_logs')
                    ->where('business_id', $businessId)
                    ->where('created_at', '>=', now()->subDays(7))
                    ->select('action', DB::raw('count(*) as count'))
                    ->groupBy('action')
                    ->orderBy('count', 'desc')
                    ->limit(5)
                    ->get(),
                'recent_activities' => DB::table('audit_logs')
                    ->join('users', 'audit_logs.user_id', '=', 'users.id')
                    ->where('audit_logs.business_id', $businessId)
                    ->select(
                        'audit_logs.action',
                        'audit_logs.entity_type',
                        'audit_logs.created_at',
                        'users.first_name',
                        'users.last_name'
                    )
                    ->orderBy('audit_logs.created_at', 'desc')
                    ->limit(10)
                    ->get()
            ];
            
            return response()->json([
                'success' => true,
                'data' => $summary
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener resumen de auditoría',
                'error' => 'internal_error'
            ], 500);
        }
    }

    public function getAuditConfig(Request $request): JsonResponse
    {
        $businessId = $this->user->business_id;

        try {
            $config = DB::table('audit_configurations')
                ->where('business_id', $businessId)
                ->first();

            if (!$config) {
                $config = (object) [
                    'enabled' => true,
                    'retention_days' => 365,
                    'log_level' => 'all',
                    'sensitive_fields' => json_encode(['password', 'token', 'api_key']),
                    'excluded_actions' => json_encode([]),
                    'real_time_alerts' => true,
                    'email_alerts' => false,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            } else {
                $config->sensitive_fields = json_decode($config->sensitive_fields, true);
                $config->excluded_actions = json_decode($config->excluded_actions, true);
            }
            
            return response()->json([
                'success' => true,
                'data' => $config
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener configuración de auditoría',
                'error' => 'internal_error'
            ], 500);
        }
    }

    public function updateAuditConfig(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'enabled' => 'boolean',
            'retention_days' => 'integer|min:30|max:3650',
            'log_level' => 'in:all,important,critical',
            'sensitive_fields' => 'array|max:100',
            'sensitive_fields.*' => 'string|max:100',
            'excluded_actions' => 'array|max:100',
            'excluded_actions.*' => 'string|max:100',
            'real_time_alerts' => 'boolean',
            'email_alerts' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos de configuración inválidos',
                'errors' => $validator->errors()
            ], 400);
        }

        $businessId = $this->user->business_id;

        try {
            $configData = [
                'business_id' => $businessId,
                'enabled' => $request->get('enabled', true),
                'retention_days' => $request->get('retention_days', 365),
                'log_level' => $request->get('log_level', 'all'),
                'sensitive_fields' => json_encode($request->get('sensitive_fields', [])),
                'excluded_actions' => json_encode($request->get('excluded_actions', [])),
                'real_time_alerts' => $request->get('real_time_alerts', true),
                'email_alerts' => $request->get('email_alerts', false),
                'updated_at' => now()
            ];

            $existing = DB::table('audit_configurations')
                ->where('business_id', $businessId)
                ->first();

            if ($existing) {
                DB::table('audit_configurations')
                    ->where('business_id', $businessId)
                    ->update($configData);
            } else {
                $configData['created_at'] = now();
                DB::table('audit_configurations')->insert($configData);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Configuración de auditoría actualizada'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar configuración de auditoría',
                'error' => 'internal_error'
            ], 500);
        }
    }
}
