<?php

namespace App\Console\Commands;

use App\Utils\ModuleUtil;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class CreateDummyBusiness extends Command
{
    protected $signature = 'pos:dummyBusiness';

    protected $description = 'Creates a dummy business in the application';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        $servername = config('database.connections.mysql.host');
        $username = config('database.connections.mysql.username');
        $password = config('database.connections.mysql.password');
        $db = config('database.connections.mysql.database');

        $conn = mysqli_connect($servername, $username, $password);
        if (! $conn) {
            exit('Connection failed: '.mysqli_connect_error());
        }
        $delete_db = "DROP DATABASE $db";
        if (mysqli_query($conn, $delete_db)) {
            $create_db = "CREATE DATABASE $db";
            mysqli_query($conn, $create_db);
        } else {
            exit('Error deleting db');
        }

        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '512M');

        DB::beginTransaction();

        DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        DB::statement('SET default_storage_engine=INNODB;');


        DB::statement('SET FOREIGN_KEY_CHECKS = 1');

        Artisan::call('cache:clear');
        Artisan::call('migrate', ['--force' => true]);
        Artisan::call('db:seed');
        Artisan::call('db:seed', ['--class' => 'DummyBusinessSeeder']);


        $moduleUtil = new ModuleUtil;
        $moduleUtil->getModuleData('dummy_data');

        if (config('app.env') == 'demo') {
            system('chmod 777 -R /var/www/pos/storage');
        }

        DB::commit();
    }
}
