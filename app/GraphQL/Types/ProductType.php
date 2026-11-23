<?php

namespace App\GraphQL\Types;

use App\Models\Product;
use GraphQL\Type\Definition\Type;
use Rebing\GraphQL\Support\Type as GraphQLType;

class ProductType extends GraphQLType
{
    protected $attributes = [
        'name' => 'Product',
        'description' => 'A product in the system',
        'model' => Product::class,
    ];

    public function fields(): array
    {
        return [
            'id' => [
                'type' => Type::nonNull(Type::id()),
                'description' => 'The id of the product',
            ],
            'name' => [
                'type' => Type::nonNull(Type::string()),
                'description' => 'The name of the product',
            ],
            'sku' => [
                'type' => Type::string(),
                'description' => 'The SKU of the product',
            ],
            'description' => [
                'type' => Type::string(),
                'description' => 'The description of the product',
            ],
            'type' => [
                'type' => Type::nonNull(Type::string()),
                'description' => 'The type of the product (single, variable, combo)',
            ],
            'unit_id' => [
                'type' => Type::int(),
                'description' => 'The unit ID of the product',
            ],
            'category_id' => [
                'type' => Type::int(),
                'description' => 'The category ID of the product',
            ],
            'sub_category_id' => [
                'type' => Type::int(),
                'description' => 'The sub-category ID of the product',
            ],
            'brand_id' => [
                'type' => Type::int(),
                'description' => 'The brand ID of the product',
            ],
            'tax' => [
                'type' => Type::string(),
                'description' => 'The tax type of the product',
            ],
            'tax_type' => [
                'type' => Type::string(),
                'description' => 'The tax type of the product',
            ],
            'enable_stock' => [
                'type' => Type::nonNull(Type::boolean()),
                'description' => 'Whether stock is enabled for this product',
            ],
            'alert_quantity' => [
                'type' => Type::float(),
                'description' => 'The alert quantity for this product',
            ],
            'sku' => [
                'type' => Type::string(),
                'description' => 'The SKU of the product',
            ],
            'barcode_type' => [
                'type' => Type::string(),
                'description' => 'The barcode type of the product',
            ],
            'expiry_period' => [
                'type' => Type::int(),
                'description' => 'The expiry period in months',
            ],
            'expiry_period_type' => [
                'type' => Type::string(),
                'description' => 'The expiry period type (months, days)',
            ],
            'enable_sr_no' => [
                'type' => Type::boolean(),
                'description' => 'Whether serial number is enabled',
            ],
            'weight' => [
                'type' => Type::float(),
                'description' => 'The weight of the product',
            ],
            'product_custom_field1' => [
                'type' => Type::string(),
                'description' => 'Custom field 1',
            ],
            'product_custom_field2' => [
                'type' => Type::string(),
                'description' => 'Custom field 2',
            ],
            'product_custom_field3' => [
                'type' => Type::string(),
                'description' => 'Custom field 3',
            ],
            'product_custom_field4' => [
                'type' => Type::string(),
                'description' => 'Custom field 4',
            ],
            'image' => [
                'type' => Type::string(),
                'description' => 'The image URL of the product',
            ],
            'product_description' => [
                'type' => Type::string(),
                'description' => 'The product description',
            ],
            'created_by' => [
                'type' => Type::int(),
                'description' => 'The user who created the product',
            ],
            'warranty_id' => [
                'type' => Type::int(),
                'description' => 'The warranty ID of the product',
            ],
            'is_inactive' => [
                'type' => Type::boolean(),
                'description' => 'Whether the product is inactive',
            ],
            'not_for_selling' => [
                'type' => Type::boolean(),
                'description' => 'Whether the product is not for selling',
            ],
            'created_at' => [
                'type' => Type::string(),
                'description' => 'When the product was created',
            ],
            'updated_at' => [
                'type' => Type::string(),
                'description' => 'When the product was last updated',
            ],
            'variations' => [
                'type' => Type::listOf(\GraphQL::type('Variation')),
                'description' => 'The variations of this product',
            ],
            'category' => [
                'type' => \GraphQL::type('Category'),
                'description' => 'The category of this product',
            ],
            'unit' => [
                'type' => \GraphQL::type('Unit'),
                'description' => 'The unit of this product',
            ],
            'brand' => [
                'type' => \GraphQL::type('Brand'),
                'description' => 'The brand of this product',
            ],
            'stock' => [
                'type' => Type::float(),
                'description' => 'Current stock quantity',
                'resolve' => function ($root, $args) {
                    return $root->variations->sum(function ($variation) {
                        return $variation->variation_location_details->sum('qty_available');
                    });
                }
            ],
            'selling_price' => [
                'type' => Type::float(),
                'description' => 'Current selling price',
                'resolve' => function ($root, $args) {
                    return $root->variations->first()?->sell_price_inc_tax ?? 0;
                }
            ],
        ];
    }
}