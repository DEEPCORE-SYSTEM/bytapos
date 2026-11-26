<?php

namespace Modules\Facturacion\Services;

use App\Models\Contact;
use App\Models\Transaction;
use App\Models\TransactionServiceLine;
use Carbon\CarbonImmutable;
use Closure;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company;
use Greenter\Model\Response\BillResult;
use Greenter\Model\Sale\Charge;
use Greenter\Model\Sale\Cuota;
use Greenter\Model\Sale\DetailAttribute;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\FormaPagos\FormaPagoCredito;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\SaleDetail;
use Greenter\See;
use Greenter\Ws\Services\BillSender;
use Greenter\Ws\Services\SoapClient;
use Greenter\Ws\Services\SunatEndpoints;
use Greenter\Ws\Services\WsdlProvider;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Modules\Facturacion\Entities\Comprobante;
use RuntimeException;
use Throwable;

class GreenterService
{
    private const ACCEPTED_STATES = ['aceptado', 'aceptado_observado'];

    private const FINAL_STATES = ['rechazado', 'anulado'];

    private const PROCESSING_TTL_MINUTES = 10;

    private const STORAGE_DISK = 'facturacion';

    private const SUPPORTED_CURRENCIES = ['PEN', 'USD'];

    public const SUPPORTED_UNITS = [
        'NIU', 'ZZ', 'HUR', 'DAY', 'MON', 'LTR', 'KGM', 'MTR', 'MTK', 'MTQ', 'C62', 'BX', 'PK',
    ];

    private CorrelativoService $correlativos;

    /** @var Closure(string, array<string, mixed>): SoapClient */
    private Closure $soapClientFactory;

    public function __construct(
        private array $settings,
        ?CorrelativoService $correlativos = null,
        ?callable $soapClientFactory = null
    ) {
        $this->correlativos = $correlativos ?? new CorrelativoService;
        $this->soapClientFactory = $soapClientFactory !== null
            ? Closure::fromCallable($soapClientFactory)
            : static fn (string $wsdl, array $options): SoapClient => new SoapClient($wsdl, $options);
    }

    /**
     * Crea el cliente Greenter usando exclusivamente el certificado privado.
     */
    private function buildSee(): See
    {
        foreach (['ruc', 'usuario_sol', 'clave_sol'] as $field) {
            if (empty($this->settings[$field])) {
                throw new RuntimeException("El campo '{$field}' es requerido para facturación electrónica.");
            }
        }

        $certificatePath = $this->certificateDiskPath();
        $disk = Storage::disk(self::STORAGE_DISK);

        if ($certificatePath === '' || ! $disk->exists($certificatePath)) {
            throw new RuntimeException(
                'Certificado digital no encontrado en el almacenamiento privado. Vuelva a subirlo en los ajustes SUNAT.'
            );
        }

        $certificate = $disk->get($certificatePath);
        if (! is_string($certificate) || trim($certificate) === '') {
            throw new RuntimeException('El certificado digital privado está vacío o no se puede leer.');
        }

        $see = new See;
        $see->setCertificate($certificate);

        return $see;
    }

    private function certificateDiskPath(): string
    {
        $path = trim((string) ($this->settings['certificate_disk_path'] ?? ''));
        if ($path !== '') {
            return ltrim($path, '/');
        }

        $legacyPath = ltrim(trim((string) ($this->settings['certificate_path'] ?? '')), '/');

        return str_starts_with($legacyPath, 'facturacion/')
            ? substr($legacyPath, strlen('facturacion/'))
            : $legacyPath;
    }

