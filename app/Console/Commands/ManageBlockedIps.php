<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Http\Middleware\IpBlockingMiddleware;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ManageBlockedIps extends Command
{
    protected $signature = 'security:manage-ips 
                            {action : Acción a realizar (list, block, unblock, clear)}
                            {--ip= : IP específica para bloquear/desbloquear}
                            {--reason= : Razón del bloqueo}
                            {--duration=3600 : Duración del bloqueo en segundos}';

    protected $description = 'Gestionar IPs bloqueadas y listas negras';

    public function handle()
    {
        $action = $this->argument('action');
        
        switch ($action) {
            case 'list':
                $this->listBlockedIps();
                break;
            case 'block':
                $this->blockIp();
                break;
            case 'unblock':
                $this->unblockIp();
                break;
            case 'clear':
                $this->clearAllBlockedIps();
                break;
            default:
                $this->error('Acción no válida. Use: list, block, unblock, clear');
                return 1;
        }
        
        return 0;
    }

    protected function listBlockedIps()
    {
        $this->info('IPs Bloqueadas:');
        $this->line('================');
        
        $blockedIps = $this->getBlockedIps();
        
        if (empty($blockedIps)) {
            $this->info('No hay IPs bloqueadas actualmente.');
            return;
        }
        
        $headers = ['IP', 'Razón', 'Bloqueada en', 'Bloqueada hasta'];
        $rows = [];
        
        foreach ($blockedIps as $ip => $info) {
            $rows[] = [
                $ip,
                $info['reason'] ?? 'Desconocida',
                $info['blocked_at'] ?? 'Desconocida',
                $info['blocked_until'] ?? 'Desconocida'
            ];
        }
        
        $this->table($headers, $rows);
    }

    protected function blockIp()
    {
        $ip = $this->option('ip');
        $reason = $this->option('reason') ?? 'Bloqueo manual';
        $duration = (int) $this->option('duration');
        
        if (!$ip) {
            $this->error('Debe especificar una IP con --ip');
            return;
        }
        
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            $this->error('IP no válida');
            return;
        }
        
        $this->blockIpManually($ip, $reason, $duration);
        
        $this->info("IP {$ip} bloqueada exitosamente por {$reason}");
        $this->info("Bloqueo expira en " . gmdate('H:i:s', $duration) . " horas");
    }

    protected function unblockIp()
    {
        $ip = $this->option('ip');
        
        if (!$ip) {
            $this->error('Debe especificar una IP con --ip');
            return;
        }
        
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            $this->error('IP no válida');
            return;
        }
        
        $success = IpBlockingMiddleware::unblockIp($ip);
        
        if ($success) {
            $this->info("IP {$ip} desbloqueada exitosamente");
        } else {
            $this->error("No se pudo desbloquear la IP {$ip}");
        }
    }

    protected function clearAllBlockedIps()
    {
        if (!$this->confirm('¿Está seguro de que desea desbloquear todas las IPs?')) {
            $this->info('Operación cancelada.');
            return;
        }
        
        $blockedIps = $this->getBlockedIps();
        $count = count($blockedIps);
        
        foreach (array_keys($blockedIps) as $ip) {
            IpBlockingMiddleware::unblockIp($ip);
        }
        
        $this->info("Se desbloquearon {$count} IPs exitosamente.");
        
        Log::info('All blocked IPs cleared via artisan command', [
            'cleared_count' => $count,
            'executed_by' => 'artisan_command'
        ]);
    }

    protected function blockIpManually(string $ip, string $reason, int $duration): void
    {
        $blockKey = "ip_blocked_{$ip}";
        $blockInfo = [
            'reason' => $reason,
            'blocked_at' => now()->toISOString(),
            'blocked_until' => now()->addSeconds($duration)->toISOString(),
            'manual_block' => true
        ];
        
        Cache::put($blockKey, $blockInfo, $duration);
        
        Log::info('IP manually blocked', [
            'ip' => $ip,
            'reason' => $reason,
            'duration' => $duration,
            'blocked_by' => 'artisan_command'
        ]);
    }

    protected function getBlockedIps(): array
    {
        $blockedIps = [];
        
        if (config('cache.default') === 'redis') {
            $redis = Cache::getRedis();
            $pattern = 'ip_blocked_*';
            $keys = $redis->keys($pattern);
            
            foreach ($keys as $key) {
                $ip = str_replace('ip_blocked_', '', $key);
                $info = Cache::get($key);
                
                if ($info) {
                    $blockedIps[$ip] = $info;
                }
            }
        }
        
        return $blockedIps;
    }
}
