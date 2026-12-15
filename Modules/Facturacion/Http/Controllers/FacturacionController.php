<?php

namespace Modules\Facturacion\Http\Controllers;

use App\Models\Business;
use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Modules\Facturacion\Services\CertificateService;
use Modules\Facturacion\Services\FacturacionAccess;
use Modules\Facturacion\Services\GreenterService;

class FacturacionController extends Controller
{
    public function __construct(private readonly CertificateService $certificates) {}

    public function settings()
    {
        $this->authorizeSettings();

        $business_id = session('user.business_id');

        $business = Business::findOrFail($business_id);
        $settings = ! empty($business->facturacion_settings)
            ? json_decode($business->facturacion_settings, true)
            : [];

        $unidadesSunat = [
            'ZZ' => 'Unidad de servicio',
            'NIU' => 'Unidad (bien)',
            'HUR' => 'Hora',
            'DAY' => 'Día',
            'MON' => 'Mes',
            'LTR' => 'Litro',
            'KGM' => 'Kilogramo',
            'MTR' => 'Metro',
            'MTK' => 'Metro cuadrado',
            'MTQ' => 'Metro cúbico',
            'C62' => 'Pieza',
            'BX' => 'Caja',
            'PK' => 'Paquete',
        ];

        $user = auth()->user();
        $canEmisor = FacturacionAccess::can($user, FacturacionAccess::SETTINGS_EMISOR);
        $canSeries = FacturacionAccess::can($user, FacturacionAccess::SETTINGS_SERIES);
        $canCredentials = FacturacionAccess::can($user, FacturacionAccess::SETTINGS_CREDENTIALS);
        $canViewComprobantes = FacturacionAccess::canViewComprobantes($user);

        return view('facturacion::settings.index', compact(
            'settings', 'unidadesSunat',
            'canEmisor', 'canSeries', 'canCredentials', 'canViewComprobantes'
        ));
    }

