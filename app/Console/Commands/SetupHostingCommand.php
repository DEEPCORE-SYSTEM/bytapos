<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Artisan;

class SetupHostingCommand extends Command
{
    protected $signature = 'hosting:setup {--redis-host= : Redis host for hosting} {--redis-password= : Redis password} {--redis-port=6379 : Redis port}';

    protected $description = 'Setup CorePOS for hosting environment with Redis';

    public function handle()
    {
        $this->info('🌐 Setting up CorePOS for Hosting...');
        $this->newLine();

        $redisHost = $this->option('redis-host') ?: $this->ask('Enter Redis host (e.g., localhost, redis.yourhosting.com)');
        $redisPassword = $this->option('redis-password') ?: $this->ask('Enter Redis password (leave empty if none)');
        $redisPort = $this->option('redis-port') ?: $this->ask('Enter Redis port', '6379');

        $this->info('📋 Step 1: Configuring .env for hosting...');
        if ($this->updateEnvForHosting($redisHost, $redisPassword, $redisPort)) {
            $this->info('✅ .env file updated for hosting');
        } else {
            $this->error('❌ Failed to update .env file');
            return;
        }

        $this->info('📋 Step 2: Testing Redis connection...');
        if ($this->testRedisConnection()) {
            $this->info('✅ Redis connection successful');
        } else {
            $this->warn('⚠️  Redis connection failed. Please check your Redis configuration.');
        }

        $this->info('📋 Step 3: Creating failed jobs table...');
        if ($this->createFailedJobsTable()) {
            $this->info('✅ Failed jobs table created');
        } else {
            $this->error('❌ Failed to create failed jobs table');
        }

        $this->info('📋 Step 4: Optimizing for production...');
        $this->optimizeForProduction();

        $this->showHostingInstructions();

        $this->newLine();
        $this->info('🎉 CorePOS is ready for hosting!');
    }

    private function updateEnvForHosting($redisHost, $redisPassword, $redisPort): bool
    {
        $envFile = base_path('.env');
        
        if (!File::exists($envFile)) {
            $this->warn('.env file not found. Creating from .env.example...');
            if (File::exists(base_path('.env.example'))) {
                File::copy(base_path('.env.example'), $envFile);
            } else {
                $this->error('No .env.example file found. Please create .env file manually.');
                return false;
            }
        }

        $envContent = File::get($envFile);
        
        $hostingConfig = [
            'APP_ENV=production',
            'APP_DEBUG=false',
            'LOG_LEVEL=error',
            'REDIS_CLIENT=predis',
            "REDIS_HOST={$redisHost}",
            "REDIS_PASSWORD={$redisPassword}",
            "REDIS_PORT={$redisPort}",
            'REDIS_DB=0',
            'REDIS_CACHE_DB=1',
            'REDIS_SESSION_DB=2',
            'REDIS_QUEUE_DB=3',
            'CACHE_DRIVER=redis',
            'CACHE_PREFIX=corepos_cache',
            'SESSION_DRIVER=redis',
            'SESSION_LIFETIME=120',
            'SESSION_ENCRYPT=true',
            'SESSION_HTTP_ONLY=true',
            'SESSION_SAME_SITE=strict',
            'QUEUE_CONNECTION=redis',
            'REDIS_QUEUE=default'
        ];

        $updated = false;
        
        foreach ($hostingConfig as $config) {
            $key = explode('=', $config)[0];
            
            if (preg_match("/^{$key}=.*/m", $envContent)) {
                $envContent = preg_replace("/^{$key}=.*/m", $config, $envContent);
                $updated = true;
            } else {
                $envContent .= "\n{$config}";
                $updated = true;
            }
        }

        if ($updated) {
            File::put($envFile, $envContent);
            return true;
        }

        return false;
    }

    private function testRedisConnection(): bool
    {
        try {
            $redis = app('redis');
            $result = $redis->ping();
            return $result === 'PONG' || $result === true;
        } catch (\Exception $e) {
            $this->error('Redis connection error: ' . $e->getMessage());
            return false;
        }
    }

    private function createFailedJobsTable(): bool
    {
        try {
            Artisan::call('queue:failed-table');
            Artisan::call('migrate', ['--force' => true]);
            return true;
        } catch (\Exception $e) {
            $this->error('Error creating failed jobs table: ' . $e->getMessage());
            return false;
        }
    }

    private function optimizeForProduction(): void
    {
        try {
            Artisan::call('config:cache');
            Artisan::call('route:cache');
            Artisan::call('view:cache');
            $this->info('✅ Application optimized for production');
        } catch (\Exception $e) {
            $this->warn('Warning: Could not optimize application: ' . $e->getMessage());
        }
    }

    private function showHostingInstructions(): void
    {
        $this->newLine();
        $this->info('📋 Hosting Setup Instructions:');
        $this->newLine();
        
        $this->line('1. Upload all files to your hosting');
        $this->line('2. Set up Redis on your hosting provider');
        $this->line('3. Configure cron jobs for queue workers:');
        $this->line('   * * * * * cd /path/to/corepos && php artisan queue:work redis --daemon');
        $this->line('4. Set up monitoring:');
        $this->line('   Visit: /queue/dashboard');
        $this->line('5. Test the system:');
        $this->line('   php artisan queue:test');
        $this->newLine();
        
        $this->line('📊 Monitoring Commands:');
        $this->line('php artisan queue:stats');
        $this->line('php artisan queue:monitor');
        $this->line('php artisan cache:clear');
        $this->newLine();
        
        $this->line('🔧 Troubleshooting:');
        $this->line('php artisan config:show redis');
        $this->line('php artisan tinker --execute="Redis::ping()"');
    }
}