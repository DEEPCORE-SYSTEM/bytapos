<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SunatConsultaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SunatController extends Controller
{
    protected $sunatService;

    public function __construct(SunatConsultaService $sunatService)
    {
        $this->sunatService = $sunatService;
    }

    public function consultarRuc(Request $request): JsonResponse
    {
        $this->authorizeLookup($request);

        $request->validate([
            'ruc' => ['required', 'string', 'regex:/^\d{11}$/'],
        ]);

        try {
            $resultado = $this->sunatService->consultarRuc($request->input('ruc'));

            return response()->json($resultado);

        } catch (\Exception $e) {
            Log::warning('SUNAT RUC lookup failed', ['exception' => $e]);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo consultar el RUC en este momento.',
            ], 502);
        }
    }

    public function consultarDni(Request $request): JsonResponse
    {
        $this->authorizeLookup($request);

        $request->validate([
            'dni' => ['required', 'string', 'regex:/^\d{8}$/'],
        ]);

        try {
            $resultado = $this->sunatService->consultarDni($request->input('dni'));

            return response()->json($resultado);

        } catch (\Exception $e) {
            Log::warning('SUNAT DNI lookup failed', ['exception' => $e]);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo consultar el DNI en este momento.',
            ], 502);
        }
    }

    public function status(Request $request): JsonResponse
    {
        $this->authorizeLookup($request);

        try {
            $testResult = $this->sunatService->consultarRuc('20100070970');
            $isAvailable = (bool) ($testResult['success'] ?? false);

            return response()->json([
                'success' => $isAvailable,
                'message' => $isAvailable
                    ? 'Servicio externo de consulta RUC/DNI operativo.'
                    : ($testResult['message'] ?? 'El servicio externo de consulta no está disponible.'),
                'provider' => 'APIs Perú (no es un servicio oficial de SUNAT)',
                'status' => $isAvailable ? 'active' : 'error',
                'last_test' => now()->toISOString(),
            ], $isAvailable ? 200 : 503);

        } catch (\Exception $e) {
            Log::warning('SUNAT status check failed', ['exception' => $e]);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo verificar el servicio externo de consulta RUC/DNI.',
                'provider' => 'APIs Perú (no es un servicio oficial de SUNAT)',
                'status' => 'error',
            ], 503);
        }
    }

    private function authorizeLookup(Request $request): void
    {
        $user = $request->user();
        $permissions = [
            'supplier.create',
            'supplier.update',
            'supplier.view_own',
            'customer.create',
            'customer.update',
            'customer.view_own',
        ];

        abort_unless(
            $user && ($user->can('superadmin') || collect($permissions)->contains(fn ($permission) => $user->can($permission))),
            403,
            'No tienes permiso para consultar datos de identificación.'
        );
    }
}