    public function saveSettings(Request $request)
    {
        $this->authorizeSettings();

        $business_id = session('user.business_id');
        $existing = Business::findOrFail($business_id);
        $existingSettings = ! empty($existing->facturacion_settings)
            ? json_decode($existing->facturacion_settings, true)
            : [];

        // Las secciones que el rol no puede editar conservan su valor guardado:
        // se ignora lo que llegue del formulario para esos campos.
        $user = auth()->user();
        $canCredentials = FacturacionAccess::can($user, FacturacionAccess::SETTINGS_CREDENTIALS);
        foreach (FacturacionAccess::SETTINGS_FIELDS as $permission => $sectionFields) {
            if (FacturacionAccess::can($user, $permission)) {
                continue;
            }
            foreach ($sectionFields as $field) {
                $request->merge([$field => $existingSettings[$field] ?? null]);
            }
        }
        if (! $canCredentials) {
            $request->request->remove('clave_sol');
            $request->request->remove('certificate_password');
            $request->files->remove('certificate');
        }

        $claveRule = (! $canCredentials || ! empty($existingSettings['clave_sol']))
            ? 'nullable|string|max:20'
            : 'required|string|max:20';

        $request->validate([
            'ruc' => [
                'required',
                'digits:11',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! Contact::isValidRuc((string) $value)) {
                        $fail('El RUC del emisor no tiene un dígito verificador válido.');
                    }
                },
            ],
            'razon_social' => 'required|string|max:255',
            'nombre_comercial' => 'nullable|string|max:255',
            'usuario_sol' => 'required|string|max:20',
            'clave_sol' => $claveRule,
            'serie_factura' => 'required|regex:/^F[A-Za-z0-9]{3}$/',
            'serie_boleta' => 'required|regex:/^B[A-Za-z0-9]{3}$/',
            'ambiente' => 'required|in:beta,produccion',
            'ubigeo' => 'required|digits:6',
            'departamento' => 'required|string|max:100',
            'provincia' => 'required|string|max:100',
            'distrito' => 'required|string|max:100',
            'direccion' => 'required|string|max:255',
            'afectacion_igv_default' => 'required|in:10,20,30',
            'unidad_sunat_default' => ['required', Rule::in(GreenterService::SUPPORTED_UNITS)],
            'campo_placa' => 'nullable|in:repair_serial_no,custom_field_1,custom_field_2,custom_field_3,custom_field_4',
            // The certificate service validates the actual X.509/PKCS#12
            // contents. Here we only constrain the client extension and size;
            // MIME sniffing is inconsistent for PEM/PFX across web servers.
            'certificate' => 'nullable|file|extensions:pem,pfx,p12|max:512',
            'certificate_password' => 'nullable|string|max:255',
        ]);

        $environment = (string) $request->input('ambiente');
        $issuerRuc = (string) $request->input('ruc');
        if ($environment === 'beta' && $issuerRuc !== '20000000001') {
            throw ValidationException::withMessages([
                'ruc' => 'El ambiente beta de SUNAT usa exclusivamente el RUC de pruebas 20000000001.',
            ]);
        }
        if ($environment === 'produccion' && $issuerRuc === '20000000001') {
            throw ValidationException::withMessages([
                'ruc' => 'El RUC de pruebas 20000000001 no puede utilizarse en producción.',
            ]);
        }
        $previousRuc = (string) ($existingSettings['ruc'] ?? '');
        if ($previousRuc !== '' && $previousRuc !== $issuerRuc
            && Schema::hasTable('facturacion_comprobantes')
            && DB::table('facturacion_comprobantes')->where('business_id', $business_id)->exists()) {
            throw ValidationException::withMessages([
                'ruc' => 'No puede cambiar el RUC porque la empresa ya tiene numeración SUNAT reservada. Configure otro negocio/emisor.',
            ]);
        }

        $business = $existing;
        $settings = ! empty($business->facturacion_settings)
            ? json_decode($business->facturacion_settings, true)
            : [];

        $fields = $request->only([
            'ruc', 'razon_social', 'nombre_comercial', 'usuario_sol',
            'serie_factura', 'serie_boleta', 'ambiente',
            'ubigeo', 'departamento', 'provincia', 'distrito', 'direccion',
            'afectacion_igv_default',
            'unidad_sunat_default', 'campo_placa',
        ]);
        $fields['serie_factura'] = strtoupper((string) $fields['serie_factura']);
        $fields['serie_boleta'] = strtoupper((string) $fields['serie_boleta']);
        $fields['unidad_sunat_default'] = strtoupper((string) $fields['unidad_sunat_default']);

        // Solo actualizar clave_sol si el usuario escribió una nueva.
        // Se guarda cifrada; nunca en texto plano en la base de datos.
        if ($request->filled('clave_sol')) {
            $fields['clave_sol'] = Crypt::encryptString($request->input('clave_sol'));
        } elseif (! empty($existingSettings['clave_sol'])) {
            // Cifra credenciales heredadas que el módulo antiguo guardaba en
            // texto plano, incluso cuando el usuario no cambia la contraseña.
            try {
                Crypt::decryptString((string) $existingSettings['clave_sol']);
            } catch (\Throwable) {
                $fields['clave_sol'] = Crypt::encryptString((string) $existingSettings['clave_sol']);
            }
        }

        $settings = array_merge($settings, $fields);

        $legacyPublicCertificate = null;
        $previousPrivateCertificate = null;

        // El certificado se normaliza y se guarda únicamente en el disco
        // privado. `certificate_path` conserva el prefijo `facturacion/` para
        // que el lector basado en storage_path siga resolviendo la ruta física.
        if ($request->hasFile('certificate')) {
            $file = $request->file('certificate');
            $ext = strtolower($file->getClientOriginalExtension());
            $contents = file_get_contents($file->getRealPath());

            try {
                $pem = $this->certificates->normalize(
                    is_string($contents) ? $contents : '',
                    $ext,
                    (string) $request->input('certificate_password', ''),
                    $issuerRuc
                );
            } catch (InvalidArgumentException $e) {
                throw ValidationException::withMessages([
                    'certificate' => $e->getMessage(),
                ]);
            }

            $fingerprint = $this->certificates->fingerprint($pem);
            $diskPath = 'certs/'.$business_id.'/'.$fingerprint.'.pem';
            Storage::disk('facturacion')->put($diskPath, $pem, ['visibility' => 'private']);

            $oldPath = (string) ($existingSettings['certificate_path'] ?? '');
            $oldDisk = (string) ($existingSettings['certificate_disk'] ?? 'local');
            if ($oldDisk !== 'facturacion' && $this->isLegacyPublicCertificate($oldPath, $business_id)) {
                $legacyPublicCertificate = $oldPath;
            }
            $oldPrivatePath = (string) ($existingSettings['certificate_disk_path'] ?? '');
            if ($oldDisk === 'facturacion'
                && $oldPrivatePath !== $diskPath
                && $this->isManagedPrivateCertificate($oldPrivatePath, $business_id)) {
                $previousPrivateCertificate = $oldPrivatePath;
            }

            $settings['certificate_disk'] = 'facturacion';
            $settings['certificate_disk_path'] = $diskPath;
            $settings['certificate_path'] = 'facturacion/'.$diskPath;
            $settings['certificate_fingerprint_sha256'] = $fingerprint;
            $settings['certificate_uploaded_at'] = now()->toIso8601String();
        }

        $business->facturacion_settings = json_encode($settings);
        $business->save();

        // Remove only the exact path generated by the legacy implementation.
        // Never delete an arbitrary path read from JSON settings.
        if ($legacyPublicCertificate !== null) {
            Storage::disk('local')->delete($legacyPublicCertificate);
        }
        if ($previousPrivateCertificate !== null) {
            Storage::disk('facturacion')->delete($previousPrivateCertificate);
        }

        return redirect()->route('facturacion.settings')
            ->with('status', ['success' => 1, 'msg' => 'Configuración guardada correctamente.']);
    }

    private function isLegacyPublicCertificate(string $path, int $businessId): bool
    {
        return $path === 'facturacion/certs/'.$businessId.'/certificate.pem';
    }

    private function isManagedPrivateCertificate(string $path, int $businessId): bool
    {
        return preg_match(
            '#^certs/'.preg_quote((string) $businessId, '#').'/[a-f0-9]{64}\.pem$#',
            $path
        ) === 1;
    }

    private function authorizeSettings(): void
    {
        if (! FacturacionAccess::canAccessSettings(auth()->user())) {
            abort(403, 'No tiene permiso para ver los ajustes SUNAT.');
        }
    }
}
