<?php

namespace App\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;

class ValidationService
{
    public function validate(array $data, array $rules, array $messages = [], array $attributes = []): array
    {
        $validator = Validator::make($data, $rules, $messages, $attributes);
        
        if ($validator->fails()) {
            $this->logValidationErrors($validator, $data);
            throw new ValidationException($validator);
        }
        
        return $validator->validated();
    }

    public function validateSilently(array $data, array $rules, array $messages = [], array $attributes = []): array
    {
        $validator = Validator::make($data, $rules, $messages, $attributes);
        
        if ($validator->fails()) {
            $this->logValidationErrors($validator, $data);
            return [];
        }
        
        return $validator->validated();
    }

    public function validateRequest(Request $request, array $rules, array $messages = [], array $attributes = []): array
    {
        return $this->validate($request->all(), $rules, $messages, $attributes);
    }

    public function validateConditionally(array $data, array $baseRules, array $conditionalRules = []): array
    {
        $finalRules = $baseRules;
        
        foreach ($conditionalRules as $field => $condition) {
            if ($this->evaluateCondition($condition, $data)) {
                $finalRules[$field] = $condition['rules'];
            }
        }
        
        return $this->validate($data, $finalRules);
    }

    protected function evaluateCondition(array $condition, array $data): bool
    {
        $type = $condition['type'] ?? 'field_exists';
        
        switch ($type) {
            case 'field_exists':
                return isset($data[$condition['field']]) && !empty($data[$condition['field']]);
            
            case 'field_equals':
                return isset($data[$condition['field']]) && $data[$condition['field']] == $condition['value'];
            
            case 'field_in':
                return isset($data[$condition['field']]) && in_array($data[$condition['field']], $condition['values']);
            
            case 'field_greater_than':
                return isset($data[$condition['field']]) && $data[$condition['field']] > $condition['value'];
            
            case 'field_less_than':
                return isset($data[$condition['field']]) && $data[$condition['field']] < $condition['value'];
            
            case 'custom':
                return call_user_func($condition['callback'], $data);
            
            default:
                return false;
        }
    }

    public function validateFiles(array $files, array $rules): array
    {
        $fileRules = [];
        
        foreach ($rules as $field => $rule) {
            if (isset($files[$field])) {
                $fileRules[$field] = $rule;
            }
        }
        
        if (empty($fileRules)) {
            return [];
        }
        
        return $this->validate($files, $fileRules);
    }

    public function validateSensitiveData(array $data, array $sensitiveFields): array
    {
        $rules = [];
        
        foreach ($sensitiveFields as $field => $rule) {
            if (isset($data[$field])) {
                $rules[$field] = $rule;
            }
        }
        
        if (empty($rules)) {
            return [];
        }
        
        return $this->validate($data, $rules);
    }

