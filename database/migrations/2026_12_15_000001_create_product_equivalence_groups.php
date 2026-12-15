<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_equivalence_groups', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('business_id');
            $table->foreign('business_id')->references('id')->on('business')->cascadeOnDelete();
            $table->timestamps();
        });
        Schema::create('product_equivalence_members', function (Blueprint $table) {
            $table->unsignedInteger('product_id')->primary();
            $table->unsignedInteger('group_id')->index();
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('group_id')->references('id')->on('product_equivalence_groups')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_equivalence_members');
        Schema::dropIfExists('product_equivalence_groups');
    }
};
