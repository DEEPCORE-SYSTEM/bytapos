<?php

namespace App\Services\Licensing;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use RuntimeException;

/**
 * Cliente HTTP de la API v1 del servidor de licencias.
 * Solo HTTPS, TLS verificado, sin redirecciones y con credenciales en el cuerpo JSON.
 */
class LicenseServerClient
{
    public const NETWORK_ERROR = 'network_error';
    public const BAD_RESPONSE = 'bad_response';
    public const SERVER_UNAVAILABLE = 'server_unavailable';

    private const MAX_RESPONSE_BYTES = 65536;

    /** Estado HTTP que el contrato asigna a cada código de error del servidor. */
    private const CONTRACT = [
        'invalid_request' => 422, 'invalid_credentials' => 401,
        'license_suspended' => 403, 'license_revoked' => 403, 'license_expired' => 403, 'activation_inactive' => 403,
        'activation_limit_reached' => 409, 'domain_mismatch' => 409, 'installation_mismatch' => 409,
    ];

    public function __construct(
        private readonly HttpFactory $http,
        private readonly string $serverUrl,
        private readonly int $timeout = 10,
    ) {}

    /**
     * @return array{ok: bool, status: int, data: array<string, mixed>, error: ?string}
     */
    public function post(string $endpoint, #[\SensitiveParameter] array $payload): array
    {
        $base = rtrim($this->serverUrl, '/');
        if (! str_starts_with($base, 'https://') && ! $this->allowInsecure()) {
            throw new RuntimeException('El servidor de licencias debe usar HTTPS.');
        }

        try {
            $response = $this->http
                ->acceptJson()
                ->asJson()
                ->timeout($this->timeout)
                ->connectTimeout(min(5, $this->timeout))
                ->withOptions(['allow_redirects' => false, 'verify' => true, 'stream' => true])
                ->post($base.'/api/v1/'.$endpoint, $payload);
        } catch (ConnectionException) {
            return ['ok' => false, 'status' => 0, 'data' => [], 'error' => self::NETWORK_ERROR];
        }

        $status = $response->status();

        // Averías del servidor o del proxy: siempre transitorias, nunca una negación.
        if ($status >= 500) {
            return ['ok' => false, 'status' => $status, 'data' => [], 'error' => self::SERVER_UNAVAILABLE];
        }
        if ($status === 429) {
            return ['ok' => false, 'status' => $status, 'data' => [], 'error' => 'rate_limited'];
        }

        $body = $this->readLimited($response);
        $data = $body !== null ? json_decode($body, true, 4) : null;
        if (! is_array($data)) {
            return ['ok' => false, 'status' => $status, 'data' => [], 'error' => self::BAD_RESPONSE];
        }

        if ($status === 200) {
            return ['ok' => true, 'status' => $status, 'data' => $data, 'error' => null];
        }

        // Un código de error solo se acepta con el estado HTTP que le asigna el contrato.
        $error = $data['error'] ?? null;
        if (! is_string($error) || (self::CONTRACT[$error] ?? null) !== $status) {
            return ['ok' => false, 'status' => $status, 'data' => [], 'error' => self::BAD_RESPONSE];
        }

        return ['ok' => false, 'status' => $status, 'data' => [], 'error' => $error];
    }

    /**
     * Lee el cuerpo como máximo hasta MAX_RESPONSE_BYTES durante la transferencia
     * (aunque no haya Content-Length). Devuelve null si lo excede.
     */
    private function readLimited(\Illuminate\Http\Client\Response $response): ?string
    {
        $length = $response->header('Content-Length');
        if ($length !== '' && is_numeric($length) && (int) $length > self::MAX_RESPONSE_BYTES) {
            return null;
        }

        $stream = $response->toPsrResponse()->getBody();
        $body = '';
        while (! $stream->eof() && strlen($body) <= self::MAX_RESPONSE_BYTES) {
            $chunk = $stream->read(8192);
            if ($chunk === '') {
                break;
            }
            $body .= $chunk;
        }
        $stream->close();

        return strlen($body) > self::MAX_RESPONSE_BYTES ? null : $body;
    }

    /**
     * Solo en desarrollo local se permite http:// (servidor de licencias en la misma máquina).
     */
    private function allowInsecure(): bool
    {
        return app()->environment('local', 'testing') && preg_match('#\Ahttp://(localhost|127\.0\.0\.1)(:\d+)?\z#', rtrim($this->serverUrl, '/')) === 1;
    }
}
