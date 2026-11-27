<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regresión de inyección SQL: los filtros de sucursal que se interpolan en
 * fragmentos SQL crudos (DB::raw) deben convertirse a entero antes de usarse.
 */
class RawSqlLocationFilterTest extends TestCase
{
    public static function files(): array
    {
        return [
            ['app/Http/Controllers/ReportController.php'],
            ['app/Utils/ProductUtil.php'],
        ];
    }

    #[DataProvider('files')]
    public function test_location_ids_interpolated_into_sql_are_cast_to_int(string $relativePath): void
    {
        $lines = file(dirname(__DIR__, 2).'/'.$relativePath);
        $checked = 0;

        foreach ($lines as $index => $line) {
            if (! preg_match('/location_id\s*=\s*\$location_id/', $line) || ! str_contains($line, '"')) {
                continue;
            }

            $checked++;
            $window = implode('', array_slice($lines, max(0, $index - 12), 12));

            $this->assertMatchesRegularExpression(
                '/\$location_id\s*=\s*(\(int\)|!\s*empty\(\$location_id\)\s*\?\s*\(int\))/',
                $window,
                sprintf('%s:%d interpola $location_id en SQL sin convertirlo a entero.', $relativePath, $index + 1)
            );
        }

        $this->assertGreaterThan(0, $checked, "No se encontraron interpolaciones en {$relativePath}; revisa la prueba.");
    }

    #[DataProvider('files')]
    public function test_permitted_locations_are_cast_to_int_before_implode(string $relativePath): void
    {
        $source = file_get_contents(dirname(__DIR__, 2).'/'.$relativePath);

        $this->assertDoesNotMatchRegularExpression(
            '/implode\(\s*\',\s*\',\s*\$permitted_locations\s*\)/',
            $source,
            "{$relativePath} concatena permitted_locations en SQL sin convertirlas a entero."
        );
    }

    public function test_product_list_escapes_the_product_name(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2).'/app/Http/Controllers/ProductController.php');

        $this->assertMatchesRegularExpression(
            "/editColumn\('product',\s*function\s*\(\\\$row\)\s*\{\s*\\\$product\s*=\s*e\(\\\$row->product\);/",
            $source,
            'El nombre del producto debe escaparse con e() antes de componer HTML en una columna raw.'
        );
    }
}
