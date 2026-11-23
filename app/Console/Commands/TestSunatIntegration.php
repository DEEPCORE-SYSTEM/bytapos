<?php

namespace App\Console\Commands;

use App\Services\SunatConsultaService;
use Illuminate\Console\Command;

class TestSunatIntegration extends Command
{
    protected $signature = 'sunat:test';

    protected $description = 'Probar la integración de consultas SUNAT/RENIEC';

    public function handle()
    {
        $this->info('=== PRUEBA DEL PROVEEDOR EXTERNO DE CONSULTA RUC/DNI ===');
        $this->warn('APIs Perú no es el servicio de emisión electrónica de SUNAT.');
        $this->newLine();

        try {
            $sunatService = app(SunatConsultaService::class);

            $this->info('1. Probando consulta de RUC...');
            $resultadoRuc = $sunatService->consultarRuc('20100070970');

            if ($resultadoRuc['success']) {
                $this->info('✅ RUC consultado exitosamente');
                $this->line('   - Razón Social: '.$resultadoRuc['data']['supplier_business_name']);
                $this->line('   - RUC: '.$resultadoRuc['data']['ruc']);
                $this->line('   - Dirección: '.$resultadoRuc['data']['address_line_1']);
                $this->line('   - Ciudad: '.$resultadoRuc['data']['city']);
            } else {
                $this->error('❌ Error consultando RUC: '.$resultadoRuc['message']);
            }

            $this->newLine();
            $this->info('2. Probando consulta de DNI...');
            $resultadoDni = $sunatService->consultarDni('78551506');

            if ($resultadoDni['success']) {
                $this->info('✅ DNI consultado exitosamente');
                $this->line('   - Nombre Completo: '.$resultadoDni['data']['name']);
                $this->line('   - DNI: '.$resultadoDni['data']['dni']);
                $this->line('   - Primer Nombre: '.$resultadoDni['data']['first_name']);
                $this->line('   - Apellidos: '.$resultadoDni['data']['last_name']);
            } else {
                $this->error('❌ Error consultando DNI: '.$resultadoDni['message']);
            }

            $this->newLine();
            if (! ($resultadoRuc['success'] ?? false) || ! ($resultadoDni['success'] ?? false)) {
                $this->error('La prueba terminó con una o más consultas fallidas.');

                return self::FAILURE;
            }

            $this->info('=== PRUEBA COMPLETADA ===');
            $this->info('✅ APIs Perú respondió ambas consultas');
            $this->info('✅ El formulario de contactos puede llenarse automáticamente');

            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error('❌ Error en la integración: '.$e->getMessage());
            $this->line('Stack trace:');
            $this->line($e->getTraceAsString());

            return self::FAILURE;
        }
    }
}
