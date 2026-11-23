<?php

namespace Modules\Facturacion\Services;

use Greenter\XMLSecLibs\Certificate\X509Certificate;
use Greenter\XMLSecLibs\Certificate\X509ContentType;
use InvalidArgumentException;
use Throwable;

class CertificateService
{
    /**
     * Converts a PEM/PFX/P12 bundle to the unencrypted PEM format expected by
     * Greenter and verifies the certificate/private-key pair and validity.
     */
    public function normalize(
        string $contents,
        string $extension,
        string $password = '',
        ?string $expectedRuc = null
    ): string {
        if ($contents === '') {
            throw new InvalidArgumentException('El archivo de certificado está vacío.');
        }

        $extension = strtolower(ltrim(trim($extension), '.'));
        $privateKeyPassword = $password;

        if (in_array($extension, ['pfx', 'p12'], true)) {
            try {
                $bundle = new X509Certificate($contents, $password);
                $contents = (string) $bundle->export(X509ContentType::PEM);
                $privateKeyPassword = '';
            } catch (Throwable) {
                throw new InvalidArgumentException(
                    'No se pudo abrir el certificado PFX/P12. Verifique el archivo y su contraseña.'
                );
            }
        } elseif ($extension !== 'pem') {
            throw new InvalidArgumentException('El certificado debe ser un archivo PEM, PFX o P12.');
        }

        $certificate = @openssl_x509_read($contents);
        if ($certificate === false) {
            throw new InvalidArgumentException('El archivo no contiene un certificado X.509 válido.');
        }

        $privateKey = @openssl_pkey_get_private($contents, $privateKeyPassword);
        if ($privateKey === false) {
            throw new InvalidArgumentException(
                'El certificado no contiene una clave privada válida o la contraseña es incorrecta.'
            );
        }

        if (! openssl_x509_check_private_key($certificate, $privateKey)) {
            throw new InvalidArgumentException(
                'La clave privada no corresponde al certificado digital.'
            );
        }

        $metadata = openssl_x509_parse($certificate);
        $validFrom = (int) ($metadata['validFrom_time_t'] ?? 0);
        $validTo = (int) ($metadata['validTo_time_t'] ?? 0);
        $now = time();

        if ($validFrom <= 0 || $validTo <= 0) {
            throw new InvalidArgumentException('No se pudo verificar la vigencia del certificado digital.');
        }
        if ($validFrom > $now) {
            throw new InvalidArgumentException('El certificado digital todavía no está vigente.');
        }
        if ($validTo < $now) {
            throw new InvalidArgumentException('El certificado digital está vencido.');
        }

        if ($expectedRuc !== null) {
            $this->assertSubjectMatchesRuc($metadata, $expectedRuc);
        }

        $certificatePem = '';
        $privateKeyPem = '';
        if (! openssl_x509_export($certificate, $certificatePem)) {
            throw new InvalidArgumentException('No se pudo normalizar el certificado digital.');
        }
        if (! openssl_pkey_export($privateKey, $privateKeyPem)) {
            throw new InvalidArgumentException('No se pudo normalizar la clave privada.');
        }

        return rtrim($certificatePem).PHP_EOL.rtrim($privateKeyPem).PHP_EOL;
    }

    public function fingerprint(string $pem): string
    {
        $fingerprint = @openssl_x509_fingerprint($pem, 'sha256');
        if ($fingerprint === false) {
            throw new InvalidArgumentException('No se pudo calcular la huella del certificado digital.');
        }

        return strtolower($fingerprint);
    }

    private function assertSubjectMatchesRuc(array $metadata, string $expectedRuc): void
    {
        $expectedRuc = preg_replace('/\D/', '', $expectedRuc) ?? '';
        if (preg_match('/^\d{11}$/', $expectedRuc) !== 1) {
            throw new InvalidArgumentException('El RUC esperado para el certificado no es válido.');
        }

        $subjectText = json_encode([
            'subject' => $metadata['subject'] ?? [],
            'name' => $metadata['name'] ?? '',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        preg_match_all('/(?<!\d)\d{11}(?!\d)/', (string) $subjectText, $matches);
        $subjectRucs = array_values(array_unique($matches[0] ?? []));

        if ($subjectRucs === []) {
            throw new InvalidArgumentException(
                'El certificado no contiene un RUC de titular que pueda verificarse.'
            );
        }
        if (! in_array($expectedRuc, $subjectRucs, true)) {
            throw new InvalidArgumentException(
                'El RUC titular del certificado no coincide con el RUC emisor configurado.'
            );
        }
    }
}
