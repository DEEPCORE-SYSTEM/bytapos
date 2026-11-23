<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

class InstallRedisCommand extends Command
{
    protected $signature = 'redis:install {--force : Force installation even if Redis is already configured}';

    protected $description = 'Install and configure Redis for CorePOS';

    public function handle()
    {
        $this->info('🚀 Installing Redis for CorePOS...');
        $this->newLine();

        if (! $this->option('force') && $this->isRedisConfigured()) {
            $this->warn('Redis appears to be already configured. Use --force to reinstall.');

            return;
        }

        $this->info('📋 Step 1: Checking Redis installation...');
        if (! $this->checkRedisInstallation()) {
            $this->error('Redis is not installed. Please install Redis first.');
            $this->showInstallationInstructions();

            return;
        }
        $this->info('✅ Redis is installed and running');

        $this->info('📋 Step 2: Configuring .env file...');
        if ($this->updateEnvFile()) {
            $this->info('✅ .env file updated successfully');
        } else {
            $this->warn('⚠️  Could not update .env file automatically. Please update manually.');
        }

        $this->info('📋 Step 3: Creating failed jobs table...');
        if ($this->createFailedJobsTable()) {
            $this->info('✅ Failed jobs table created');
        } else {
            $this->error('❌ Failed to create failed jobs table');
        }

        $this->info('📋 Step 4: Testing Redis connection...');
        if ($this->testRedisConnection()) {
            $this->info('✅ Redis connection successful');
        } else {
            $this->error('❌ Redis connection failed');
        }

        $this->info('📋 Step 5: Clearing caches...');
        $this->clearCaches();
        $this->info('✅ Caches cleared');

        $this->showNextSteps();

        $this->newLine();
        $this->info('🎉 Redis installation completed!');
    }

    private function isRedisConfigured(): bool
    {
        $envFile = base_path('.env');

        if (! File::exists($envFile)) {
            return false;
        }

        $envContent = File::get($envFile);

        return strpos($envContent, 'QUEUE_CONNECTION=redis') !== false &&
               strpos($envContent, 'CACHE_DRIVER=redis') !== false;
    }

    private function checkRedisInstallation(): bool
    {
        try {
            $redis = app('redis');
            $redis->ping();

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    private function updateEnvFile(): bool
    {
        $envFile = base_path('.env');

        if (! File::exists($envFile)) {
            $this->warn('.env file not found. Creating from .env.example...');
            if (File::exists(base_path('.env.example'))) {
                File::copy(base_path('.env.example'), $envFile);
            } else {
                $this->error('No .env.example file found. Please create .env file manually.');

                return false;
            }
        }

        $envContent = File::get($envFile);

        $redisConfig = [
            'REDIS_CLIENT=predis',
            'REDIS_HOST=127.0.0.1',
            'REDIS_PASSWORD=null',
            'REDIS_PORT=6379',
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
            'SESSION_SAME_SITE=lax',
            'QUEUE_CONNECTION=redis',
            'REDIS_QUEUE=default',
        ];

        $updated = false;

        foreach ($redisConfig as $config) {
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

    private function createFailedJobsTable(): bool
    {
        try {
            Artisan::call('queue:failed-table');
            Artisan::call('migrate', ['--force' => true]);

            return true;
        } catch (\Exception $e) {
            $this->error('Error creating failed jobs table: '.$e->getMessage());

            return false;
        }
    }

    private function testRedisConnection(): bool
    {
        try {
            $redis = app('redis');
            $result = $redis->ping();

            return $result === 'PONG' || $result === true;
        } catch (\Exception $e) {
            $this->error('Redis connection error: '.$e->getMessage());

            return false;
        }
    }

    private function clearCaches(): void
    {
        try {
            Artisan::call('config:clear');
            Artisan::call('cache:clear');
            Artisan::call('queue:clear');
        } catch (\Exception $e) {
            $this->warn('Warning: Could not clear some caches: '.$e->getMessage());
        }
    }

    private function showInstallationInstructions(): void
    {
        $this->newLine();
        $this->info('📖 Redis Installation Instructions:');
        $this->newLine();

        $this->line('Windows (XAMPP):');
        $this->line('1. Download Redis for Windows from: https://github.com/microsoftarchive/redis/releases');
        $this->line('2. Extract and run redis-server.exe');
        $this->line('3. Or use Docker: docker run -d -p 6379:6379 redis:alpine');
        $this->newLine();

        $this->line('Linux/Ubuntu:');
        $this->line('sudo apt-get update');
        $this->line('sudo apt-get install redis-server');
        $this->line('sudo systemctl start redis-server');
        $this->line('sudo systemctl enable redis-server');
        $this->newLine();

        $this->line('macOS:');
        $this->line('brew install redis');
        $this->line('brew services start redis');
    }

    private function showNextSteps(): void
    {
        $this->newLine();
        $this->info('📋 Next Steps:');
        $this->newLine();

        $this->line('1. Start Redis server:');
        $this->line('   Windows: redis-server.exe');
        $this->line('   Linux: sudo systemctl start redis-server');
        $this->line('   macOS: brew services start redis');
        $this->newLine();

        $this->line('2. Start queue worker:');
        $this->line('   php artisan queue:work redis');
        $this->newLine();

        $this->line('3. Monitor queues:');
        $this->line('   php artisan queue:monitor');
        $this->line('   Or visit: /queue/dashboard');
        $this->newLine();

        $this->line('4. Test queue functionality:');
        $this->line('   php artisan tinker');
        $this->line('   dispatch(new App\\Jobs\\SendNotificationJob($user, "Test message"));');
    }
}
