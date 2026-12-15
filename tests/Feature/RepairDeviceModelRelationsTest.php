<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Repair\Entities\DeviceModel;
use Tests\TestCase;

class RepairDeviceModelRelationsTest extends TestCase
{
    public function test_models_load_with_brand_and_device_for_the_listing(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->softDeletes();
        });
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->softDeletes();
        });
        Schema::create('repair_device_models', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('brand_id')->nullable();
            $table->unsignedBigInteger('device_id')->nullable();
        });
        \DB::table('brands')->insert(['id' => 1, 'name' => 'Marca de prueba']);
        \DB::table('categories')->insert(['id' => 1, 'name' => 'Dispositivo de prueba']);
        \DB::table('repair_device_models')->insert([
            ['id' => 1, 'brand_id' => 1, 'device_id' => 1],
            ['id' => 2, 'brand_id' => null, 'device_id' => null],
        ]);

        $models = DeviceModel::with('Brand', 'Device')->orderBy('id')->get();

        $this->assertSame('Marca de prueba', $models[0]->Brand->name);
        $this->assertSame('Dispositivo de prueba', $models[0]->Device->name);
        $this->assertNull($models[1]->Brand);
        $this->assertNull($models[1]->Device);
    }
    public function test_model_action_links_use_the_registered_route_parameter(): void
    {
        foreach (['edit' => '/edit', 'update' => '', 'destroy' => ''] as $method => $suffix) {
            $url = action('\\Modules\\Repair\\Http\\Controllers\\DeviceModelController@'.$method, ['device_model' => 42]);
            $this->assertStringEndsWith('/repair/device-models/42'.$suffix, $url);
        }
    }
}
