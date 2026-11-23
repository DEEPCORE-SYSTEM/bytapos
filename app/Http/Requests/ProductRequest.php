<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class ProductRequest extends BaseRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->can('manage_products');
    }

    public function rules(): array
    {
        $productId = $this->route('product') ?? $this->route('id');
        
        $baseRules = [
            'name' => 'required|string|max:255|min:3',
            'sku' => [
                'required',
                'string',
                'max:100',
                'regex:/^[A-Za-z0-9\-_]+$/',
                Rule::unique('products')->ignore($productId),
            ],
            'description' => 'nullable|string|max:1000',
            'short_description' => 'nullable|string|max:500',
            'category_id' => 'required|exists:categories,id',
            'sub_category_id' => 'nullable|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'unit_id' => 'required|exists:units,id',
            'tax_rate_id' => 'nullable|exists:tax_rates,id',
            'alert_quantity' => 'nullable|numeric|min:0|max:999999',
            'expiry_period' => 'nullable|numeric|min:0|max:120',
            'expiry_period_type' => 'nullable|in:months,days,years',
            'enable_stock' => 'boolean',
            'enable_sr_no' => 'boolean',
            'weight' => 'nullable|numeric|min:0|max:999999.99',
            'product_custom_field1' => 'nullable|string|max:255',
            'product_custom_field2' => 'nullable|string|max:255',
            'product_custom_field3' => 'nullable|string|max:255',
            'product_custom_field4' => 'nullable|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'product_locations' => 'array',
            'product_locations.*' => 'exists:business_locations,id',
            'variations' => 'array',
            'variations.*.name' => 'required|string|max:255',
            'variations.*.variations' => 'array',
            'variations.*.variations.*.name' => 'required|string|max:255',
            'variations.*.variations.*.sub_sku' => [
                'nullable',
                'string',
                'max:100',
                'regex:/^[A-Za-z0-9\-_]+$/',
            ],
            'variations.*.variations.*.default_sell_price' => 'required|numeric|min:0|max:999999.99',
            'variations.*.variations.*.default_purchase_price' => 'nullable|numeric|min:0|max:999999.99',
            'variations.*.variations.*.sell_price_inc_tax' => 'nullable|numeric|min:0|max:999999.99',
            'variations.*.variations.*.purchase_price_inc_tax' => 'nullable|numeric|min:0|max:999999.99',
            'variations.*.variations.*.profit_percent' => 'nullable|numeric|min:0|max:100',
            'variations.*.variations.*.default_selling_price' => 'nullable|numeric|min:0|max:999999.99',
            'variations.*.variations.*.opening_stock' => 'nullable|numeric|min:0|max:999999',
            'variations.*.variations.*.enable_sr_no' => 'boolean',
            'variations.*.variations.*.not_for_selling' => 'boolean',
            'variations.*.variations.*.created_by' => 'nullable|exists:users,id',
            'variations.*.variations.*.product_variation_id' => 'nullable|exists:product_variations,id',
            'variations.*.variations.*.variation_id' => 'nullable|exists:variations,id',
            'variations.*.variations.*.sub_sku' => [
                'nullable',
                'string',
                'max:100',
                'regex:/^[A-Za-z0-9\-_]+$/',
            ],
            'variations.*.variations.*.default_sell_price' => 'required|numeric|min:0|max:999999.99',
            'variations.*.variations.*.default_purchase_price' => 'nullable|numeric|min:0|max:999999.99',
            'variations.*.variations.*.sell_price_inc_tax' => 'nullable|numeric|min:0|max:999999.99',
            'variations.*.variations.*.purchase_price_inc_tax' => 'nullable|numeric|min:0|max:999999.99',
            'variations.*.variations.*.profit_percent' => 'nullable|numeric|min:0|max:100',
            'variations.*.variations.*.default_selling_price' => 'nullable|numeric|min:0|max:999999.99',
            'variations.*.variations.*.opening_stock' => 'nullable|numeric|min:0|max:999999',
            'variations.*.variations.*.enable_sr_no' => 'boolean',
            'variations.*.variations.*.not_for_selling' => 'boolean',
            'variations.*.variations.*.created_by' => 'nullable|exists:users,id',
            'variations.*.variations.*.product_variation_id' => 'nullable|exists:product_variations,id',
            'variations.*.variations.*.variation_id' => 'nullable|exists:variations,id',
        ];

        if ($this->isMethod('POST')) {
            $baseRules['sku'] = [
                'required',
                'string',
                'max:100',
                'regex:/^[A-Za-z0-9\-_]+$/',
                'unique:products,sku'
            ];
        }

        return $baseRules;
    }

    protected function getConditionalRules(): array
    {
        $rules = [];
        
        if ($this->input('enable_stock') && $this->input('product_type') === 'variable') {
            $rules['variations'] = 'required|array|min:1';
            $rules['variations.*.variations'] = 'required|array|min:1';
        }
        
        if ($this->input('product_type') === 'digital') {
            $rules['digital_file'] = 'required|file|mimes:pdf,doc,docx,xls,xlsx,zip,rar|max:10240';
        }
        
        if ($this->input('product_type') === 'service') {
            $rules['enable_stock'] = 'prohibited';
            $rules['alert_quantity'] = 'prohibited';
        }
        
        return $rules;
    }

    protected function getFileValidationRules(): array
    {
        return [
            'image' => 'image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'digital_file' => 'file|mimes:pdf,doc,docx,xls,xlsx,zip,rar|max:10240',
            'product_images.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ];
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'sku.unique' => 'El SKU ya está en uso. Por favor, elija otro.',
            'sku.regex' => 'El SKU solo puede contener letras, números, guiones y guiones bajos.',
            'category_id.exists' => 'La categoría seleccionada no existe.',
            'brand_id.exists' => 'La marca seleccionada no existe.',
            'unit_id.exists' => 'La unidad seleccionada no existe.',
            'tax_rate_id.exists' => 'La tasa de impuesto seleccionada no existe.',
            'alert_quantity.min' => 'La cantidad de alerta debe ser mayor o igual a 0.',
            'expiry_period.min' => 'El período de expiración debe ser mayor o igual a 0.',
            'expiry_period.max' => 'El período de expiración no puede ser mayor a 120.',
            'weight.min' => 'El peso debe ser mayor o igual a 0.',
            'weight.max' => 'El peso no puede ser mayor a 999,999.99.',
            'variations.required' => 'Debe especificar al menos una variación del producto.',
            'variations.*.variations.required' => 'Debe especificar al menos una sub-variación.',
            'variations.*.variations.*.default_sell_price.required' => 'El precio de venta es obligatorio.',
            'variations.*.variations.*.default_sell_price.min' => 'El precio de venta debe ser mayor a 0.',
            'variations.*.variations.*.profit_percent.max' => 'El porcentaje de ganancia no puede ser mayor al 100%.',
            'digital_file.required' => 'El archivo digital es obligatorio para productos digitales.',
            'enable_stock.prohibited' => 'Los productos de servicio no pueden tener control de inventario.',
        ]);
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'sku' => 'SKU',
            'category_id' => 'categoría',
            'sub_category_id' => 'subcategoría',
            'brand_id' => 'marca',
            'unit_id' => 'unidad',
            'tax_rate_id' => 'tasa de impuesto',
            'alert_quantity' => 'cantidad de alerta',
            'expiry_period' => 'período de expiración',
            'expiry_period_type' => 'tipo de período de expiración',
            'enable_stock' => 'control de inventario',
            'enable_sr_no' => 'números de serie',
            'weight' => 'peso',
            'product_custom_field1' => 'campo personalizado 1',
            'product_custom_field2' => 'campo personalizado 2',
            'product_custom_field3' => 'campo personalizado 3',
            'product_custom_field4' => 'campo personalizado 4',
            'product_locations' => 'ubicaciones del producto',
            'variations' => 'variaciones',
            'digital_file' => 'archivo digital',
        ]);
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        
        if ($this->has('sku')) {
            $this->merge([
                'sku' => strtoupper(trim($this->input('sku')))
            ]);
        }
        
        if ($this->has('name')) {
            $this->merge([
                'name' => ucwords(strtolower(trim($this->input('name'))))
            ]);
        }
        
        $this->applyConditionalRules();
    }
}
