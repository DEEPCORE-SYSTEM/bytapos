<?php

namespace Modules\Facturacion\Services;

use App\Models\Business;
use App\Models\Contact;
use App\Models\Transaction;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class PosEmissionService
{
    public const VOUCHER_TYPES = ['01', '03'];

    /**
     * @return array{configured: bool, problems: array<int, string>}
     */
    public function configurationStatus(int $businessId): array
    {
        $business = Business::query()->whereKey($businessId)->first();
        $settings = $business === null
            ? []
            : (json_decode((string) $business->facturacion_settings, true) ?: []);
        $problems = [];

        foreach ([
            'ruc', 'razon_social', 'usuario_sol', 'clave_sol', 'serie_factura',
            'serie_boleta', 'ambiente', 'ubigeo', 'departamento', 'provincia',
            'distrito', 'direccion', 'afectacion_igv_default', 'unidad_sunat_default',
        ] as $field) {
            if (trim((string) ($settings[$field] ?? '')) === '') {
                $problems[] = '';
                break;
            }
        }

        $certificatePath = trim((string) ($settings['certificate_disk_path'] ?? ''));
        if (($settings['certificate_disk'] ?? '') !== 'facturacion'
            || $certificatePath === ''
            || ! Storage::disk('facturacion')->exists($certificatePath)) {
            $problems[] = 'Falta cargar el certificado digital privado.';
        } else {
            $certificate = Storage::disk('facturacion')->get($certificatePath);
            $metadata = is_string($certificate) ? @openssl_x509_parse($certificate) : false;
            $validFrom = (int) ($metadata['validFrom_time_t'] ?? 0);
            $validTo = (int) ($metadata['validTo_time_t'] ?? 0);
            if ($validFrom <= 0 || $validTo <= time() || $validFrom > time()) {
                $problems[] = 'El certificado digital no está vigente.';
            }
        }

        return [
            'configured' => $problems === [],
            'problems' => array_values(array_unique($problems)),
        ];
    }

    public function validateSaleChoice(int $businessId, array $input): ?string
    {
        $type = $this->normalizeRequestedType($input['sunat_voucher_type'] ?? null);
        if (($input['status'] ?? null) !== 'final'
            || ! empty($input['is_suspend'])
            || $type === null) {
            return null;
        }

        if (! FacturacionAccess::can(auth()->user(), FacturacionAccess::EMIT_BY_TYPE[$type])) {
            throw ValidationException::withMessages([
                'sunat_voucher_type' => $type === '01'
                    ? 'No tiene permiso para emitir facturas electrónicas.'
                    : 'No tiene permiso para emitir boletas electrónicas.',
            ]);
        }

        $status = $this->configurationStatus($businessId);
        if (! $status['configured']) {
            throw ValidationException::withMessages([
                'sunat_voucher_type' => implode(' ', $status['problems']),
            ]);
        }

        $contact = Contact::query()
            ->where('business_id', $businessId)
            ->find((int) ($input['contact_id'] ?? 0));
        if ($contact === null) {
            throw ValidationException::withMessages([
                'contact_id' => 'Seleccione un cliente válido para emitir el comprobante.',
            ]);
        }
        $settings = $this->settings($businessId);

        try {
            (new GreenterService($settings))->detectTipoDoc(
                $contact->tax_number,
                $contact->sunat_document_type,
                $type
            );
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'sunat_voucher_type' => $exception->getMessage(),
            ]);
        }

        return $type;
    }

    public function persistIntent(Transaction $transaction, array $input): void
    {
        if (! Schema::hasColumn('transactions', 'sunat_voucher_type')) {
            return;
        }

        $type = (($input['status'] ?? null) === 'final' && empty($input['is_suspend']))
            ? $this->normalizeRequestedType($input['sunat_voucher_type'] ?? null)
            : null;

        $transaction->forceFill(['sunat_voucher_type' => $type])->save();
    }

    public function emit(Transaction $transaction): ?array
    {
        $type = $this->normalizeRequestedType($transaction->sunat_voucher_type);
        if ($type === null || $transaction->status !== 'final' || $transaction->is_suspend) {
            return null;
        }

        $settings = $this->settings((int) $transaction->business_id);

        return (new GreenterService($settings, app(CorrelativoService::class)))
            ->send($transaction, $type);
    }

    private function normalizeRequestedType(mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || $value === 'ticket') {
            return null;
        }

        if (! in_array($value, self::VOUCHER_TYPES, true)) {
            throw ValidationException::withMessages([
                'sunat_voucher_type' => 'Seleccione Ticket interno, Boleta electrónica o Factura electrónica.',
            ]);
        }

        return $value;
    }

    private function settings(int $businessId): array
    {
        $business = Business::query()->whereKey($businessId)->firstOrFail();

        return json_decode((string) $business->facturacion_settings, true) ?: [];
    }
}
