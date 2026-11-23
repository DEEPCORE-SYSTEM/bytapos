<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Log;
use App\Utils\SecurityUtil;

abstract class BaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    abstract public function rules(): array;

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'email' => 'El campo :attribute debe ser una dirección de correo válida.',
            'min' => [
                'string' => 'El campo :attribute debe tener al menos :min caracteres.',
                'numeric' => 'El campo :attribute debe ser al menos :min.',
                'array' => 'El campo :attribute debe tener al menos :min elementos.',
            ],
            'max' => [
                'string' => 'El campo :attribute no puede tener más de :max caracteres.',
                'numeric' => 'El campo :attribute no puede ser mayor que :max.',
                'array' => 'El campo :attribute no puede tener más de :max elementos.',
            ],
            'unique' => 'El valor del campo :attribute ya está en uso.',
            'exists' => 'El valor del campo :attribute no existe.',
            'regex' => 'El formato del campo :attribute no es válido.',
            'confirmed' => 'La confirmación del campo :attribute no coincide.',
            'different' => 'El campo :attribute y :other deben ser diferentes.',
            'digits' => 'El campo :attribute debe tener :digits dígitos.',
            'digits_between' => 'El campo :attribute debe tener entre :min y :max dígitos.',
            'numeric' => 'El campo :attribute debe ser un número.',
            'integer' => 'El campo :attribute debe ser un número entero.',
            'string' => 'El campo :attribute debe ser una cadena de texto.',
            'array' => 'El campo :attribute debe ser un array.',
            'boolean' => 'El campo :attribute debe ser verdadero o falso.',
            'date' => 'El campo :attribute debe ser una fecha válida.',
            'date_format' => 'El campo :attribute no coincide con el formato :format.',
            'before' => 'El campo :attribute debe ser una fecha anterior a :date.',
            'after' => 'El campo :attribute debe ser una fecha posterior a :date.',
            'url' => 'El campo :attribute debe ser una URL válida.',
            'ip' => 'El campo :attribute debe ser una dirección IP válida.',
            'file' => 'El campo :attribute debe ser un archivo.',
            'image' => 'El campo :attribute debe ser una imagen.',
            'mimes' => 'El campo :attribute debe ser un archivo de tipo: :values.',
            'mimetypes' => 'El campo :attribute debe ser un archivo de tipo: :values.',
            'size' => 'El campo :attribute debe ser :size kilobytes.',
            'between' => [
                'numeric' => 'El campo :attribute debe estar entre :min y :max.',
                'string' => 'El campo :attribute debe tener entre :min y :max caracteres.',
                'array' => 'El campo :attribute debe tener entre :min y :max elementos.',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'email' => 'correo electrónico',
            'password' => 'contraseña',
            'password_confirmation' => 'confirmación de contraseña',
            'phone' => 'teléfono',
            'address' => 'dirección',
            'city' => 'ciudad',
            'state' => 'estado',
            'country' => 'país',
            'zip_code' => 'código postal',
            'username' => 'nombre de usuario',
            'first_name' => 'nombre',
            'last_name' => 'apellido',
            'company_name' => 'nombre de la empresa',
            'tax_id' => 'identificación fiscal',
            'credit_card' => 'tarjeta de crédito',
            'expiry_date' => 'fecha de expiración',
            'cvv' => 'código de seguridad',
            'amount' => 'monto',
            'quantity' => 'cantidad',
            'price' => 'precio',
            'description' => 'descripción',
            'notes' => 'notas',
            'comments' => 'comentarios',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->sanitizeInput();
        $this->normalizeInput();
    }

    protected function sanitizeInput(): void
    {
        $input = $this->all();
        
        foreach ($input as $key => $value) {
            if (is_string($value)) {
                $value = preg_replace('/[\x00-\x1F\x7F]/', '', $value);
                
                $value = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $value);
                
                $value = trim($value);
                
                $value = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
                
                $input[$key] = $value;
            }
        }
        
        $this->replace($input);
    }

    protected function normalizeInput(): void
    {
        $input = $this->all();
        
        if (isset($input['email'])) {
            $input['email'] = strtolower(trim($input['email']));
        }
        
        if (isset($input['name'])) {
            $input['name'] = ucwords(strtolower(trim($input['name'])));
        }
        
        if (isset($input['phone'])) {
            $input['phone'] = preg_replace('/[^0-9+\-\(\)\s]/', '', $input['phone']);
        }
        
        if (isset($input['zip_code'])) {
            $input['zip_code'] = strtoupper(trim($input['zip_code']));
        }
        
        $this->replace($input);
    }

    protected function failedValidation(Validator $validator): void
    {
        $errors = $validator->errors();
        
        Log::warning('Validation failed', [
            'url' => SecurityUtil::sanitizeUrlForLog($this->fullUrl()),
            'method' => $this->method(),
            'user_id' => auth()->id(),
            'ip' => $this->ip(),
            'errors' => $errors->toArray(),
            'input' => $this->except(['password', 'password_confirmation', 'token'])
        ]);
        
        if ($this->expectsJson()) {
            throw new HttpResponseException(
                response()->json([
                    'success' => false,
                    'message' => 'Los datos proporcionados no son válidos.',
                    'errors' => $errors->toArray()
                ], 422)
            );
        }
        
        parent::failedValidation($validator);
    }

    protected function getConditionalRules(): array
    {
        return [];
    }

    protected function applyConditionalRules(): void
    {
        $conditionalRules = $this->getConditionalRules();
        
        foreach ($conditionalRules as $field => $rules) {
            if ($this->has($field)) {
                $this->merge([
                    'rules' => array_merge($this->rules(), [$field => $rules])
                ]);
            }
        }
    }

    protected function validateFiles(): void
    {
        $fileRules = $this->getFileValidationRules();
        
        foreach ($fileRules as $field => $rules) {
            if ($this->hasFile($field)) {
                $validator = validator([$field => $this->file($field)], [$field => $rules]);
                
                if ($validator->fails()) {
                    throw new HttpResponseException(
                        response()->json([
                            'success' => false,
                            'message' => 'El archivo no cumple con los requisitos.',
                            'errors' => $validator->errors()->toArray()
                        ], 422)
                    );
                }
            }
        }
    }

    protected function getFileValidationRules(): array
    {
        return [
            'image' => 'image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'document' => 'mimes:pdf,doc,docx,xls,xlsx|max:5120',
            'file' => 'file|max:10240',
        ];
    }
}
