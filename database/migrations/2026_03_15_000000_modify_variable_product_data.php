<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ModifyVariableProductData extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $groups = DB::table('product_variations')
                ->join('products', 'products.id', '=', 'product_variations.product_id')
                ->where('products.type', 'variable')
                ->select('product_variations.id', 'product_variations.name', 'products.business_id')
                ->lazyById(1000, 'product_variations.id', 'id');

            foreach ($groups as $group) {
                $templateId = $this->findOrCreateByName(
                    DB::table('variation_templates'),
                    ['business_id' => $group->business_id],
                    $group->name
                );

                DB::table('product_variations')->where('id', $group->id)
                    ->update(['variation_template_id' => $templateId, 'updated_at' => now()]);

                $variations = DB::table('variations')
                    ->where('product_variation_id', $group->id)
                    ->whereNull('deleted_at')
                    ->select('id', 'name')
                    ->lazyById();

                foreach ($variations as $variation) {
                    $valueId = $this->findOrCreateByName(
                        DB::table('variation_value_templates'),
                        ['variation_template_id' => $templateId],
                        $variation->name
                    );

                    DB::table('variations')->where('id', $variation->id)
                        ->update(['variation_value_id' => $valueId, 'updated_at' => now()]);
                }
            }
        });
    }

    private function findOrCreateByName(Builder $table, array $scope, string $name): int
    {
        $id = (clone $table)->where($scope)
            ->whereRaw('LOWER(name) = LOWER(?)', [$name])
            ->orderBy('id')
            ->value('id');

        return $id ?? $table->insertGetId($scope + [
            'name' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
    }
}
