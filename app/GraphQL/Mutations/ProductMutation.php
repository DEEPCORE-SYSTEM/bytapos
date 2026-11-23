<?php

namespace App\GraphQL\Mutations;

use App\Models\Product;
use App\Utils\ProductUtil;
use GraphQL\Type\Definition\Type;
use Rebing\GraphQL\Support\Mutation;
use Rebing\GraphQL\Support\Facades\GraphQL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProductMutation extends Mutation
{
    protected $attributes = [
        'name' => 'product',
    ];

    public function type(): Type
    {
        return GraphQL::type('Product');
    }

    public function args(): array
    {
        return [
            'id' => [
                'name' => 'id',
                'type' => Type::id(),
                'description' => 'The id of the product (for updates)',
            ],
            'name' => [
                'name' => 'name',
                'type' => Type::nonNull(Type::string()),
                'description' => 'The name of the product',
            ],
            'sku' => [
                'name' => 'sku',
                'type' => Type::string(),
                'description' => 'The SKU of the product',
            ],
            'description' => [
                'name' => 'description',
                'type' => Type::string(),
                'description' => 'The description of the product',
            ],
            'type' => [
                'name' => 'type',
                'type' => Type::nonNull(Type::string()),
                'description' => 'The type of the product (single, variable, combo)',
            ],
            'unit_id' => [
                'name' => 'unit_id',
                'type' => Type::int(),
                'description' => 'The unit ID of the product',
            ],
            'category_id' => [
                'name' => 'category_id',
                'type' => Type::int(),
                'description' => 'The category ID of the product',
            ],
            'brand_id' => [
                'name' => 'brand_id',
                'type' => Type::int(),
                'description' => 'The brand ID of the product',
            ],
            'tax' => [
                'name' => 'tax',
                'type' => Type::string(),
                'description' => 'The tax type of the product',
            ],
            'enable_stock' => [
                'name' => 'enable_stock',
                'type' => Type::boolean(),
                'description' => 'Whether stock is enabled for this product',
            ],
            'alert_quantity' => [
                'name' => 'alert_quantity',
                'type' => Type::float(),
                'description' => 'The alert quantity for this product',
            ],
            'barcode_type' => [
                'name' => 'barcode_type',
                'type' => Type::string(),
                'description' => 'The barcode type of the product',
            ],
            'weight' => [
                'name' => 'weight',
                'type' => Type::float(),
                'description' => 'The weight of the product',
            ],
            'image' => [
                'name' => 'image',
                'type' => Type::string(),
                'description' => 'The image URL of the product',
            ],
            'selling_price' => [
                'name' => 'selling_price',
                'type' => Type::float(),
                'description' => 'The selling price of the product',
            ],
            'purchase_price' => [
                'name' => 'purchase_price',
                'type' => Type::float(),
                'description' => 'The purchase price of the product',
            ],
            'action' => [
                'name' => 'action',
                'type' => Type::nonNull(Type::string()),
                'description' => 'The action to perform (create, update, delete)',
            ],
        ];
    }

    public function resolve($root, $args, $context)
    {
        $user = auth()->user();
        abort_unless($user, 401);
        $requiredPermission = match ($args['action']) {
            'create' => 'product.create',
            'update' => 'product.update',
            'delete' => 'product.delete',
            default => null,
        };
        abort_unless($requiredPermission && $user->can($requiredPermission), 403, 'Unauthorized action.');
        $businessId = $user->business_id;
        $userId = $user->id;

        switch ($args['action']) {
            case 'create':
                return $this->createProduct($args, $businessId, $userId);
            case 'update':
                return $this->updateProduct($args, $businessId, $userId);
            case 'delete':
                return $this->deleteProduct($args, $businessId);
            default:
                throw new \Exception('Invalid action specified');
        }
    }

    private function createProduct($args, $businessId, $userId)
    {
        $validator = Validator::make($args, [
            'name' => 'required|string|max:255',
            'type' => 'required|in:single,variable,combo',
            'unit_id' => ['nullable', Rule::exists('units', 'id')->where('business_id', $businessId)],
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('business_id', $businessId)],
            'brand_id' => ['nullable', Rule::exists('brands', 'id')->where('business_id', $businessId)],
            'sku' => 'nullable|string|unique:products,sku',
            'selling_price' => 'nullable|numeric|min:0',
            'purchase_price' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            throw new \Exception('Validation failed: ' . implode(', ', $validator->errors()->all()));
        }

        try {
            $productData = [
                'business_id' => $businessId,
                'name' => $args['name'],
                'type' => $args['type'],
                'unit_id' => $args['unit_id'] ?? null,
                'category_id' => $args['category_id'] ?? null,
                'brand_id' => $args['brand_id'] ?? null,
                'sku' => $args['sku'] ?? null,
                'product_description' => $args['description'] ?? null,
                'tax' => $args['tax'] ?? 'inclusive',
                'enable_stock' => $args['enable_stock'] ?? true,
                'alert_quantity' => $args['alert_quantity'] ?? 0,
                'barcode_type' => $args['barcode_type'] ?? 'C128',
                'weight' => $args['weight'] ?? null,
                'image' => $args['image'] ?? null,
                'created_by' => $userId,
                'is_inactive' => false,
                'not_for_selling' => false,
            ];

            $product = Product::create($productData);

            if ($args['type'] === 'single' && isset($args['selling_price'])) {
                $productUtil = new ProductUtil();
                $productUtil->createSingleProductVariation(
                    $product,
                    $args['sku'] ?? 'SKU-' . $product->id,
                    $args['purchase_price'] ?? 0,
                    $args['purchase_price'] ?? 0,
                    0, // profit_percent
                    $args['selling_price'],
                    $args['selling_price']
                );
            }

            return $product->load(['variations', 'category', 'unit', 'brand']);
        } catch (\Exception $e) {
            throw new \Exception('Error creating product: ' . $e->getMessage());
        }
    }

    private function updateProduct($args, $businessId, $userId)
    {
        if (!isset($args['id'])) {
            throw new \Exception('Product ID is required for update');
        }

        $product = Product::where('id', $args['id'])
            ->where('business_id', $businessId)
            ->first();

        if (!$product) {
            throw new \Exception('Product not found');
        }

        $validator = Validator::make($args, [
            'name' => 'sometimes|required|string|max:255',
            'type' => 'sometimes|required|in:single,variable,combo',
            'unit_id' => ['nullable', Rule::exists('units', 'id')->where('business_id', $businessId)],
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('business_id', $businessId)],
            'brand_id' => ['nullable', Rule::exists('brands', 'id')->where('business_id', $businessId)],
            'sku' => 'nullable|string|unique:products,sku,' . $product->id,
            'selling_price' => 'nullable|numeric|min:0',
            'purchase_price' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            throw new \Exception('Validation failed: ' . implode(', ', $validator->errors()->all()));
        }

        try {
            $updateData = [];
            
            if (isset($args['name'])) $updateData['name'] = $args['name'];
            if (isset($args['type'])) $updateData['type'] = $args['type'];
            if (isset($args['unit_id'])) $updateData['unit_id'] = $args['unit_id'];
            if (isset($args['category_id'])) $updateData['category_id'] = $args['category_id'];
            if (isset($args['brand_id'])) $updateData['brand_id'] = $args['brand_id'];
            if (isset($args['sku'])) $updateData['sku'] = $args['sku'];
            if (isset($args['description'])) $updateData['product_description'] = $args['description'];
            if (isset($args['tax'])) $updateData['tax'] = $args['tax'];
            if (isset($args['enable_stock'])) $updateData['enable_stock'] = $args['enable_stock'];
            if (isset($args['alert_quantity'])) $updateData['alert_quantity'] = $args['alert_quantity'];
            if (isset($args['barcode_type'])) $updateData['barcode_type'] = $args['barcode_type'];
            if (isset($args['weight'])) $updateData['weight'] = $args['weight'];
            if (isset($args['image'])) $updateData['image'] = $args['image'];

            $product->update($updateData);

            if (isset($args['selling_price']) && $product->type === 'single') {
                $variation = $product->variations->first();
                if ($variation) {
                    $variation->update([
                        'sell_price_inc_tax' => $args['selling_price'],
                        'sell_price_exc_tax' => $args['selling_price'] / 1.16, // Assuming 16% tax
                    ]);
                }
            }

            return $product->load(['variations', 'category', 'unit', 'brand']);
        } catch (\Exception $e) {
            throw new \Exception('Error updating product: ' . $e->getMessage());
        }
    }

    private function deleteProduct($args, $businessId)
    {
        if (!isset($args['id'])) {
            throw new \Exception('Product ID is required for deletion');
        }

        $product = Product::where('id', $args['id'])
            ->where('business_id', $businessId)
            ->first();

        if (!$product) {
            throw new \Exception('Product not found');
        }

        try {
            $hasTransactions = $product->variations()
                ->whereHas('transaction_sell_lines')
                ->exists();

            if ($hasTransactions) {
                $product->update(['is_inactive' => true]);
            } else {
                $product->delete();
            }

            return $product;
        } catch (\Exception $e) {
            throw new \Exception('Error deleting product: ' . $e->getMessage());
        }
    }
}
