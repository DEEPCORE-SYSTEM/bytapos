<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SunatConsultaService
{
    protected $client;

    protected $apiToken;

    protected $baseUrl;

    protected $timeout;

    public function __construct()
    {
        $this->apiToken = (string) config('services.apisperu.token', env('APISPERU_TOKEN', ''));
        $this->baseUrl = rtrim((string) config('services.apisperu.base_url', env('APISPERU_BASE_URL', 'https://dniruc.apisperu.com')), '/');
        $this->timeout = (int) config('services.apisperu.timeout', env('APISPERU_TIMEOUT', 30));

        $this->client = new Client([
            'base_uri' => $this->baseUrl.'/',
            'timeout' => $this->timeout,
            'verify' => true,
            'http_errors' => false,
            'connect_timeout' => 10,
        ]);
    }

    public function consultarRuc(string $ruc): array
    {
        $rucLimpio = preg_replace('/\D/', '', $ruc);

        if (strlen($rucLimpio) !== 11) {
            return [
                'success' => false,
                'message' => 'El RUC debe tener exactamente 11 dígitos',
            ];
        }

        if (empty($this->apiToken)) {
            return [
                'success' => false,
                'message' => 'Token de APIs Perú no configurado. Define APISPERU_TOKEN en el .env.',
                'fuente' => 'APISPERU_CONFIG',
            ];
        }

        $cacheKey = "apisperu_ruc_{$rucLimpio}";
        $logReference = '***'.substr($rucLimpio, -4);
        $cached = Cache::get($cacheKey);
        if ($cached) {
            Log::info("Datos de RUC {$logReference} obtenidos del caché (APIs Perú)");

            return $cached;
        }

        try {
            Log::info("Consultando RUC {$logReference} en APIs Perú");

            $response = $this->client->request('GET', "api/v1/ruc/{$rucLimpio}", [
                'headers' => [
                    'Accept' => 'application/json',
                    'User-Agent' => 'CorePOS/APIsPeru-Client/1.0',
                ],
                'query' => [
                    'token' => $this->apiToken,
                ],
            ]);

            $statusCode = $response->getStatusCode();
            $body = $response->getBody()->getContents();

            Log::info("Respuesta de APIs Perú RUC - Status: {$statusCode}");

            $data = json_decode($body, true);
            if ($statusCode === 200 && is_array($data)) {
                if ($this->validarRespuestaRuc($data)) {
                    $resultado = $this->procesarRespuestaRuc($data, $rucLimpio);
                    Cache::put($cacheKey, $resultado, 7200);

                    return $resultado;
                }

                return [
                    'success' => false,
                    'message' => $this->obtenerMensajeError($data, 'Datos inválidos recibidos para RUC'),
                    'fuente' => 'APISPERU_ERROR',
                ];
            }

            Log::warning("Error en APIs Perú RUC - Status: {$statusCode}");

            return [
                'success' => false,
                'message' => is_array($data)
                    ? $this->obtenerMensajeError($data, "Error consultando RUC: {$statusCode}")
                    : "Error consultando RUC: {$statusCode}",
                'fuente' => 'APISPERU_ERROR',
            ];

        } catch (RequestException $e) {
            Log::error('Error de conexión con APIs Perú (RUC): '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'No se pudo conectar con el proveedor externo de consulta RUC.',
                'fuente' => 'APISPERU_ERROR',
            ];
        } catch (\Exception $e) {
            Log::error('Error inesperado consultando RUC en APIs Perú: '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'No se pudo procesar la consulta externa de RUC.',
                'fuente' => 'APISPERU_ERROR',
            ];
        }
    }

    public function consultarDni(string $dni): array
    {
        $dniLimpio = preg_replace('/\D/', '', $dni);

        if (strlen($dniLimpio) !== 8) {
            return [
                'success' => false,
                'message' => 'El DNI debe tener exactamente 8 dígitos',
            ];
        }

        if (empty($this->apiToken)) {
            return [
                'success' => false,
                'message' => 'Token de APIs Perú no configurado. Define APISPERU_TOKEN en el .env.',
                'fuente' => 'APISPERU_CONFIG',
            ];
        }

        $cacheKey = "apisperu_dni_{$dniLimpio}";
        $logReference = '***'.substr($dniLimpio, -4);
        $cached = Cache::get($cacheKey);
        if ($cached) {
            Log::info("Datos de DNI {$logReference} obtenidos del caché (APIs Perú)");

            return $cached;
        }

        try {
            Log::info("Consultando DNI {$logReference} en APIs Perú");

            $response = $this->client->request('GET', "api/v1/dni/{$dniLimpio}", [
                'headers' => [
                    'Accept' => 'application/json',
                    'User-Agent' => 'CorePOS/APIsPeru-Client/1.0',
                ],
                'query' => [
                    'token' => $this->apiToken,
                ],
            ]);

            $statusCode = $response->getStatusCode();
            $body = $response->getBody()->getContents();

            Log::info("Respuesta de APIs Perú DNI - Status: {$statusCode}");

            $data = json_decode($body, true);
            if ($statusCode === 200 && is_array($data)) {
                if ($this->validarRespuestaDni($data)) {
                    $resultado = $this->procesarRespuestaDni($data, $dniLimpio);
                    Cache::put($cacheKey, $resultado, 7200);

                    return $resultado;
                }

                return [
                    'success' => false,
                    'message' => $this->obtenerMensajeError($data, 'Datos inválidos recibidos para DNI'),
                    'fuente' => 'APISPERU_ERROR',
                ];
            }

            Log::warning("Error en APIs Perú DNI - Status: {$statusCode}");

            return [
                'success' => false,
                'message' => is_array($data)
                    ? $this->obtenerMensajeError($data, "Error consultando DNI: {$statusCode}")
                    : "Error consultando DNI: {$statusCode}",
                'fuente' => 'APISPERU_ERROR',
            ];

        } catch (RequestException $e) {
            Log::error('Error de conexión con APIs Perú (DNI): '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'No se pudo conectar con el proveedor externo de consulta DNI.',
                'fuente' => 'APISPERU_ERROR',
            ];
        } catch (\Exception $e) {
            Log::error('Error inesperado consultando DNI en APIs Perú: '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'No se pudo procesar la consulta externa de DNI.',
                'fuente' => 'APISPERU_ERROR',
            ];
        }
    }

    private function validarRespuestaRuc(array $data): bool
    {
        $payload = $this->normalizarPayload($data);
        $ruc = $this->obtenerValor($payload, ['ruc', 'numeroDocumento', 'numero_documento']);
        $razonSocial = $this->obtenerValor($payload, ['nombre_o_razon_social', 'razonSocial', 'razon_social', 'nombre', 'name']);

        return preg_match('/^\d{11}$/', $ruc) === 1 && $razonSocial !== '';
    }

    private function validarRespuestaDni(array $data): bool
    {
        $payload = $this->normalizarPayload($data);
        $dni = $this->obtenerValor($payload, ['numero', 'dni', 'numeroDocumento', 'numero_documento']);
        $nombreCompleto = $this->obtenerValor($payload, ['nombre_completo', 'nombreCompleto', 'name']);
        $nombres = $this->obtenerValor($payload, ['nombres', 'nombre']);
        $apellidoPaterno = $this->obtenerValor($payload, ['apellido_paterno', 'apellidoPaterno']);
        $apellidoMaterno = $this->obtenerValor($payload, ['apellido_materno', 'apellidoMaterno']);

        $tieneNombre = $nombreCompleto !== '' || $nombres !== '' || $apellidoPaterno !== '' || $apellidoMaterno !== '';

        return preg_match('/^\d{8}$/', $dni) === 1 && $tieneNombre;
    }

    private function procesarRespuestaRuc(array $data, string $ruc): array
    {
        $payload = $this->normalizarPayload($data);
        $rucValue = $this->obtenerValor($payload, ['ruc', 'numeroDocumento', 'numero_documento'], $ruc);
        $razonSocial = $this->obtenerValor($payload, ['nombre_o_razon_social', 'razonSocial', 'razon_social', 'nombre', 'name']);
        $nombreComercial = $this->obtenerValor($payload, ['nombre_comercial', 'nombreComercial']);
        $tipoContribuyente = $this->obtenerValor($payload, ['tipo_contribuyente', 'tipoContribuyente']);
        $estadoContribuyente = $this->obtenerValor($payload, ['estado', 'estado_contribuyente', 'estadoContribuyente']);
        $condicionContribuyente = $this->obtenerValor($payload, ['condicion', 'condicion_contribuyente', 'condicionContribuyente']);
        $direccion = $this->obtenerValor($payload, ['direccion', 'direccion_completa', 'domicilio_fiscal', 'domicilioFiscal']);
        $departamento = $this->obtenerValor($payload, ['departamento']);
        $provincia = $this->obtenerValor($payload, ['provincia']);
        $distrito = $this->obtenerValor($payload, ['distrito']);
        $telefono = $this->obtenerValor($payload, ['telefono', 'telefono1', 'telefono_1']);
        $email = $this->obtenerValor($payload, ['email', 'correo']);
        $ubigeo = $this->obtenerValor($payload, ['ubigeo']);

        return [
            'success' => true,
            'data' => [
                'ruc' => $rucValue,
                'tax_number' => $rucValue,
                'sunat_document_type' => '6',
                'supplier_business_name' => $razonSocial,
                'name' => $razonSocial,
                'mobile' => $telefono,
                'email' => $email,
                'address_line_1' => $direccion,
                'city' => $distrito,
                'state' => $provincia !== '' ? $provincia : $departamento,
                'country' => 'Perú',
                'zip_code' => $ubigeo,
                'contact_status' => 'active',
                'type' => 'customer',
                'sunat_data' => [
                    'razon_social' => $razonSocial,
                    'nombre_comercial' => $nombreComercial,
                    'tipo_contribuyente' => $tipoContribuyente,
                    'estado_contribuyente' => $estadoContribuyente,
                    'condicion_contribuyente' => $condicionContribuyente,
                    'direccion' => $direccion,
                    'departamento' => $departamento,
                    'provincia' => $provincia,
                    'distrito' => $distrito,
                    'telefono' => $telefono,
                    'email' => $email,
                    'fecha_consulta' => now()->toISOString(),
                    'fuente' => 'APISPERU',
                ],
            ],
        ];
    }

    private function procesarRespuestaDni(array $data, string $dni): array
    {
        $payload = $this->normalizarPayload($data);
        $dniValue = $this->obtenerValor($payload, ['numero', 'dni', 'numeroDocumento', 'numero_documento'], $dni);
        $nombres = $this->obtenerValor($payload, ['nombres', 'nombre']);
        $apellidoPaterno = $this->obtenerValor($payload, ['apellido_paterno', 'apellidoPaterno']);
        $apellidoMaterno = $this->obtenerValor($payload, ['apellido_materno', 'apellidoMaterno']);
        $nombreCompleto = $this->obtenerValor($payload, ['nombre_completo', 'nombreCompleto', 'name']);

        if ($nombreCompleto === '') {
            $nombreCompleto = trim($nombres.' '.$apellidoPaterno.' '.$apellidoMaterno);
        }

        $nombresPartes = preg_split('/\s+/', trim($nombres));
        $primerNombre = $nombresPartes[0] ?? '';
        $segundoNombre = count($nombresPartes) > 1 ? implode(' ', array_slice($nombresPartes, 1)) : '';
        $apellidos = trim($apellidoPaterno.' '.$apellidoMaterno);

        return [
            'success' => true,
            'data' => [
                'dni' => $dniValue,
                'tax_number' => $dniValue,
                'sunat_document_type' => '1',
                'first_name' => $primerNombre,
                'middle_name' => $segundoNombre,
                'last_name' => $apellidos,
                'name' => $nombreCompleto,
                'contact_status' => 'active',
                'type' => 'customer',
                'reniec_data' => [
                    'dni' => $dniValue,
                    'nombres' => $nombres,
                    'apellido_paterno' => $apellidoPaterno,
                    'apellido_materno' => $apellidoMaterno,
                    'nombre_completo' => $nombreCompleto,
                    'fecha_consulta' => now()->toISOString(),
                    'fuente' => 'APISPERU',
                ],
            ],
        ];
    }

    private function normalizarPayload(array $data): array
    {
        if (isset($data['data']) && is_array($data['data'])) {
            return $data['data'];
        }

        return $data;
    }

    private function obtenerValor(array $data, array $keys, string $default = ''): string
    {
        foreach ($keys as $key) {
            if (! array_key_exists($key, $data) || $data[$key] === null) {
                continue;
            }

            $value = $data[$key];

            if (is_array($value)) {
                $value = implode(', ', array_filter(array_map(static function ($item) {
                    return trim((string) $item);
                }, $value)));
            }

            $value = trim((string) $value);
            if ($value !== '') {
                return $value;
            }
        }

        return $default;
    }

    private function obtenerMensajeError(array $data, string $default): string
    {
        $message = $this->obtenerValor($data, ['message', 'mensaje', 'error', 'detail']);
        if ($message !== '') {
            return $message;
        }

        if (isset($data['errors'])) {
            if (is_string($data['errors']) && trim($data['errors']) !== '') {
                return trim($data['errors']);
            }

            if (is_array($data['errors'])) {
                foreach ($data['errors'] as $error) {
                    if (is_string($error) && trim($error) !== '') {
                        return trim($error);
                    }
                    if (is_array($error)) {
                        foreach ($error as $nestedError) {
                            if (is_string($nestedError) && trim($nestedError) !== '') {
                                return trim($nestedError);
                            }
                        }
                    }
                }
            }
        }

        return $default;
    }
}
