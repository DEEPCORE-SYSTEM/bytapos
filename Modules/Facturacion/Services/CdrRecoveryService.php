<?php

namespace Modules\Facturacion\Services;

use Closure;
use Greenter\Model\Response\StatusCdrResult;
use Greenter\Ws\Services\ConsultCdrService;
use Greenter\Ws\Services\SoapClient;
use Greenter\Ws\Services\SunatEndpoints;
use Greenter\Ws\Services\WsdlProvider;
use Illuminate\Support\Facades\Crypt;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class CdrRecoveryService
{
    private const FACTURA = '01';

    private const MAX_CORRELATIVO = 99_999_999;

    /**
     * @var Closure(string, array<string, mixed>): SoapClient
     */
    private Closure $soapClientFactory;

    /**
     * @param  array<string, mixed>  $settings
     * @param  (callable(string, array<string, mixed>): SoapClient)|null  $soapClientFactory
     */
    public function __construct(private array $settings, ?callable $soapClientFactory = null)
    {
        $this->soapClientFactory = $soapClientFactory !== null
            ? Closure::fromCallable($soapClientFactory)
            : static fn (string $wsdl, array $options): SoapClient => new SoapClient($wsdl, $options);
    }

    /**
     * Recupera desde SUNAT el CDR de una Factura (tipo 01) ya enviada.
     *
     * El resultado conserva el ZIP original en getCdrZip() y la respuesta
     * interpretada en getCdrResponse(). Los errores SOAP son convertidos por
     * Greenter en un StatusCdrResult fallido, por lo que el consumidor debe
     * comprobar isSuccess() antes de persistir el CDR.
     */
    public function recoverFactura(string $serie, int $correlativo): StatusCdrResult
    {
        $credentials = $this->validatedCredentials();
        $serie = $this->validatedFacturaSerie($serie);

        if ($correlativo < 1 || $correlativo > self::MAX_CORRELATIVO) {
            throw new InvalidArgumentException('El correlativo de la Factura debe estar entre 1 y 99999999.');
        }

        $client = $this->makeStrictSoapClient(
            $credentials['ruc'].$credentials['usuario_sol'],
            $credentials['clave_sol']
        );

        $consult = new ConsultCdrService;
        $consult->setClient($client);

        return $consult->getStatusCdr(
            $credentials['ruc'],
            self::FACTURA,
            $serie,
            $correlativo
        );
    }

    private function makeStrictSoapClient(string $username, string $password): SoapClient
    {
        $endpointHost = parse_url(SunatEndpoints::FE_CONSULTA_CDR, PHP_URL_HOST);
        if (! is_string($endpointHost) || $endpointHost === '') {
            throw new RuntimeException('El endpoint de consulta CDR de SUNAT no es válido.');
        }

        $streamContext = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
                'peer_name' => $endpointHost,
                'SNI_enabled' => true,
            ],
        ]);

        $factory = $this->soapClientFactory;
        $client = $factory(WsdlProvider::getConsultPath(), [
            'stream_context' => $streamContext,
            'exceptions' => true,
            'connection_timeout' => 20,
            'cache_wsdl' => WSDL_CACHE_MEMORY,
            'soap_version' => SOAP_1_1,
            'trace' => false,
        ]);

        if (! $client instanceof SoapClient) {
            throw new RuntimeException('La fábrica del cliente CDR debe devolver un SoapClient de Greenter.');
        }

        $client->setCredentials($username, $password);
        $client->setService(SunatEndpoints::FE_CONSULTA_CDR);

        return $client;
    }

    /**
     * @return array{ruc: string, usuario_sol: string, clave_sol: string}
     */
    private function validatedCredentials(): array
    {
        if (($this->settings['ambiente'] ?? '') !== 'produccion') {
            throw new InvalidArgumentException(
                'La recuperación de CDR solo está disponible en el ambiente de producción SUNAT.'
            );
        }

        $ruc = trim((string) ($this->settings['ruc'] ?? ''));
        $usuarioSol = trim((string) ($this->settings['usuario_sol'] ?? ''));
        $claveSol = $this->decryptClaveSol((string) ($this->settings['clave_sol'] ?? ''));

        if (! $this->isValidRuc($ruc)) {
            throw new InvalidArgumentException('El RUC emisor no es válido.');
        }

        if ($usuarioSol === '') {
            throw new InvalidArgumentException('El usuario SOL es requerido para recuperar el CDR.');
        }

        if ($claveSol === '') {
            throw new InvalidArgumentException('La clave SOL es requerida para recuperar el CDR.');
        }

        return [
            'ruc' => $ruc,
            'usuario_sol' => $usuarioSol,
            'clave_sol' => $claveSol,
        ];
    }

    private function validatedFacturaSerie(string $serie): string
    {
        $serie = strtoupper(trim($serie));

        if (! preg_match('/^F[A-Z0-9]{3}$/', $serie)) {
            throw new InvalidArgumentException(
                'La serie de la Factura debe iniciar con F y contener cuatro caracteres alfanuméricos.'
            );
        }

        return $serie;
    }

    private function isValidRuc(string $ruc): bool
    {
        if (preg_match('/^\d{11}$/', $ruc) !== 1) {
            return false;
        }

        $weights = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];
        $sum = 0;

        foreach ($weights as $index => $weight) {
            $sum += ((int) $ruc[$index]) * $weight;
        }

        $digit = 11 - ($sum % 11);
        $digit = $digit === 10 ? 0 : ($digit === 11 ? 1 : $digit);

        return $digit === (int) $ruc[10];
    }

    private function decryptClaveSol(string $value): string
    {
        if ($value === '') {
            return '';
        }

        try {
            return Crypt::decryptString($value);
        } catch (Throwable) {
            if ($this->looksLikeEncryptedPayload($value)) {
                throw new InvalidArgumentException(
                    'La Clave SOL cifrada no se puede descifrar. Vuelva a guardarla en los ajustes SUNAT.'
                );
            }

            // Compatibilidad con configuraciones antiguas que aún guardan la
            // clave SOL en texto plano. No se registra ni se expone el valor.
            return $value;
        }
    }

    private function looksLikeEncryptedPayload(string $value): bool
    {
        $decoded = base64_decode($value, true);
        if ($decoded === false) {
            return false;
        }

        $payload = json_decode($decoded, true);

        return is_array($payload)
            && isset($payload['iv'], $payload['value'], $payload['mac']);
    }
}