    public function sanitizeData(array $data, array $sanitizationRules = []): array
    {
        $sanitized = [];
        
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $sanitized[$key] = $this->sanitizeString($value, $sanitizationRules[$key] ?? 'default');
            } elseif (is_array($value)) {
                $sanitized[$key] = $this->sanitizeData($value, $sanitizationRules[$key] ?? []);
            } else {
                $sanitized[$key] = $value;
            }
        }
        
        return $sanitized;
    }

    protected function sanitizeString(string $value, string $type = 'default'): string
    {
        switch ($type) {
            case 'html':
                return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
            
            case 'email':
                return strtolower(trim($value));
            
            case 'name':
                return ucwords(strtolower(trim($value)));
            
            case 'phone':
                return preg_replace('/[^0-9+\-\(\)\s]/', '', $value);
            
            case 'sku':
                return strtoupper(trim($value));
            
            case 'url':
                return filter_var($value, FILTER_SANITIZE_URL);
            
            case 'numeric':
                return preg_replace('/[^0-9.]/', '', $value);
            
            case 'alpha':
                return preg_replace('/[^a-zA-ZáéíóúÁÉÍÓÚñÑ\s]/', '', $value);
            
            case 'alphanumeric':
                return preg_replace('/[^a-zA-Z0-9áéíóúÁÉÍÓÚñÑ\s]/', '', $value);
            
            default:
                $value = preg_replace('/[\x00-\x1F\x7F]/', '', $value);
                $value = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $value);
                return trim($value);
        }
    }

    public function normalizeData(array $data, array $normalizationRules = []): array
    {
        $normalized = $data;
        
        foreach ($normalizationRules as $field => $rule) {
            if (isset($normalized[$field])) {
                $normalized[$field] = $this->normalizeField($normalized[$field], $rule);
            }
        }
        
        return $normalized;
    }

    protected function normalizeField($value, string $type)
    {
        switch ($type) {
            case 'uppercase':
                return strtoupper($value);
            
            case 'lowercase':
                return strtolower($value);
            
            case 'titlecase':
                return ucwords(strtolower($value));
            
            case 'capitalize':
                return ucfirst(strtolower($value));
            
            case 'trim':
                return trim($value);
            
            case 'phone_format':
                return $this->formatPhoneNumber($value);
            
            case 'currency':
                return number_format((float) $value, 2, '.', '');
            
            case 'date_format':
                return $this->formatDate($value);
            
            default:
                return $value;
        }
    }

    protected function formatPhoneNumber(string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        if (strlen($phone) === 10) {
            return '(' . substr($phone, 0, 3) . ') ' . substr($phone, 3, 3) . '-' . substr($phone, 6);
        } elseif (strlen($phone) === 11 && substr($phone, 0, 1) === '1') {
            return '+1 (' . substr($phone, 1, 3) . ') ' . substr($phone, 4, 3) . '-' . substr($phone, 7);
        }
        
        return $phone;
    }

    protected function formatDate($date): string
    {
        if (is_string($date)) {
            $timestamp = strtotime($date);
            if ($timestamp !== false) {
                return date('Y-m-d', $timestamp);
            }
        }
        
        return $date;
    }

    public function validateContact(array $data): array
    {
        $rules = [
            'name' => 'required|string|max:255|min:2',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'zip_code' => 'nullable|string|max:20',
        ];
        
        return $this->validate($data, $rules);
    }

    public function validateFinancial(array $data): array
    {
        $rules = [
            'amount' => 'required|numeric|min:0|max:999999999.99',
            'currency' => 'required|string|size:3',
            'exchange_rate' => 'nullable|numeric|min:0.0001|max:999999.9999',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'payment_method' => 'required|string|max:100',
            'reference_no' => 'nullable|string|max:100',
        ];
        
        return $this->validate($data, $rules);
    }

    public function validateInventory(array $data): array
    {
        $rules = [
            'quantity' => 'required|numeric|min:0|max:999999',
            'unit_cost' => 'required|numeric|min:0|max:999999.99',
            'location_id' => 'required|exists:business_locations,id',
            'lot_number' => 'nullable|string|max:100',
            'expiry_date' => 'nullable|date|after:today',
            'manufacturing_date' => 'nullable|date|before_or_equal:today',
            'supplier_id' => 'nullable|exists:contacts,id',
        ];
        
        return $this->validate($data, $rules);
    }

    protected function logValidationErrors($validator, array $data): void
    {
        Log::warning('Validation failed', [
            'errors' => $validator->errors()->toArray(),
            'input_data' => $this->sanitizeLogData($data),
            'user_id' => auth()->id(),
            'ip_address' => request()->ip(),
            'url' => \App\Utils\SecurityUtil::sanitizeUrlForLog(request()->fullUrl()),
        ]);
    }

    protected function sanitizeLogData(array $data): array
    {
        $sensitiveFields = [
            'password', 'password_confirmation', 'current_password',
            'token', 'api_key', 'secret', 'credit_card', 'cvv'
        ];
        
        foreach ($sensitiveFields as $field) {
            if (isset($data[$field])) {
                $data[$field] = '***REDACTED***';
            }
        }
        
        return $data;
    }

    public function getPredefinedRules(string $type): array
    {
        $rules = [
            'email' => [
                'email' => 'required|email|max:255|unique:users,email',
                'password' => 'required|string|min:8|confirmed',
                'password_confirmation' => 'required|string|same:password',
            ],
            'product' => [
                'name' => 'required|string|max:255|min:3',
                'sku' => 'required|string|max:100|unique:products,sku',
                'category_id' => 'required|exists:categories,id',
                'unit_id' => 'required|exists:units,id',
                'price' => 'required|numeric|min:0|max:999999.99',
            ],
            'contact' => [
                'name' => 'required|string|max:255|min:2',
                'email' => 'nullable|email|max:255',
                'phone' => 'nullable|string|max:20',
                'address' => 'nullable|string|max:500',
            ],
            'business' => [
                'name' => 'required|string|max:255|min:2',
                'tax_number' => 'nullable|string|max:100',
                'currency_id' => 'required|exists:currencies,id',
                'time_zone' => 'required|string|max:100',
            ],
        ];
        
        return $rules[$type] ?? [];
    }
}
