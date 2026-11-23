<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use App\Services\ValidationService;

class ValidateDataCommand extends Command
{
    protected $signature = 'data:validate
                            {--table= : Tabla específica a validar}
                            {--fix : Intentar corregir errores automáticamente}
                            {--report : Generar reporte detallado}
                            {--export : Exportar datos inválidos a CSV}';

    protected $description = 'Validar integridad y calidad de los datos del sistema';

    protected $validationService;

    protected $validationRules = [
        'users' => [
            'email' => 'required|email|max:255',
            'username' => 'required|string|max:50|min:3',
            'first_name' => 'required|string|max:255|min:2',
            'last_name' => 'required|string|max:255|min:2',
            'status' => 'nullable|in:active,inactive',
        ],
        'products' => [
            'name' => 'required|string|max:255|min:3',
            'sku' => 'required|string|max:100',
            'category_id' => 'required|exists:categories,id',
            'unit_id' => 'required|exists:units,id',
            'alert_quantity' => 'nullable|numeric|min:0',
            'weight' => 'nullable|numeric|min:0',
        ],
        'contacts' => [
            'name' => 'required|string|max:255|min:2',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'type' => 'required|in:customer,supplier,both',
            'status' => 'nullable|in:active,inactive',
        ],
        'business' => [
            'name' => 'required|string|max:255|min:2',
            'currency_id' => 'required|exists:currencies,id',
            'time_zone' => 'required|string|max:100',
            'tax_number' => 'nullable|string|max:100',
        ],
        'categories' => [
            'name' => 'required|string|max:255|min:2',
            'short_code' => 'nullable|string|max:50',
            'parent_id' => 'nullable|exists:categories,id',
        ],
        'brands' => [
            'name' => 'required|string|max:255|min:2',
            'description' => 'nullable|string|max:500',
        ],
        'units' => [
            'actual_name' => 'required|string|max:255|min:2',
            'short_name' => 'required|string|max:20|min:1',
            'allow_decimal' => 'boolean',
        ],
        'tax_rates' => [
            'name' => 'required|string|max:255|min:2',
            'amount' => 'required|numeric|min:0|max:100',
            'is_tax_group' => 'boolean',
        ],
        'business_locations' => [
            'name' => 'required|string|max:255|min:2',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
        ],
    ];

    public function __construct(ValidationService $validationService)
    {
        parent::__construct();
        $this->validationService = $validationService;
    }

    public function handle()
    {
        $this->info('🔍 Iniciando validación de datos del sistema...');
        
        $table = $this->option('table');
        $fix = $this->option('fix');
        $report = $this->option('report');
        $export = $this->option('export');
        
        if ($table) {
            $this->validateSingleTable($table, $fix, $report, $export);
        } else {
            $this->validateAllTables($fix, $report, $export);
        }
        
        $this->info(' Validación completada.');
        
        return 0;
    }

    protected function validateSingleTable(string $table, bool $fix, bool $report, bool $export): void
    {
        if (!Schema::hasTable($table)) {
            $this->error("La tabla '{$table}' no existe.");
            return;
        }

        $this->info("📋 Validando tabla: {$table}");
        
        $results = $this->validateTable($table, $fix);
        $this->displayResults($table, $results, $report);
        
        if ($export) {
            $this->exportResults($table, $results);
        }
    }

    protected function validateAllTables(bool $fix, bool $report, bool $export): void
    {
        $tables = array_keys($this->validationRules);
        $totalErrors = 0;
        $totalWarnings = 0;
        
        $this->info("📊 Validando {$this->countTotalRecords($tables)} registros en " . count($tables) . " tablas...");
        
        $progressBar = $this->output->createProgressBar(count($tables));
        $progressBar->start();
        
        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                $results = $this->validateTable($table, $fix);
                $totalErrors += count($results['errors']);
                $totalWarnings += count($results['warnings']);
                
                if ($report) {
                    $this->displayResults($table, $results, false);
                }
            }
            
