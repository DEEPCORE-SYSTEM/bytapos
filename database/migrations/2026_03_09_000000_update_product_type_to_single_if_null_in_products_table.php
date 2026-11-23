<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

class UpdateProductTypeToSingleIfNullInProductsTable extends Migration
{
    public function up()
    {
        Product::whereNull('type')->update(['type' => 'single']);
    }

    public function down()
    {
    }
}
