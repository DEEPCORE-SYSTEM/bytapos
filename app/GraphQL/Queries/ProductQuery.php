<?php

namespace App\GraphQL\Queries;

use App\Models\Product;
use GraphQL\Type\Definition\Type;
use Rebing\GraphQL\Support\Query;
use Rebing\GraphQL\Support\Facades\GraphQL;

class ProductQuery extends Query
{
    protected $attributes = [
        'name' => 'products',
        'description' => 'Get products with filtering and pagination',
    ];

    public function type(): Type
    {
        return GraphQL::paginate('Product');
    }

    public function args(): array
    {
        return [
            'id' => [
                'name' => 'id',
                'type' => Type::id(),
                'description' => 'The id of the product',
            ],
            'name' => [
                'name' => 'name',
                'type' => Type::string(),
                'description' => 'Filter by product name',
            ],
            'sku' => [
                'name' => 'sku',
                'type' => Type::string(),
                'description' => 'Filter by product SKU',
            ],
            'type' => [
                'name' => 'type',
                'type' => Type::string(),
                'description' => 'Filter by product type (single, variable, combo)',
            ],
            'category_id' => [
                'name' => 'category_id',
                'type' => Type::int(),
                'description' => 'Filter by category ID',
            ],
            'brand_id' => [
                'name' => 'brand_id',
                'type' => Type::int(),
                'description' => 'Filter by brand ID',
            ],
            'is_inactive' => [
                'name' => 'is_inactive',
                'type' => Type::boolean(),
                'description' => 'Filter by inactive status',
            ],
            'low_stock' => [
                'name' => 'low_stock',
                'type' => Type::boolean(),
                'description' => 'Filter products with low stock',
            ],
            'search' => [
                'name' => 'search',
                'type' => Type::string(),
                'description' => 'Search in name, SKU, and description',
            ],
            'sort_by' => [
                'name' => 'sort_by',
                'type' => Type::string(),
                'description' => 'Sort by field (name, created_at, updated_at)',
                'defaultValue' => 'name',
            ],
            'sort_order' => [
                'name' => 'sort_order',
                'type' => Type::string(),
                'description' => 'Sort order (asc, desc)',
                'defaultValue' => 'asc',
            ],
            'per_page' => [
                'name' => 'per_page',
                'type' => Type::int(),
                'description' => 'Number of items per page',
                'defaultValue' => 15,
            ],
            'page' => [
                'name' => 'page',
                'type' => Type::int(),
                'description' => 'Page number',
                'defaultValue' => 1,
            ],
        ];
    }

    public function resolve($root, $args, $context)
    {
        $user = auth()->user();
        abort_unless($user?->can('product.view'), 403, 'Unauthorized action.');
        $businessId = $user->business_id;
        
        $query = Product::with(['variations.variation_location_details', 'category', 'unit', 'brand'])
            ->where('business_id', $businessId);

        if (isset($args['id'])) {
            return $query->where('id', $args['id'])->first();
        }

        if (isset($args['name'])) {
            $query->where('name', 'like', '%' . $args['name'] . '%');
        }

        if (isset($args['sku'])) {
            $query->where('sku', 'like', '%' . $args['sku'] . '%');
        }

        if (isset($args['type'])) {
            $query->where('type', $args['type']);
        }

        if (isset($args['category_id'])) {
            $query->where('category_id', $args['category_id']);
        }

        if (isset($args['brand_id'])) {
            $query->where('brand_id', $args['brand_id']);
        }

        if (isset($args['is_inactive'])) {
            $query->where('is_inactive', $args['is_inactive']);
        }

        if (isset($args['low_stock']) && $args['low_stock']) {
            $query->whereHas('variations.variation_location_details', function ($q) {
                $q->where('qty_available', '<=', 10);
            });
        }

        if (isset($args['search'])) {
            $searchTerm = $args['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', '%' . $searchTerm . '%')
                  ->orWhere('sku', 'like', '%' . $searchTerm . '%')
                  ->orWhere('product_description', 'like', '%' . $searchTerm . '%');
            });
        }

        $sortBy = $args['sort_by'] ?? 'name';
        $sortOrder = $args['sort_order'] ?? 'asc';
        
        $allowedSortFields = ['name', 'sku', 'created_at', 'updated_at'];
        if (in_array($sortBy, $allowedSortFields)) {
            $query->orderBy($sortBy, $sortOrder);
        }

        $perPage = $args['per_page'] ?? 15;
        $page = $args['page'] ?? 1;

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}
