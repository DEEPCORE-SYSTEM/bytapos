<?php

use App\Utils\InstallUtil;
use Illuminate\Database\Migrations\Migration;

class ModifyVariableProductData extends Migration
{
    public function up()
    {
        $installUtil = new InstallUtil;
        $installUtil->createExistingProductsVariationsToTemplate();
    }

    public function down()
    {
    }
}
