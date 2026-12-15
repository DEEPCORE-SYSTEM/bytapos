<?php

namespace Modules\Facturacion\Http\Controllers;

use App\Models\Business;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Modules\Facturacion\Entities\Comprobante;
use Modules\Facturacion\Services\CdrRecoveryService;
use Modules\Facturacion\Services\CorrelativoService;
use Modules\Facturacion\Services\FacturacionAccess;
use Modules\Facturacion\Services\GreenterService;
use Throwable;

class ComprobanteController extends Controller
{
    public function index()
    {
        $this->authorizeAny([FacturacionAccess::VIEW_ALL, FacturacionAccess::VIEW_OWN]);

        $business_id = session('user.business_id');

        $comprobantes = $this->visibleComprobantes(Comprobante::query(), $business_id)
            ->select('facturacion_comprobantes.*')
            ->addSelect(['latest_document_id' => Comprobante::query()->from('facturacion_comprobantes as newer')
                ->selectRaw('MAX(newer.id)')
                ->whereColumn('newer.business_id', 'facturacion_comprobantes.business_id')
                ->whereColumn('newer.transaction_id', 'facturacion_comprobantes.transaction_id')])
            ->when(request()->integer('comprobante'), fn ($query, $id) => $query->whereKey($id))
            ->with('transaction.contact')
            ->latest()
            ->paginate(25);

        return view('facturacion::comprobantes.index', compact('comprobantes'));
    }

    public function send(Request $request, int $transactionId)
    {
        $this->authorizeAny([FacturacionAccess::RESEND]);
        $request->validate([
            'document_id' => ['sometimes', 'integer', 'min:0'],
            'document_state' => ['nullable', 'string'],
            'tipo_comprobante' => ['nullable', 'in:01,03'],
        ]);
        $explicitType = (string) $request->input('tipo_comprobante');
        if ($explicitType !== '') {
            $this->authorizeAny([FacturacionAccess::EMIT_BY_TYPE[$explicitType]]);
        }

        $business_id = session('user.business_id');

        $transactionQuery = Transaction::where('id', $transactionId)
            ->where('business_id', $business_id)
            ->where('type', 'sell')
            ->where('status', 'final');
        $this->restrictTransactionsToUser($transactionQuery);
        $transaction = $transactionQuery->firstOrFail();

        if ($request->has('document_id')) {
            $current = Comprobante::where('business_id', $business_id)
                ->where('transaction_id', $transactionId)->latest('id')->first();
            if ((int) $current?->id !== $request->integer('document_id')
                || (string) $current?->estado !== (string) $request->input('document_state')) {
                return response()->json(['message' => 'El comprobante cambió. Actualice la lista antes de reintentar.'], 409);
            }
        }

        $business = Business::findOrFail($business_id);
        $settings = ! empty($business->facturacion_settings)
            ? json_decode($business->facturacion_settings, true)
            : [];

        if (empty($settings['ruc']) || empty($settings['certificate_path'])) {
            return response()->json([
                'success' => false,
                'message' => 'Configure primero las credenciales SUNAT en Facturación > Ajustes.',
            ]);
        }

        $certificateDisk = (string) ($settings['certificate_disk'] ?? 'facturacion');
        $certificatePath = (string) ($settings['certificate_disk_path'] ?? '');
        if ($certificatePath === '') {
            $legacyPath = ltrim((string) $settings['certificate_path'], '/');
            $certificatePath = str_starts_with($legacyPath, 'facturacion/')
                ? substr($legacyPath, strlen('facturacion/'))
                : $legacyPath;
        }

        if ($certificateDisk !== 'facturacion'
            || $certificatePath === ''
            || ! Storage::disk('facturacion')->exists($certificatePath)) {
            return response()->json([
                'success' => false,
                'message' => 'Certificado digital privado no encontrado. Vuelva a subirlo en Ajustes.',
            ]);
        }

        $service = new GreenterService($settings, app(CorrelativoService::class));
        $requestedType = $request->input('tipo_comprobante') ?: $transaction->sunat_voucher_type;
        $result = $service->send($transaction, $requestedType);
        $comprobante = $result['comprobante'] ?? null;

        return response()->json([
            'success' => $result['success'],
            'estado' => $result['estado'] ?? 'error',
            'message' => $result['description'] ?? $result['message'] ?? 'Error desconocido',
            'comprobante' => $comprobante === null ? null : [
                'id' => $comprobante->id,
                'nombre' => $comprobante->nombre_comprobante,
                'tipo' => $comprobante->tipo_nombre,
            ],
        ]);
    }

