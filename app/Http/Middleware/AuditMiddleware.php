<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Utils\SecurityUtil;

class AuditMiddleware
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);
        
        if ($this->shouldAudit($request)) {
            $this->logAuditEvent($request, $response);
        }
        
        return $response;
    }
    
    private function shouldAudit($request)
    {
        $auditRoutes = [
            'transactions.store',
            'transactions.update',
            'transactions.destroy',
            'products.store',
            'products.update',
            'products.destroy',
            'users.store',
            'users.update',
            'users.destroy',
            'contacts.store',
            'contacts.update',
            'contacts.destroy',
            'business.update',
            'account.store',
            'account.update',
            'account.destroy'
        ];
        
        $routeName = $request->route() ? $request->route()->getName() : null;
        
        return in_array($routeName, $auditRoutes) && Auth::check();
    }
    
    private function logAuditEvent($request, $response)
    {
        $user = Auth::user();
        $routeName = $request->route() ? $request->route()->getName() : 'unknown';
        
        $auditData = [
            'user_id' => $user->id,
            'user_email' => $user->email,
            'business_id' => $user->business_id,
            'action' => $this->getActionDescription($routeName),
            'route' => $routeName,
            'method' => $request->method(),
            'url' => SecurityUtil::sanitizeUrlForLog($request->fullUrl()),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'request_data' => $this->sanitizeData($request->all()),
            'response_status' => $response->getStatusCode(),
            'timestamp' => now()->toISOString()
        ];
        
        Log::channel('audit')->info('Audit Event', $auditData);
        
        $this->saveAuditToDatabase($auditData);
    }
    
    private function getActionDescription($routeName)
    {
        $descriptions = [
            'transactions.store' => 'Crear transacción',
            'transactions.update' => 'Actualizar transacción',
            'transactions.destroy' => 'Eliminar transacción',
            'products.store' => 'Crear producto',
            'products.update' => 'Actualizar producto',
            'products.destroy' => 'Eliminar producto',
            'users.store' => 'Crear usuario',
            'users.update' => 'Actualizar usuario',
            'users.destroy' => 'Eliminar usuario',
            'contacts.store' => 'Crear contacto',
            'contacts.update' => 'Actualizar contacto',
            'contacts.destroy' => 'Eliminar contacto',
            'business.update' => 'Actualizar configuración de negocio',
            'account.store' => 'Crear cuenta',
            'account.update' => 'Actualizar cuenta',
            'account.destroy' => 'Eliminar cuenta'
        ];
        
        return $descriptions[$routeName] ?? 'Acción desconocida';
    }
    
    private function sanitizeData($data)
    {
        return SecurityUtil::redactSensitiveData($data);
    }
    
    private function saveAuditToDatabase($auditData)
    {
        try {
            DB::table('audit_logs')->insert([
                'user_id' => $auditData['user_id'],
                'business_id' => $auditData['business_id'],
                'action' => $auditData['action'],
                'route' => $auditData['route'],
                'method' => $auditData['method'],
                'url' => $auditData['url'],
                'ip_address' => $auditData['ip_address'],
                'user_agent' => $auditData['user_agent'],
                'request_data' => json_encode($auditData['request_data']),
                'response_status' => $auditData['response_status'],
                'created_at' => now(),
                'updated_at' => now()
            ]);
        } catch (\Exception $e) {
            Log::error('Error saving audit log to database: ' . $e->getMessage());
        }
    }
}
