<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDocumentColumnToTransactionPaymentsTable extends Migration
{
    public function up()
    {
        Schema::table('transaction_payments', function (Blueprint $table) {
            $table->string('document')->nullable()->after('note');
        });

        $dirs = ['img', 'documents', 'business_logos', 'invoice_logos'];
        foreach ($dirs as $dir) {
            $this->copyFiles($dir);
        }
    }

    public function down()
    {
        Schema::table('transaction_payments', function (Blueprint $table) {
            $table->dropColumn('document');
        });
    }

    private function copyFiles($dir)
    {

        if (! file_exists(storage_path('app/public/'.$dir))) {
            return false;
        }

        $delete = [];
        $files = scandir(storage_path('app/public/'.$dir));
        $source = storage_path('app/public/'.$dir.'/');
        $destination = public_path('uploads/'.$dir.'/');

        if (! file_exists($destination)) {
            @mkdir($destination, 0775, true);
        }
        foreach ($files as $file) {
            if (in_array($file, ['.', '..'])) {
                continue;
            }
            if (file_exists($source.$file) && @copy($source.$file, $destination.$file)) {
                $delete[] = $source.$file;
            }
        }

        foreach ($delete as $file) {
            @unlink($file);
        }
    }
}