    public function downloadXml(int $id)
    {
        $this->authorizeAny([FacturacionAccess::VIEW_ALL, FacturacionAccess::VIEW_OWN]);
        $this->authorizeAny([FacturacionAccess::DOWNLOAD]);

        $business_id = session('user.business_id');

        $comprobante = $this->visibleComprobantes(Comprobante::query(), $business_id)
            ->where('id', $id)
            ->whereNotNull('xml_path')
            ->firstOrFail();

        return Storage::disk('facturacion')->download(
            $comprobante->xml_path,
            $this->officialFilename($comprobante).'.xml',
            ['Content-Type' => 'application/xml']
        );
    }

    public function downloadCdr(int $id)
    {
        $this->authorizeAny([FacturacionAccess::VIEW_ALL, FacturacionAccess::VIEW_OWN]);
        $this->authorizeAny([FacturacionAccess::DOWNLOAD]);

        $business_id = session('user.business_id');

        $comprobante = $this->visibleComprobantes(Comprobante::query(), $business_id)
            ->where('id', $id)
            ->whereNotNull('cdr_path')
            ->firstOrFail();

        return Storage::disk('facturacion')->download(
            $comprobante->cdr_path,
            'R-'.$this->officialFilename($comprobante).'.zip',
            ['Content-Type' => 'application/zip']
        );
    }

