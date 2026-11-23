<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CacheService
{
    public static function getDashboardMetrics($businessId, $period = 'today')
    {
        $cacheKey = "dashboard_metrics_{$businessId}_{$period}";
        
        return Cache::remember($cacheKey, 300, function () use ($businessId, $period) {
            $metrics = [
                'total_sales' => DB::table('transactions')
                    ->where('business_id', $businessId)
                    ->where('type', 'sell')
                    ->where('status', 'final')
                    ->whereDate('transaction_date', '>=', now()->subDays(30))
                    ->sum('final_total'),
                
                'total_purchases' => DB::table('transactions')
                    ->where('business_id', $businessId)
                    ->where('type', 'purchase')
                    ->whereDate('transaction_date', '>=', now()->subDays(30))
                    ->sum('final_total'),
                
                'active_customers' => DB::table('contacts')
                    ->where('business_id', $businessId)
                    ->where('type', 'customer')
                    ->where('is_active', 1)
                    ->count(),
                
                'total_products' => DB::table('products')
                    ->where('business_id', $businessId)
                    ->where('is_inactive', 0)
                    ->count()
            ];
            
            return $metrics;
        });
    }
    
    public static function getBusinessConfig($businessId)
    {
        $cacheKey = "business_config_{$businessId}";
        
        return Cache::remember($cacheKey, 3600, function () use ($businessId) {
            return DB::table('business')
                ->where('id', $businessId)
                ->first();
        });
    }
    
    public static function getUserPermissions($userId)
    {
        $cacheKey = "user_permissions_{$userId}";
        
        return Cache::remember($cacheKey, 1800, function () use ($userId) {
            $user = DB::table('users')
                ->join('model_has_roles', 'users.id', '=', 'model_has_roles.model_id')
                ->join('roles', 'model_has_roles.role_id', '=', 'roles.id')
                ->join('role_has_permissions', 'roles.id', '=', 'role_has_permissions.role_id')
                ->join('permissions', 'role_has_permissions.permission_id', '=', 'permissions.id')
                ->where('users.id', $userId)
                ->select('permissions.name')
                ->get()
                ->pluck('name')
                ->toArray();
                
            return $user;
        });
    }
    
    public static function clearBusinessCache($businessId)
    {
        Cache::forget("dashboard_metrics_{$businessId}_today");
        Cache::forget("dashboard_metrics_{$businessId}_week");
        Cache::forget("dashboard_metrics_{$businessId}_month");
        Cache::forget("business_config_{$businessId}");
    }
    
    public static function clearUserCache($userId)
    {
        Cache::forget("user_permissions_{$userId}");
    }
}