            $progressBar->advance();
        }
        
        $progressBar->finish();
        $this->newLine();
        
        $this->info("📈 Resumen de validación:");
        $this->info("   • Errores encontrados: {$totalErrors}");
        $this->info("   • Advertencias: {$totalWarnings}");
        
        if ($export) {
            $this->exportAllResults($tables);
        }
    }

    protected function validateTable(string $table, bool $fix): array
    {
        $rules = $this->validationRules[$table] ?? [];
        
        if (empty($rules)) {
            return ['errors' => [], 'warnings' => [], 'fixed' => []];
        }
        
        $errors = [];
        $warnings = [];
        $fixed = [];
        
        try {
            $records = DB::table($table)->get();
            
            foreach ($records as $record) {
                $recordData = (array) $record;
                $validationResult = $this->validateRecord($recordData, $rules, $table, $record->id);
                
                if (!empty($validationResult['errors'])) {
                    $errors[] = [
                        'id' => $record->id,
                        'data' => $recordData,
                        'errors' => $validationResult['errors']
                    ];
                    
                    if ($fix) {
                        $fixedResult = $this->fixRecord($table, $record->id, $validationResult['errors'], $recordData);
                        if ($fixedResult) {
                            $fixed[] = $fixedResult;
                        }
                    }
                }
                
                if (!empty($validationResult['warnings'])) {
                    $warnings[] = [
                        'id' => $record->id,
                        'data' => $recordData,
                        'warnings' => $validationResult['warnings']
                    ];
                }
            }
        } catch (\Exception $e) {
            $this->error("Error validando tabla {$table}: " . $e->getMessage());
            Log::error("Data validation error for table {$table}", [
                'error' => $e->getMessage(),
                'table' => $table
            ]);
        }
        
        return [
            'errors' => $errors,
            'warnings' => $warnings,
            'fixed' => $fixed
        ];
    }

    protected function validateRecord(array $data, array $rules, string $table, $id): array
    {
        $errors = [];
        $warnings = [];
        
        try {
            $validator = Validator::make($data, $rules);
            
            if ($validator->fails()) {
                foreach ($validator->errors()->toArray() as $field => $fieldErrors) {
                    $errors[$field] = $fieldErrors;
                }
            }
            
            $additionalErrors = $this->validateAdditionalRules($data, $table, $id);
            $errors = array_merge($errors, $additionalErrors);
            
        } catch (\Exception $e) {
            $warnings[] = "Error de validación: " . $e->getMessage();
        }
        
        return [
            'errors' => $errors,
            'warnings' => $warnings
        ];
    }

    protected function validateAdditionalRules(array $data, string $table, $id): array
    {
        $errors = [];
        
        switch ($table) {
            case 'users':
                if (isset($data['email'])) {
                    $exists = DB::table('users')
                        ->where('email', $data['email'])
                        ->where('id', '!=', $id)
                        ->exists();
                    
                    if ($exists) {
                        $errors['email'] = ['El email ya está en uso por otro usuario.'];
                    }
                }
                break;
                
            case 'products':
                if (isset($data['sku'])) {
                    $exists = DB::table('products')
                        ->where('sku', $data['sku'])
                        ->where('id', '!=', $id)
                        ->exists();
                    
                    if ($exists) {
                        $errors['sku'] = ['El SKU ya está en uso por otro producto.'];
                    }
                }
                break;
                
            case 'contacts':
                if (isset($data['email']) && !empty($data['email'])) {
                    $exists = DB::table('contacts')
                        ->where('email', $data['email'])
                        ->where('id', '!=', $id)
                        ->exists();
                    
                    if ($exists) {
                        $errors['email'] = ['El email ya está en uso por otro contacto.'];
                    }
                }
                break;
        }
        
        return $errors;
    }

    protected function fixRecord(string $table, $id, array $errors, array $data): ?array
    {
        $fixed = [];
        $updates = [];
        
        foreach ($errors as $field => $fieldErrors) {
            $fixedValue = $this->suggestFix($field, $data[$field] ?? null, $fieldErrors);
            
            if ($fixedValue !== null) {
                $updates[$field] = $fixedValue;
                $fixed[$field] = [
                    'original' => $data[$field] ?? null,
                    'fixed' => $fixedValue,
                    'reason' => 'Corregido automáticamente'
                ];
            }
        }
        
        if (!empty($updates)) {
            try {
                DB::table($table)->where('id', $id)->update($updates);
                return [
                    'id' => $id,
                    'fixed_fields' => $fixed
                ];
            } catch (\Exception $e) {
                $this->warn("⚠️ No se pudo corregir el registro {$id} en {$table}: " . $e->getMessage());
            }
        }
        
        return null;
    }

    protected function suggestFix(string $field, $value, array $errors): mixed
    {
        $error = $errors[0] ?? '';
        
        if (str_contains($error, 'required') && empty($value)) {
            return $this->getDefaultValue($field);
        }
        
        if (empty($value)) {
            return null;
        }
        
        if (str_contains($error, 'email')) {
            $cleaned = filter_var(trim($value), FILTER_SANITIZE_EMAIL);
            return filter_var($cleaned, FILTER_VALIDATE_EMAIL) ? $cleaned : null;
        }
        
        if (str_contains($error, 'max')) {
            preg_match('/max:(\d+)/', $error, $matches);
            $maxLength = (int) ($matches[1] ?? 255);
            return strlen($value) > $maxLength ? substr($value, 0, $maxLength) : null;
        }
        
        if (str_contains($error, 'min')) {
            return null;
        }
        
        if (str_contains($error, 'numeric')) {
            return is_numeric($value) ? (float) $value : null;
        }
        
        if (str_contains($error, 'exists')) {
            return $this->findValidReference($field, $error);
        }
        
        return null;
    }
    
    protected function getDefaultValue(string $field): mixed
    {
        $defaults = [
            'name' => 'Sin nombre',
            'sku' => 'SKU-' . strtoupper(uniqid()),
            'description' => 'Sin descripción',
            'status' => 'active',
            'type' => 'customer',
        ];
        
        return $defaults[$field] ?? null;
    }
    
    protected function findValidReference(string $field, string $error): mixed
    {
        if (preg_match('/exists:([^,]+)/', $error, $matches)) {
            $table = $matches[1];
            
            try {
                $validId = DB::table($table)->min('id');
                return $validId ?: 1; // Usar ID 1 como fallback
            } catch (\Exception $e) {
                return 1; // Fallback seguro
            }
        }
        
        return null;
    }

    protected function displayResults(string $table, array $results, bool $detailed): void
    {
        $errorCount = count($results['errors']);
        $warningCount = count($results['warnings']);
        $fixedCount = count($results['fixed']);
        
        $this->info("Tabla: {$table}");
        $this->info("   • Errores: {$errorCount}");
        $this->info("   • Advertencias: {$warningCount}");
        $this->info("   • Corregidos: {$fixedCount}");
        
        if ($detailed && ($errorCount > 0 || $warningCount > 0)) {
            $this->newLine();
            
            if ($errorCount > 0) {
                $this->error("Errores encontrados:");
                foreach (array_slice($results['errors'], 0, 5) as $error) {
                    $this->line("   • ID {$error['id']}: " . implode(', ', array_keys($error['errors'])));
                }
                if ($errorCount > 5) {
                    $this->line("   • ... y " . ($errorCount - 5) . " más");
                }
                
            }
            
            if ($warningCount > 0) {
                $this->warn("⚠️ Advertencias:");
                foreach (array_slice($results['warnings'], 0, 3) as $warning) {
                    $this->line("   • ID {$warning['id']}: " . implode(', ', array_keys($warning['warnings'])));
                }
                
                if ($warningCount > 3) {
                    $this->line("   • ... y ". ($warningCount - 3). " más");
                }
            }
        }
        
        $this->newLine();
    }

    protected function countTotalRecords(array $tables): int
    {
        $total = 0;
        
        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                try {
                    $total += DB::table($table)->count();
                } catch (\Exception $e) {
                }
            }
        }
        
        return $total;
    }

    protected function exportResults(string $table, array $results): void
    {
        $filename = "validation_results_{$table}_" . date('Y-m-d_H-i-s') . '.csv';
        $path = storage_path('app/validation_reports/' . $filename);
        
        if (!file_exists(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        
        $handle = fopen($path, 'w');
        
        fputcsv($handle, ['Table', 'Record ID', 'Field', 'Error', 'Original Value', 'Fixed Value']);
        
        foreach ($results['errors'] as $error) {
            foreach ($error['errors'] as $field => $fieldErrors) {
                foreach ($fieldErrors as $errorMessage) {
                    fputcsv($handle, [
                        $table,
                        $error['id'],
                        $field,
                        $errorMessage,
                        $error['data'][$field] ?? '',
                        ''
                    ]);
                }
            }
        }
        
        fclose($handle);
        
        $this->info("📁 Reporte exportado a: {$path}");
    }

    protected function exportAllResults(array $tables): void
    {
        $filename = "validation_results_all_" . date('Y-m-d_H-i-s') . '.csv';
        $path = storage_path('app/validation_reports/' . $filename);
        
        if (!file_exists(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        
        $handle = fopen($path, 'w');
        
        fputcsv($handle, ['Table', 'Record ID', 'Field', 'Error', 'Original Value', 'Fixed Value']);
        
        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                $results = $this->validateTable($table, false);
                
                foreach ($results['errors'] as $error) {
                    foreach ($error['errors'] as $field => $fieldErrors) {
                        foreach ($fieldErrors as $errorMessage) {
                            fputcsv($handle, [
                                $table,
                                $error['id'],
                                $field,
                                $errorMessage,
                                $error['data'][$field] ?? '',
                                ''
                            ]);
                        }
                    }
                }
            }
        }
        
        fclose($handle);
        
        $this->info("📁 Reporte completo exportado a: {$path}");
    }
}