    public function publicDownload(string $token, string $type)
    {
        abort_unless(request()->hasValidSignature(), 403);
        abort_unless(in_array($type, ['xml', 'cdr'], true), 404);

        $transaction = Transaction::where('invoice_token', $token)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->firstOrFail();
        $pathColumn = $type === 'xml' ? 'xml_path' : 'cdr_path';
        $comprobante = Comprobante::where('business_id', $transaction->business_id)
            ->where('transaction_id', $transaction->id)
            ->whereIn('estado', ['aceptado', 'aceptado_observado'])
            ->whereNotNull($pathColumn)
            ->latest('id')
            ->firstOrFail();
        $path = $comprobante->{$pathColumn};
        abort_unless(Storage::disk('facturacion')->exists($path), 404);

        $isXml = $type === 'xml';

        return Storage::disk('facturacion')->download(
            $path,
            ($isXml ? '' : 'R-').$this->officialFilename($comprobante).($isXml ? '.xml' : '.zip'),
            [
                'Content-Type' => $isXml ? 'application/xml' : 'application/zip',
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function recoverCdr(int $id)
    {
        $this->authorizeAny([FacturacionAccess::RECOVER_CDR]);

        $businessId = (int) session('user.business_id');
        $comprobante = $this->visibleComprobantes(Comprobante::query(), $businessId)
            ->with('business')
            ->where('id', $id)
            ->where('estado', 'envio_incierto')
            ->firstOrFail();

        if ($comprobante->tipo_doc !== '01') {
            return response()->json([
                'success' => false,
                'message' => 'SUNAT solo permite recuperar por este servicio el CDR de Facturas y notas vinculadas a Factura.',
            ], 422);
        }

        $settings = json_decode((string) $comprobante->business->facturacion_settings, true) ?: [];
        if (($settings['ambiente'] ?? 'beta') !== 'produccion') {
            return response()->json([
                'success' => false,
                'message' => 'La recuperación de CDR está disponible únicamente en el ambiente de producción SUNAT.',
            ], 422);
        }

        $issuerRuc = (string) ($comprobante->emisor_ruc ?: ($settings['ruc'] ?? ''));
        if ($issuerRuc === '' || $issuerRuc !== (string) ($settings['ruc'] ?? '')) {
            return response()->json([
                'success' => false,
                'message' => 'El RUC histórico del comprobante no coincide con el emisor configurado.',
            ], 409);
        }

        try {
            $result = (new CdrRecoveryService($settings))->recoverFactura(
                (string) $comprobante->serie,
                (int) $comprobante->correlativo
            );
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo conectar de forma segura al servicio de recuperación CDR de SUNAT.',
            ], 503);
        }
        if (! $result->isSuccess()) {
            return response()->json([
                'success' => false,
                'message' => (string) ($result->getError()?->getMessage()
                    ?: 'SUNAT no permitió recuperar el CDR. No se retransmitió el XML.'),
                'code' => (string) ($result->getError()?->getCode() ?? ''),
            ], 503);
        }

        $cdr = $result->getCdrResponse();
        $cdrZip = $result->getCdrZip();
        $rawCode = trim((string) $cdr?->getCode());
        if ($cdr === null || ! is_string($cdrZip) || $cdrZip === ''
            || $rawCode === '' || ! ctype_digit($rawCode)) {
            return response()->json([
                'success' => false,
                'message' => 'SUNAT respondió sin un CDR válido. El comprobante permanece como envío incierto.',
            ], 503);
        }

        $code = (int) $rawCode;
        $cdrReference = trim((string) $cdr->getId());
        $validReferences = [
            $this->officialFilename($comprobante),
            $comprobante->serie.'-'.$comprobante->correlativo,
        ];
        $normalizedReference = str_starts_with($cdrReference, 'R-')
            ? substr($cdrReference, 2)
            : $cdrReference;
        if ($normalizedReference === '' || ! in_array($normalizedReference, $validReferences, true)) {
            return response()->json([
                'success' => false,
                'message' => 'El CDR recuperado no corresponde al comprobante solicitado.',
            ], 409);
        }

        $accepted = $code === 0 || $code >= 4000;
        $state = $accepted ? ($code === 0 ? 'aceptado' : 'aceptado_observado') : 'rechazado';
        $documentName = $this->officialFilename($comprobante);
        $cdrPath = 'cdr/'.$businessId.'/R-'.$documentName.'.zip';
        Storage::disk('facturacion')->put($cdrPath, $cdrZip, ['visibility' => 'private']);
        $notes = $cdr->getNotes();
        $now = now();

        $updated = Comprobante::query()
            ->whereKey($comprobante->id)
            ->where('estado', 'envio_incierto')
            ->update([
                'estado' => $state,
                'emisor_ruc' => $issuerRuc,
                'document_name' => $documentName,
                'cdr_id' => $cdr->getId(),
                'cdr_path' => $cdrPath,
                'sunat_code' => $rawCode,
                'sunat_description' => (string) $cdr->getDescription(),
                'sunat_notes' => json_encode(is_array($notes) ? $notes : []),
                'enviado_at' => $now,
                'accepted_at' => $accepted ? $now : null,
                'processing_token' => null,
                'processing_started_at' => null,
                'updated_at' => $now,
            ]);

        if ($updated !== 1) {
            return response()->json([
                'success' => false,
                'message' => 'El estado cambió mientras se recuperaba el CDR. Actualice la lista.',
            ], 409);
        }

        return response()->json([
            'success' => $accepted,
            'estado' => $state,
            'message' => (string) $cdr->getDescription(),
        ]);
    }

    private function officialFilename(Comprobante $comprobante): string
    {
        if (trim((string) $comprobante->document_name) !== '') {
            return (string) $comprobante->document_name;
        }

        $ruc = preg_replace('/\D/', '', (string) ($comprobante->business?->facturacion_settings
            ? (json_decode($comprobante->business->facturacion_settings, true)['ruc'] ?? '')
            : ''));

        return trim($ruc.'-'.$comprobante->tipo_doc.'-'.$comprobante->serie.'-'.$comprobante->correlativo, '-');
    }

    private function visibleComprobantes(Builder $query, int $businessId): Builder
    {
        $query->where('business_id', $businessId);
        $user = auth()->user();

        if ($user !== null && ! $user->can('superadmin')) {
            $query->whereHas('transaction', function (Builder $transactionQuery): void {
                $this->restrictTransactionsToUser($transactionQuery);
            });
        }

        return $query;
    }

    private function restrictTransactionsToUser(Builder $query): void
    {
        $user = auth()->user();
        if ($user === null || $user->can('superadmin')) {
            return;
        }

        $permittedLocations = $user->permitted_locations();
        if ($permittedLocations !== 'all') {
            $query->whereIn('location_id', $permittedLocations);
        }

        if (! FacturacionAccess::can($user, FacturacionAccess::VIEW_ALL)) {
            $query->where('created_by', $user->id);
        }
    }

    private function authorizeAny(array $permissions): void
    {
        if (! FacturacionAccess::canAny(auth()->user(), $permissions)) {
            abort(403, 'No tiene permiso para esta acción de comprobantes electrónicos.');
        }
    }
}