    /**
     * Los registros antiguos podían contener la clave SOL sin cifrar.
     */
    private function decryptClaveSol(string $value): string
    {
        try {
            return Crypt::decryptString($value);
        } catch (Throwable) {
            if ($this->looksLikeEncryptedPayload($value)) {
                throw new RuntimeException(
                    'La Clave SOL cifrada no se puede descifrar con la clave actual de la aplicación. Vuelva a guardarla.'
                );
            }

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

    private function sendSignedXmlSecure(string $officialName, string $xml): ?BillResult
    {
        $environment = (string) ($this->settings['ambiente'] ?? '');
        $endpoint = match ($environment) {
            'produccion' => SunatEndpoints::FE_PRODUCCION,
            'beta' => SunatEndpoints::FE_BETA,
            default => throw new RuntimeException(
                'El ambiente SUNAT debe ser beta o producción; no se enviará a un destino implícito.'
            ),
        };
        $endpointHost = parse_url($endpoint, PHP_URL_HOST);
        if (! is_string($endpointHost) || $endpointHost === '') {
            throw new RuntimeException('El endpoint de emisión SUNAT no es válido.');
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
        $client = $factory(WsdlProvider::getBillPath(), [
            'stream_context' => $streamContext,
            'exceptions' => true,
            'connection_timeout' => 30,
            'cache_wsdl' => WSDL_CACHE_MEMORY,
            'soap_version' => SOAP_1_1,
            'trace' => false,
        ]);
        if (! $client instanceof SoapClient) {
            throw new RuntimeException('La fábrica SOAP de emisión debe devolver un cliente Greenter válido.');
        }

        $client->setCredentials(
            (string) $this->settings['ruc'].(string) $this->settings['usuario_sol'],
            $this->decryptClaveSol((string) $this->settings['clave_sol'])
        );
        $client->setService($endpoint);

        $sender = new BillSender;
        $sender->setClient($client);
        $result = $sender->send($officialName, $xml);

        return $result instanceof BillResult ? $result : null;
    }

    /**
     * Resuelve Factura/Boleta usando el Catálogo 06 persistido en el contacto.
     * La inferencia por longitud se conserva únicamente para contactos antiguos.
     *
     * @return array{tipo_comprobante: string, tipo_doc_cliente: string}
     */
    public function detectTipoDoc(
        ?string $taxNumber,
        ?string $documentType = null,
        ?string $requestedDocumentType = null
    ): array {
        $taxNumber = strtoupper((string) preg_replace('/\s+/u', '', trim((string) $taxNumber)));
        $documentType = trim((string) $documentType);

        if ($documentType === '') {
            $documentType = Contact::inferSunatDocumentType($taxNumber);
        }

        if (! array_key_exists($documentType, Contact::SUNAT_DOCUMENT_TYPES)) {
            throw new InvalidArgumentException('El tipo de documento del cliente no pertenece al Catálogo 06 soportado.');
        }

        $requestedDocumentType = trim((string) $requestedDocumentType);
        if ($requestedDocumentType !== '' && ! in_array($requestedDocumentType, ['01', '03'], true)) {
            throw new InvalidArgumentException('El tipo de comprobante debe ser Factura (01) o Boleta (03).');
        }

        $voucherType = $requestedDocumentType !== ''
            ? $requestedDocumentType
            : ($documentType === '6' ? '01' : '03');
        if ($voucherType === '01' && $documentType !== '6') {
            throw new InvalidArgumentException('La factura requiere que el cliente tenga RUC (Catálogo 06, código 6).');
        }

        return [
            'tipo_comprobante' => $voucherType,
            'tipo_doc_cliente' => $documentType,
        ];
    }

    /**
     * Firma, envía y persiste un CPE. Los reintentos técnicos reutilizan el mismo
     * documento; una corrección posterior a un rechazo conserva el CPE rechazado
     * y reserva un nuevo correlativo para el documento corregido.
     */
    public function send(Transaction $transaction, ?string $requestedDocumentType = null): array
    {
        $accepted = Comprobante::query()
            ->where('business_id', $transaction->business_id)
            ->where('transaction_id', $transaction->id)
            ->whereIn('estado', self::ACCEPTED_STATES)
            ->latest('id')
            ->first();
        if ($accepted !== null) {
            return $this->resultForExisting($accepted, true, 'El comprobante ya fue aceptado por SUNAT.');
        }

        $existing = Comprobante::query()
            ->where('business_id', $transaction->business_id)
            ->where('transaction_id', $transaction->id)
            ->latest('id')
            ->first();
        $comprobante = $existing;

        if ($existing !== null && $existing->estado === 'anulado') {
            return $this->resultForExisting(
                $existing,
                false,
                'El comprobante está anulado y no puede reenviarse.'
            );
        }

        if ($existing !== null && $existing->estado === 'envio_incierto') {
            return $this->resultForExisting(
                $existing,
                false,
                'El envío anterior quedó incierto. Consulte o recupere el CDR antes de volver a transmitir.'
            );
        }

        try {
            $transaction->loadMissing([
                'contact',
                'business.currency',
                'payment_lines',
                'sell_lines.product.unit',
                'sell_lines.line_tax',
                'sell_lines.sub_unit',
                'service_line.line_tax',
            ]);

            $tipoInfo = $this->detectTipoDoc(
                $transaction->contact?->tax_number,
                $transaction->contact?->sunat_document_type,
                $requestedDocumentType
            );
            $this->validateForEmission($transaction, $tipoInfo);
            $calculation = $this->calculateInvoiceData($transaction);
            $this->validateBuildPrerequisites($transaction, $calculation);
            $see = $this->buildSee();

            $tipoComprobante = $tipoInfo['tipo_comprobante'];
            $serie = $this->resolveSeries($tipoComprobante);

            $comprobante = $this->findOrReserveComprobante(
                $transaction,
                $tipoComprobante,
                $serie
            );

            if (in_array($comprobante->estado, self::ACCEPTED_STATES, true)) {
                return $this->resultForExisting($comprobante, true, 'El comprobante ya fue aceptado por SUNAT.');
            }

            if ($comprobante->tipo_doc !== $tipoComprobante || strtoupper($comprobante->serie) !== $serie) {
                return $this->resultForExisting(
                    $comprobante,
                    false,
                    'El tipo de documento del cliente cambió después de reservar la numeración SUNAT. Revise la venta.'
                );
            }

            $invoice = $this->buildInvoice(
                $transaction,
                $tipoInfo,
                $serie,
                (int) $comprobante->correlativo,
                $calculation
            );

            if (! $this->claimForProcessing($comprobante)) {
                $comprobante->refresh();

                return $this->resultForExisting(
                    $comprobante,
                    in_array($comprobante->estado, self::ACCEPTED_STATES, true),
                    $comprobante->estado === 'envio_incierto'
                        ? 'El envío quedó incierto. Recupere el CDR antes de volver a transmitir.'
                        : 'El comprobante ya está siendo procesado por otra solicitud.'
                );
            }

            $processingToken = (string) $comprobante->processing_token;

            return $this->signAndSend($see, $invoice, $comprobante, $processingToken);
        } catch (Throwable $e) {
            report($e);

            return [
                'success' => false,
                'estado' => $comprobante?->estado ?? 'error',
                'message' => $this->safeExceptionMessage(
                    $e,
                    'No se pudo preparar el comprobante electrónico. Revise el registro del servidor.'
                ),
                'comprobante' => $comprobante,
            ];
        }
    }

    private function signAndSend(
        See $see,
        Invoice $invoice,
        Comprobante $comprobante,
        string $processingToken
    ): array {
        $disk = Storage::disk(self::STORAGE_DISK);
        $officialName = $invoice->getName();
        $xmlPath = $comprobante->xml_path ?: 'cpe/'.$comprobante->business_id.'/'.$officialName.'.xml';
        $sendStarted = false;

        try {
            if ($comprobante->xml_path !== null) {
                if (! $disk->exists($xmlPath)) {
                    throw new RuntimeException(
                        'El registro indica que el CPE ya fue firmado, pero su XML privado no existe. No se generará otro XML.'
                    );
                }

                $xml = $disk->get($xmlPath);
            } else {
                $xml = $see->getXmlSigned($invoice);
                if (! is_string($xml) || trim($xml) === '') {
                    throw new RuntimeException('Greenter no pudo generar el XML firmado.');
                }

                $disk->put($xmlPath, $xml, ['visibility' => 'private']);
            }

            if (! is_string($xml) || trim($xml) === '') {
                throw new RuntimeException('El XML firmado almacenado está vacío.');
            }

            $storedHash = $this->extractXmlHash($xml);
            if ($storedHash === null) {
                throw new RuntimeException('El XML no contiene el DigestValue de la firma digital.');
            }

            if ($comprobante->xml_hash !== null && ! hash_equals((string) $comprobante->xml_hash, $storedHash)) {
                throw new RuntimeException('El XML firmado fue alterado después de su generación.');
            }

            $this->updateClaimedComprobante($comprobante, $processingToken, [
                'pendiente', 'error', 'firmado',
            ], [
                'estado' => 'firmado',
                'emisor_ruc' => (string) $this->settings['ruc'],
                'document_name' => $officialName,
                'hash' => $storedHash,
                'xml_hash' => $storedHash,
                'xml_path' => $xmlPath,
            ]);

            $this->updateClaimedComprobante($comprobante, $processingToken, ['firmado'], [
                'estado' => 'enviando',
                'hash' => $storedHash,
                'xml_hash' => $storedHash,
                'xml_path' => $xmlPath,
                'last_attempt_at' => now(),
            ]);

            $sendStarted = true;
            /** @var BillResult|null $result */
            $result = $this->sendSignedXmlSecure($officialName, $xml);

            if (! $result instanceof BillResult) {
                throw new RuntimeException('SUNAT no devolvió una respuesta válida para el envío.');
            }

            if (! $result->isSuccess()) {
                return $this->storeTransportError($comprobante, $result, $xmlPath, $storedHash, $processingToken);
            }

            $cdr = $result->getCdrResponse();
            if ($cdr === null) {
                throw new RuntimeException('SUNAT respondió sin un CDR procesable.');
            }
            $this->assertCdrReferenceMatches(
                (string) $cdr->getId(),
                $officialName,
                (string) $invoice->getSerie().'-'.(string) $invoice->getCorrelativo()
            );

            $cdrZip = $result->getCdrZip();
            if (! is_string($cdrZip) || $cdrZip === '') {
                throw new RuntimeException('SUNAT respondió sin el archivo ZIP del CDR.');
            }

            $cdrPath = 'cdr/'.$comprobante->business_id.'/R-'.$officialName.'.zip';
            $disk->put($cdrPath, $cdrZip, ['visibility' => 'private']);

            $rawCode = trim((string) $cdr->getCode());
            if ($rawCode === '' || ! ctype_digit($rawCode)) {
                throw new RuntimeException('El CDR de SUNAT no contiene un código de respuesta decimal válido.');
            }

            $code = (int) $rawCode;
            $accepted = $code === 0 || $code >= 4000;
            $estado = $accepted
                ? ($code === 0 ? 'aceptado' : 'aceptado_observado')
                : 'rechazado';
            $notes = $cdr->getNotes();
            $normalizedNotes = is_array($notes)
                ? $notes
                : ($notes === null || $notes === '' ? [] : [(string) $notes]);
            $now = now();

            $this->updateClaimedComprobante($comprobante, $processingToken, ['enviando'], [
                'estado' => $estado,
                'hash' => $storedHash,
                'xml_hash' => $storedHash,
                'cdr_id' => $cdr->getId(),
                'sunat_code' => $rawCode,
                'sunat_description' => (string) $cdr->getDescription(),
                // Query-builder updates bypass Eloquent casts. Persist JSON
                // explicitly so a valid CDR with observations cannot fail
                // after SUNAT has already processed the document.
                'sunat_notes' => $this->encodeSunatNotes($normalizedNotes),
                'xml_path' => $xmlPath,
                'cdr_path' => $cdrPath,
                'enviado_at' => $now,
                'accepted_at' => $accepted ? $now : null,
                'processing_token' => null,
                'processing_started_at' => null,
            ]);

            return [
                'success' => $accepted,
                'estado' => $estado,
                'code' => $rawCode,
                'description' => (string) $cdr->getDescription(),
                'comprobante' => $comprobante->fresh(),
            ];
        } catch (Throwable $e) {
            report($e);
            $estado = $sendStarted ? 'envio_incierto' : 'error';
            $comprobante->newQuery()
                ->whereKey($comprobante->id)
                ->where('processing_token', $processingToken)
                ->update([
                    'estado' => $estado,
                    'sunat_description' => $this->safeExceptionMessage(
                        $e,
                        $sendStarted
                            ? 'El envío no pudo confirmarse. Recupere el CDR antes de reintentar.'
                            : 'No se pudo firmar o almacenar el comprobante electrónico.'
                    ),
                    'enviado_at' => $sendStarted ? now() : $comprobante->enviado_at,
                    'processing_token' => null,
                    'processing_started_at' => null,
                    'updated_at' => now(),
                ]);

            $comprobante->refresh();

            return [
                'success' => false,
                'estado' => $estado,
                'message' => $sendStarted
                    ? 'El envío no pudo confirmarse. No reenvíe: primero consulte o recupere el CDR.'
                    : $this->safeExceptionMessage(
                        $e,
                        'No se pudo firmar o almacenar el comprobante electrónico. Revise el registro del servidor.'
                    ),
                'comprobante' => $comprobante,
            ];
        }
    }

    private function storeTransportError(
        Comprobante $comprobante,
        BillResult $result,
        string $xmlPath,
        string $xmlHash,
        string $processingToken
    ): array {
        $error = $result->getError();
        $code = (string) ($error?->getCode() ?? '');
        $message = (string) ($error?->getMessage() ?? 'SUNAT rechazó la comunicación sin detalle.');
        $numericCode = ctype_digit($code) ? (int) $code : null;
        $estado = $numericCode !== null && $numericCode >= 2000 && $numericCode <= 3999
            ? 'rechazado'
            : 'envio_incierto';

        $this->updateClaimedComprobante($comprobante, $processingToken, ['enviando'], [
            'estado' => $estado,
            'sunat_code' => $code,
            'sunat_description' => $message,
            'xml_path' => $xmlPath,
            'hash' => $xmlHash,
            'xml_hash' => $xmlHash,
            'enviado_at' => now(),
            'processing_token' => null,
            'processing_started_at' => null,
        ]);

        $comprobante->refresh();

        return [
            'success' => false,
            'estado' => $estado,
            'code' => $code,
            'message' => $message,
            'comprobante' => $comprobante,
        ];
    }

    private function findOrReserveComprobante(
        Transaction $transaction,
        string $tipoComprobante,
        string $serie
    ): Comprobante {
        try {
            return DB::transaction(function () use (
                $transaction,
                $tipoComprobante,
                $serie
            ): Comprobante {
                // Serialize every attempt for the same sale. A rejected number
                // is never reused, but a corrected sale may reserve a new one.
                Transaction::query()
                    ->where('business_id', $transaction->business_id)
                    ->whereKey($transaction->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $existing = Comprobante::query()
                    ->where('business_id', $transaction->business_id)
                    ->where('transaction_id', $transaction->id)
                    ->lockForUpdate()
                    ->latest('id')
                    ->first();

                if ($existing !== null && $existing->estado !== 'rechazado') {
                    return $existing;
                }

                $attempt = Comprobante::query()
                    ->where('business_id', $transaction->business_id)
                    ->where('transaction_id', $transaction->id)
                    ->count() + 1;
                $idempotencyKey = $attempt === 1
                    ? 'sell:'.$transaction->id
                    : 'sell:'.$transaction->id.':attempt:'.$attempt;

                $correlativo = $this->correlativos->reserve(
                    (int) $transaction->business_id,
                    $tipoComprobante,
                    $serie
                );

                return Comprobante::create([
                    'business_id' => $transaction->business_id,
                    'transaction_id' => $transaction->id,
                    'tipo_doc' => $tipoComprobante,
                    'serie' => $serie,
                    'correlativo' => (string) $correlativo,
                    'nombre_comprobante' => $serie.'-'.$correlativo,
                    'emisor_ruc' => (string) $this->settings['ruc'],
                    'document_name' => (string) $this->settings['ruc'].'-'.$tipoComprobante.'-'.$serie.'-'.$correlativo,
                    'idempotency_key' => $idempotencyKey,
                    'estado' => 'pendiente',
                ]);
            }, 5);
        } catch (QueryException $e) {
            $existing = Comprobante::query()
                ->where('business_id', $transaction->business_id)
                ->where('transaction_id', $transaction->id)
                ->latest('id')
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            throw $e;
        }
    }

    private function claimForProcessing(Comprobante $comprobante): bool
    {
        return DB::transaction(function () use ($comprobante): bool {
            $locked = Comprobante::query()->whereKey($comprobante->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->estado, array_merge(self::ACCEPTED_STATES, self::FINAL_STATES), true)
                || $locked->estado === 'envio_incierto') {
                return false;
            }

            if ($locked->processing_token !== null && $locked->processing_started_at !== null) {
                $startedAt = CarbonImmutable::parse($locked->processing_started_at);
                if ($startedAt->greaterThan(now()->subMinutes(self::PROCESSING_TTL_MINUTES))) {
                    return false;
                }
            }

            // Si otro proceso alcanzó el envío SOAP y su lease expiró, nunca
            // se autoriza una retransmisión: primero debe recuperarse el CDR.
            if ($locked->estado === 'enviando') {
                $locked->update([
                    'estado' => 'envio_incierto',
                    'sunat_description' => 'El proceso de envío perdió su lease. Recupere el CDR antes de reintentar.',
                    'processing_token' => null,
                    'processing_started_at' => null,
                ]);
                $comprobante->estado = 'envio_incierto';

                return false;
            }

            $token = (string) Str::uuid();
            $locked->update([
                'processing_token' => $token,
                'processing_started_at' => now(),
                'attempt_count' => ((int) $locked->attempt_count) + 1,
                'last_attempt_at' => now(),
            ]);

            $comprobante->processing_token = $token;
            $comprobante->processing_started_at = $locked->processing_started_at;

            return true;
        }, 5);
    }

    private function updateClaimedComprobante(
        Comprobante $comprobante,
        string $processingToken,
        array $expectedStates,
        array $attributes
    ): void {
        $attributes['updated_at'] = now();
        $updated = Comprobante::query()
            ->whereKey($comprobante->id)
            ->where('processing_token', $processingToken)
            ->whereIn('estado', $expectedStates)
            ->update($attributes);

        if ($updated !== 1) {
            throw new RuntimeException(
                'Se perdió el control exclusivo del envío. No se retransmitirá el comprobante automáticamente.'
            );
        }

        $comprobante->forceFill($attributes);
    }

    private function resultForExisting(Comprobante $comprobante, bool $success, string $message): array
    {
        return [
            'success' => $success,
            'estado' => $comprobante->estado,
            'code' => $comprobante->sunat_code,
            'description' => $success
                ? ($comprobante->sunat_description ?: $message)
                : null,
            'message' => $message,
            'comprobante' => $comprobante,
        ];
    }

    /**
     * Construye una Invoice UBL 2.1 reconciliando cabecera y detalles.
     */
    public function buildInvoice(
        Transaction $transaction,
        array $tipoInfo,
        string $serie,
        int $correlativo,
        ?array $calculation = null
    ): Invoice {
        $calculation ??= $this->calculateInvoiceData($transaction);
        $contact = $transaction->contact;
        $business = $transaction->business;
        $currency = $this->resolveCurrency($business?->currency?->code);

        $address = (new Address)
            ->setUbigueo((string) ($this->settings['ubigeo'] ?? ''))
            ->setDepartamento(strtoupper((string) ($this->settings['departamento'] ?? '')))
            ->setProvincia(strtoupper((string) ($this->settings['provincia'] ?? '')))
            ->setDistrito(strtoupper((string) ($this->settings['distrito'] ?? '')))
            ->setUrbanizacion('-')
            ->setDireccion((string) ($this->settings['direccion'] ?? ''))
            ->setCodLocal('0000');

        $company = (new Company)
            ->setRuc((string) $this->settings['ruc'])
            ->setRazonSocial((string) ($this->settings['razon_social'] ?? $business?->name ?? ''))
            ->setNombreComercial((string) ($this->settings['nombre_comercial'] ?? $business?->name ?? ''))
            ->setAddress($address);

        $tipoDocCliente = (string) $tipoInfo['tipo_doc_cliente'];
        $numDocCliente = strtoupper((string) preg_replace('/\s+/u', '', (string) ($contact?->tax_number ?? '')));
        if ($tipoDocCliente === '0') {
            $numDocCliente = '-';
        }
        $clientName = $this->clientName($contact);
        if ($tipoDocCliente === '0' && $clientName === '') {
            $clientName = 'CLIENTES VARIOS';
        }

        $client = (new Client)
            ->setTipoDoc($tipoDocCliente)
            ->setNumDoc($numDocCliente)
            ->setRznSocial($clientName);

        $issueDate = CarbonImmutable::parse(
            $transaction->transaction_date,
            'America/Lima'
        )->setTimezone('America/Lima');

        $invoice = (new Invoice)
            ->setUblVersion('2.1')
            ->setTipoOperacion('0101')
            ->setTipoDoc((string) $tipoInfo['tipo_comprobante'])
            ->setSerie($serie)
            ->setCorrelativo((string) $correlativo)
            ->setFechaEmision($issueDate->toDateTimeImmutable())
            ->setTipoMoneda($currency)
            ->setCompany($company)
            ->setClient($client)
            ->setMtoOperGravadas($calculation['gravadas'] > 0 ? $calculation['gravadas'] : null)
            ->setMtoOperExoneradas($calculation['exoneradas'] > 0 ? $calculation['exoneradas'] : null)
            ->setMtoOperInafectas($calculation['inafectas'] > 0 ? $calculation['inafectas'] : null)
            ->setMtoIGV($calculation['igv'])
            ->setTotalImpuestos($calculation['igv'])
            ->setValorVenta($calculation['valor_venta'])
            ->setSubTotal($calculation['subtotal'])
            ->setMtoImpVenta($calculation['total'])
            ->setDetails($calculation['details'])
            ->setLegends([
                (new Legend)
                    ->setCode('1000')
                    ->setValue('SON '.$this->numberToWords($calculation['total']).' '.$this->currencyWords($currency)),
            ]);

        if (abs($calculation['redondeo']) >= 0.005) {
            $invoice->setRedondeo($calculation['redondeo']);
        }

        $this->applyPaymentTerms($invoice, $transaction, $currency, $calculation['total'], $issueDate);

        return $invoice;
    }

    /**
     * @return array{details: array<int, SaleDetail>, gravadas: float, exoneradas: float,
     *     inafectas: float, igv: float, valor_venta: float, subtotal: float,
     *     total: float, redondeo: float}
     */
    public function calculateInvoiceData(Transaction $transaction): array
    {
        $this->assertUnsupportedAdjustmentsAreEmpty($transaction);

        $details = [];
        $totals = ['10' => 0.0, '20' => 0.0, '30' => 0.0];
        $igv = 0.0;
        $plate = $this->resolveVehiclePlate($transaction);

        foreach ($transaction->sell_lines as $line) {
            if (($line->children_type ?? '') === 'combo') {
                continue;
            }

            $detailData = $this->calculateLine($line, $plate);
            $details[] = $detailData['detail'];
            $totals[$detailData['affectation']] += $detailData['base'];
            $igv += $detailData['igv'];
        }

        //Servicio / mano de obra (caja de reparaciones): ítem de servicio, no es un producto.
        if ($transaction->service_line !== null) {
            $detailData = $this->calculateLine($transaction->service_line, $plate);
            $details[] = $detailData['detail'];
            $totals[$detailData['affectation']] += $detailData['base'];
            $igv += $detailData['igv'];
        }

        if ($details === []) {
            throw new RuntimeException('La venta no contiene líneas facturables.');
        }

        $gravadas = round($totals['10'], 2);
        $exoneradas = round($totals['20'], 2);
        $inafectas = round($totals['30'], 2);
        $igv = round($igv, 2);
        $valorVenta = round($gravadas + $exoneradas + $inafectas, 2);
        $subtotal = round($valorVenta + $igv, 2);
        $transactionTotal = round((float) $transaction->final_total, 2);
        $redondeo = round($transactionTotal - $subtotal, 2);
        $recordedRounding = round((float) ($transaction->round_off_amount ?? 0), 2);

        if (abs($redondeo - $recordedRounding) > 0.001) {
            throw new RuntimeException(sprintf(
                'Los detalles suman %.2f y el redondeo registrado es %.2f, pero la venta totaliza %.2f.',
                $subtotal,
                $recordedRounding,
                $transactionTotal
            ));
        }
        if (abs($recordedRounding) > 0.05) {
            throw new RuntimeException('El redondeo registrado excede S/ 0.05 y requiere revisión antes de emitir.');
        }

        return [
            'details' => $details,
            'gravadas' => $gravadas,
            'exoneradas' => $exoneradas,
            'inafectas' => $inafectas,
            'igv' => $igv,
            'valor_venta' => $valorVenta,
            'subtotal' => $subtotal,
            'total' => $transactionTotal,
            'redondeo' => $recordedRounding,
        ];
    }

    /**
     * @return array{detail: SaleDetail, affectation: string, base: float, igv: float}
     */
    private function calculateLine(mixed $line, ?string $plate): array
    {
        $quantity = (float) $line->quantity;
        if ($quantity <= 0) {
            throw new RuntimeException('SUNAT no admite cantidades iguales o menores a cero en una factura o boleta.');
        }

        $defaultAffectation = (string) ($this->settings['afectacion_igv_default'] ?? '10');
        if (! in_array($defaultAffectation, ['10', '20', '30'], true)) {
            throw new RuntimeException('La afectación IGV predeterminada no pertenece al Catálogo 07 soportado.');
        }

        $taxRate = $line->line_tax?->amount;
        $hasConfiguredTax = $line->tax_id !== null && $taxRate !== null;
        $rate = $hasConfiguredTax ? (float) $taxRate : (float) ($this->settings['igv_porcentaje'] ?? 18);

        if ($hasConfiguredTax && abs($rate - 18.0) <= 0.0001) {
            $affectation = '10';
        } elseif ($hasConfiguredTax && abs($rate) <= 0.0001 && in_array($defaultAffectation, ['20', '30'], true)) {
            $affectation = $defaultAffectation;
        } elseif (! $hasConfiguredTax && in_array($defaultAffectation, ['20', '30'], true)) {
            $affectation = $defaultAffectation;
        } elseif (! $hasConfiguredTax) {
            throw new RuntimeException(
                'La línea gravada no tiene IGV configurado en el POS. Asígnele una tasa de 18 % antes de emitir; no se inventará impuesto durante el envío.'
            );
        } else {
            throw new RuntimeException(
                'Hay una tasa de impuesto sin mapeo SUNAT. Configure 18 % gravado o una afectación exonerada/inafecta.'
            );
        }

        $netStored = (float) ($line->unit_price ?? 0);
        $netInclusive = (float) ($line->unit_price_inc_tax ?? 0);
        $beforeStored = (float) ($line->unit_price_before_discount ?? $netStored);

        if ($netInclusive < 0 || $netStored < 0 || $beforeStored < 0) {
            throw new RuntimeException('SUNAT no admite precios negativos en una línea de venta.');
        }
        if ($netInclusive <= 0 || $beforeStored <= 0) {
            throw new RuntimeException(
                'Las operaciones gratuitas requieren afectaciones y leyendas SUNAT específicas; este flujo solo admite líneas onerosas con precio mayor a cero.'
            );
        }

        if ($affectation === '10') {
            if (abs($rate - 18.0) > 0.0001) {
                throw new RuntimeException('La operación gravada requiere la tasa IGV vigente de 18 %.');
            }

            if ($netStored <= 0) {
                throw new RuntimeException('La línea gravada debe tener una base imponible mayor a cero.');
            }

            if ($hasConfiguredTax) {
                $netBaseUnit = $netStored;
                $beforeBaseUnit = max($beforeStored, $netBaseUnit);
                $expectedInclusive = $netBaseUnit * 1.18;
                if (abs($expectedInclusive - $netInclusive) > 0.02) {
                    throw new RuntimeException('El precio con IGV de una línea no coincide con su base más 18 %.');
                }
            }

            $base = round($netBaseUnit * $quantity, 2);
            $lineInclusive = round($netInclusive * $quantity, 2);
            $lineIgv = round($lineInclusive - $base, 2);
            $percentage = 18.0;
        } else {
            $netBaseUnit = $netInclusive;
            $beforeBaseUnit = max($beforeStored, $netBaseUnit);
            $base = round($netBaseUnit * $quantity, 2);
            $lineIgv = 0.0;
            $percentage = 0.0;
        }

        $isServiceLine = $line instanceof TransactionServiceLine;
        $description = $isServiceLine
            ? TransactionServiceLine::DESCRIPTION
            : (string) ($line->product?->name ?? 'PRODUCTO '.$line->product_id);
        $description = strtoupper($description);
        $description = str_replace(']]>', ']] >', trim($description));
        $product = $isServiceLine ? null : $line->product;
        $sku = $isServiceLine
            ? TransactionServiceLine::SUNAT_CODE
            : trim((string) ($product?->sku ?? $line->product_id));
        $unitShort = strtoupper(trim((string) ($product?->unit?->short_name ?? '')));
        if ($isServiceLine) {
            $unitCode = 'ZZ';
        } elseif (in_array($unitShort, self::SUPPORTED_UNITS, true)) {
            $unitCode = $unitShort;
        } elseif ($product !== null && (int) $product->enable_stock === 1) {
            $unitCode = 'NIU';
        } elseif ($product !== null && (int) $product->enable_stock === 0) {
            $unitCode = 'ZZ';
        } else {
            $unitCode = strtoupper(trim((string) ($this->settings['unidad_sunat_default'] ?? 'ZZ')));
        }
        if (! in_array($unitCode, self::SUPPORTED_UNITS, true)) {
            $unitCode = 'ZZ';
        }

        $detail = (new SaleDetail)
            ->setCodProducto($sku)
            ->setUnidad($unitCode)
            ->setCantidad($quantity)
            ->setMtoValorUnitario(round($beforeBaseUnit, 10))
            ->setDescripcion($description)
            ->setMtoBaseIgv($base)
            ->setPorcentajeIgv($percentage)
            ->setIgv($lineIgv)
            ->setTipAfeIgv($affectation)
            ->setTotalImpuestos($lineIgv)
            ->setMtoValorVenta($base)
            ->setMtoPrecioUnitario(round($netBaseUnit + ($lineIgv / $quantity), 10));

        $discount = round(($beforeBaseUnit - $netBaseUnit) * $quantity, 2);
        $discountBase = round($beforeBaseUnit * $quantity, 2);
        if ($discount > 0 && $discountBase > 0) {
            $detail->setDescuentos([
                (new Charge)
                    ->setCodTipo('00')
                    ->setMontoBase($discountBase)
                    ->setFactor($discount / $discountBase)
                    ->setMonto($discount),
            ]);
        }

        if ($plate !== null) {
            $detail->setAtributos([
                (new DetailAttribute)
                    ->setName('Gastos Art. 37 Renta: Número de Placa')
                    ->setCode('7000')
                    ->setValue($plate),
            ]);
        }

        return [
            'detail' => $detail,
            'affectation' => $affectation,
            'base' => $base,
            'igv' => $lineIgv,
        ];
    }

    private function assertUnsupportedAdjustmentsAreEmpty(Transaction $transaction): void
    {
        $unsupported = [
            'tax_amount' => 'impuesto global',
            'discount_amount' => 'descuento global',
            'shipping_charges' => 'cargo de envío',
            'packing_charge' => 'cargo de embalaje/servicio',
            'rp_redeemed_amount' => 'canje de puntos',
        ];

        foreach ($unsupported as $attribute => $label) {
            if (abs((float) ($transaction->{$attribute} ?? 0)) >= 0.005) {
                throw new RuntimeException(
                    "La venta contiene {$label} sin desglose tributario por línea. Regularícelo antes de emitir a SUNAT."
                );
            }
        }

        foreach ($transaction->getAttributes() as $attribute => $value) {
            if (str_starts_with($attribute, 'additional_expense_value_') && abs((float) $value) >= 0.005) {
                throw new RuntimeException(
                    'La venta contiene gastos adicionales sin afectación tributaria SUNAT configurada.'
                );
            }
        }
    }

    private function applyPaymentTerms(
        Invoice $invoice,
        Transaction $transaction,
        string $currency,
        float $total,
        CarbonImmutable $issueDate
    ): void {
        $terms = $this->resolvePaymentTerms($transaction, $total, $issueDate);
        if (! $terms['credit']) {
            $invoice->setFormaPago(new FormaPagoContado);

            return;
        }

        $dueDate = $terms['due_date'];
        $pending = $terms['pending'];

        $invoice
            ->setFormaPago(new FormaPagoCredito($pending, $currency))
            ->setFecVencimiento($dueDate->toDateTimeImmutable())
            ->setCuotas([
                (new Cuota)
                    ->setMoneda($currency)
                    ->setMonto($pending)
                    ->setFechaPago($dueDate->toDateTimeImmutable()),
            ]);
    }

    /** @return array{credit: bool, pending: float, due_date: CarbonImmutable|null} */
    private function resolvePaymentTerms(
        Transaction $transaction,
        float $total,
        CarbonImmutable $issueDate
    ): array {
        $paid = 0.0;
        $ignoredLaterPayment = false;
        foreach ($transaction->payment_lines as $payment) {
            $paidOn = $payment->paid_on ?? null;
            if ($paidOn !== null && $paidOn !== '') {
                try {
                    $paymentDate = CarbonImmutable::parse((string) $paidOn, 'America/Lima')
                        ->setTimezone('America/Lima')
                        ->startOfDay();
                } catch (Throwable) {
                    throw new RuntimeException(
                        'Una línea de pago tiene una fecha inválida. Corríjala antes de emitir a SUNAT.'
                    );
                }

                // Forma de pago describes the situation on the issue date.
                // A collection recorded on a later date cannot retroactively
                // turn a credit invoice into a cash invoice.
                if ($paymentDate->greaterThan($issueDate->startOfDay())) {
                    $ignoredLaterPayment = true;

                    continue;
                }
            }

            $amount = (float) ($payment->amount ?? 0);
            $paid += ! empty($payment->is_return) ? -$amount : $amount;
        }

        $pending = round(max(0, $total - $paid), 2);
        if ($transaction->payment_status === 'paid' && $pending > 0.01 && ! $ignoredLaterPayment) {
            throw new RuntimeException(
                'La venta figura pagada, pero sus pagos no cubren el total. Corrija la conciliación antes de emitir.'
            );
        }
        if ($pending <= 0.01) {
            return ['credit' => false, 'pending' => 0.0, 'due_date' => null];
        }

        $termNumber = (int) $transaction->pay_term_number;
        $termType = (string) $transaction->pay_term_type;
        if ($termNumber <= 0 || ! in_array($termType, ['days', 'months'], true)) {
            throw new RuntimeException(
                'La venta tiene saldo pendiente. Indique el plazo de pago para declarar Crédito y su cuota a SUNAT.'
            );
        }

        $dueDate = $termType === 'months'
            ? $issueDate->addMonths($termNumber)
            : $issueDate->addDays($termNumber);

        if ($dueDate->lessThan($issueDate)) {
            throw new RuntimeException('La fecha de vencimiento del crédito no puede ser anterior a la emisión.');
        }

        return ['credit' => true, 'pending' => $pending, 'due_date' => $dueDate];
    }

    private function validateBuildPrerequisites(Transaction $transaction, array $calculation): void
    {
        $this->resolveCurrency($transaction->business?->currency?->code);
        $issueDate = CarbonImmutable::parse($transaction->transaction_date, 'America/Lima')
            ->setTimezone('America/Lima');
        $this->resolvePaymentTerms($transaction, (float) $calculation['total'], $issueDate);
    }

    /**
     * Reglas que deben fallar antes de consumir un correlativo.
     */
    private function validateForEmission(Transaction $transaction, array $tipoInfo): void
    {
        if ($transaction->type !== 'sell' || $transaction->status !== 'final') {
            throw new RuntimeException('Solo se pueden emitir ventas finalizadas.');
        }

        if (! empty($transaction->is_export)) {
            throw new RuntimeException(
                'Las exportaciones requieren operación 0200 y afectación 40; este flujo de venta interna no las emitirá como 0101.'
            );
        }

        if ($transaction->contact === null || $transaction->business === null) {
            throw new RuntimeException('La venta no tiene cliente o empresa asociada.');
        }

        $issuerRuc = preg_replace('/\D/', '', (string) ($this->settings['ruc'] ?? ''));
        if (! Contact::isValidRuc($issuerRuc)) {
            throw new RuntimeException('El RUC del emisor no es válido.');
        }

        foreach (['razon_social', 'direccion', 'ubigeo', 'departamento', 'provincia', 'distrito'] as $field) {
            if (trim((string) ($this->settings[$field] ?? '')) === '') {
                throw new RuntimeException("Complete el campo '{$field}' del emisor en los ajustes SUNAT.");
            }
        }

        if (preg_match('/^\d{6}$/', (string) $this->settings['ubigeo']) !== 1) {
            throw new RuntimeException('El ubigeo del emisor debe tener seis dígitos.');
        }

        $documentType = (string) $tipoInfo['tipo_doc_cliente'];
        $documentNumber = strtoupper((string) preg_replace(
            '/\s+/u',
            '',
            (string) ($transaction->contact->tax_number ?? '')
        ));

        if ($documentType === '6' && ! Contact::isValidRuc($documentNumber)) {
            throw new RuntimeException('La factura requiere un RUC de cliente válido.');
        }
        if ($documentType === '1' && preg_match('/^\d{8}$/', $documentNumber) !== 1) {
            throw new RuntimeException('El DNI del cliente debe tener ocho dígitos.');
        }
        if (in_array($documentType, ['4', '7'], true)
            && preg_match('/^[A-Z0-9-]{1,20}$/', $documentNumber) !== 1) {
            throw new RuntimeException('El documento extranjero del cliente no tiene un formato válido.');
        }
        if ($documentType === '0') {
            $currency = $this->resolveCurrency($transaction->business?->currency?->code);
            if ($currency !== 'PEN') {
                throw new RuntimeException(
                    'Para una boleta en moneda distinta de PEN identifique al cliente; el límite de S/ 700 no se estimará con un tipo de cambio ambiguo.'
                );
            }

            if (round((float) $transaction->final_total, 2) > 700) {
                throw new RuntimeException('Una boleta mayor de S/ 700 requiere identificar al cliente.');
            }
        }

        if ($documentType !== '0' && $this->clientName($transaction->contact) === '') {
            throw new RuntimeException('El cliente no tiene nombre o razón social para el comprobante.');
        }

        $issueDate = CarbonImmutable::parse($transaction->transaction_date, 'America/Lima')->startOfDay();
        $today = CarbonImmutable::now('America/Lima')->startOfDay();
        if ($issueDate->greaterThan($today)) {
            throw new RuntimeException('La fecha de emisión no puede ser futura.');
        }

        $days = $issueDate->diffInDays($today);
        $maxDays = $tipoInfo['tipo_comprobante'] === '01' ? 3 : 5;
        if ($days > $maxDays) {
            throw new RuntimeException(
                $tipoInfo['tipo_comprobante'] === '01'
                    ? 'La factura excede el plazo de envío individual de tres días calendario.'
                    : 'La boleta excede el plazo de envío individual; debe informarse mediante Resumen Diario.'
            );
        }
    }

    private function resolveSeries(string $tipoComprobante): string
    {
        $serie = strtoupper(trim((string) ($tipoComprobante === '01'
            ? ($this->settings['serie_factura'] ?? '')
            : ($this->settings['serie_boleta'] ?? ''))));
        $prefix = $tipoComprobante === '01' ? 'F' : 'B';

        if (preg_match('/^'.$prefix.'[A-Z0-9]{3}$/', $serie) !== 1) {
            throw new RuntimeException("La serie {$serie} debe iniciar con {$prefix} y tener cuatro caracteres alfanuméricos.");
        }

        return $serie;
    }

    private function resolveCurrency(?string $storedCode): string
    {
        $code = strtoupper(trim((string) $storedCode));
        $code = match ($code) {
            'PE', 'SOL', 'SOLES' => 'PEN',
            default => $code,
        };

        if (! in_array($code, self::SUPPORTED_CURRENCIES, true)) {
            throw new RuntimeException(
                'La moneda no está habilitada para este flujo SUNAT. Configure PEN o USD antes de emitir.'
            );
        }

        return $code;
    }

    private function clientName(mixed $contact): string
    {
        if ($contact === null) {
            return '';
        }

        $name = trim((string) ($contact->billing_name
            ?? $contact->supplier_business_name
            ?? $contact->name
            ?? ''));

        return $name;
    }

    private function resolveVehiclePlate(Transaction $transaction): ?string
    {
        $source = trim((string) ($this->settings['campo_placa'] ?? ''));
        if ($source === '' || ! in_array($source, [
            'repair_serial_no',
            'custom_field_1',
            'custom_field_2',
            'custom_field_3',
            'custom_field_4',
        ], true)) {
            return null;
        }

        $plate = strtoupper(trim((string) ($transaction->{$source} ?? '')));
        if ($plate === '') {
            return null;
        }

        $plate = preg_replace('/[^A-Z0-9-]/', '', $plate);
        if ($plate === null || $plate === '' || strlen($plate) > 8) {
            throw new RuntimeException('La placa vehicular configurada debe tener hasta ocho caracteres.');
        }

        return $plate;
    }

    /**
     * Extrae el DigestValue que SUNAT exige también en el QR.
     */
    private function extractXmlHash(string $xml): ?string
    {
        $previousErrors = libxml_use_internal_errors(true);

        try {
            $dom = new \DOMDocument;
            if (! $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS)) {
                return null;
            }

            $nodes = $dom->getElementsByTagNameNS(
                'http://www.w3.org/2000/09/xmldsig#',
                'DigestValue'
            );

            return $nodes->length > 0 ? trim((string) $nodes->item(0)?->textContent) : null;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }
    }

    private function currencyWords(string $currency): string
    {
        return match ($currency) {
            'PEN' => 'SOLES',
            'USD' => 'DÓLARES AMERICANOS',
            default => $currency,
        };
    }

    private function numberToWords(float $amount): string
    {
        $amount = round($amount, 2);
        $integer = (int) floor($amount);
        $cents = (int) round(($amount - $integer) * 100);
        if ($cents === 100) {
            $integer++;
            $cents = 0;
        }

        return strtoupper($this->integerToWords($integer)).' CON '.str_pad((string) $cents, 2, '0', STR_PAD_LEFT).'/100';
    }

    private function safeExceptionMessage(Throwable $exception, string $fallback): string
    {
        // Only messages deliberately raised by this service are suitable for
        // the operator. Database, filesystem, SOAP and crypto exceptions stay
        // in the server log and must not expose implementation details.
        if (get_class($exception) === RuntimeException::class
            || get_class($exception) === InvalidArgumentException::class) {
            return $exception->getMessage();
        }

        return $fallback;
    }

    private function encodeSunatNotes(mixed $notes): string
    {
        $normalized = is_array($notes)
            ? array_values(array_map(static fn (mixed $note): string => (string) $note, $notes))
            : ($notes === null || $notes === '' ? [] : [(string) $notes]);

        return json_encode($normalized, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    private function assertCdrReferenceMatches(
        string $referenceId,
        string $officialName,
        string $documentId
    ): void {
        $referenceId = trim($referenceId);
        $normalized = str_starts_with($referenceId, 'R-')
            ? substr($referenceId, 2)
            : $referenceId;

        if ($normalized === '' || ! in_array($normalized, [$officialName, $documentId], true)) {
            throw new RuntimeException(
                'El CDR recibido no referencia el comprobante enviado. El estado permanecerá incierto.'
            );
        }
    }

    private function integerToWords(int $number): string
    {
        if ($number === 0) {
            return 'CERO';
        }

        $units = ['', 'UN', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE',
            'DIEZ', 'ONCE', 'DOCE', 'TRECE', 'CATORCE', 'QUINCE', 'DIECISEIS', 'DIECISIETE',
            'DIECIOCHO', 'DIECINUEVE', 'VEINTE'];
        $tens = ['', '', 'VEINTI', 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA'];
        $hundreds = ['', 'CIENTO', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS',
            'SEISCIENTOS', 'SETECIENTOS', 'OCHOCIENTOS', 'NOVECIENTOS'];
        $result = '';

        if ($number >= 1_000_000) {
            $millions = intdiv($number, 1_000_000);
            $result .= ($millions === 1 ? 'UN MILLON' : $this->integerToWords($millions).' MILLONES').' ';
            $number %= 1_000_000;
        }

        if ($number >= 1000) {
            $thousands = intdiv($number, 1000);
            $result .= ($thousands === 1 ? 'MIL' : $this->integerToWords($thousands).' MIL').' ';
            $number %= 1000;
        }

        if ($number >= 100) {
            $hundred = intdiv($number, 100);
            $result .= ($number === 100 ? 'CIEN' : $hundreds[$hundred]).' ';
            $number %= 100;
        }

        if ($number > 0) {
            if ($number <= 20) {
                $result .= $units[$number];
            } elseif ($number < 30) {
                $result .= 'VEINTI'.$units[$number - 20];
            } else {
                $ten = intdiv($number, 10);
                $unit = $number % 10;
                $result .= $tens[$ten].($unit > 0 ? ' Y '.$units[$unit] : '');
            }
        }

        return trim($result);
    }
}
