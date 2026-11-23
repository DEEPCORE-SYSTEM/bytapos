<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDocumentAndNotesTable extends Migration
{
    public function up()
    {
        Schema::create('document_and_notes', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('business_id')->index();

            $table->integer('notable_id')->index();
            $table->string('notable_type');

            $table->text('heading')->nullable();
            $table->text('description')->nullable();

            $table->boolean('is_private')->default(false);
            $table->integer('created_by')->index();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('document_and_notes');
    }
}
