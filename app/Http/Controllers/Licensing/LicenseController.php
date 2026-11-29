<?php

namespace App\Http\Controllers\Licensing;

use App\Models\Business;
use App\Http\Controllers\Controller;
use App\Services\Licensing\LicenseActivationException;
use App\Services\Licensing\LicenseManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Pantalla de licencia: estado, activación, renovación y liberación.
 * Solo superadministradores o el administrador del negocio.
 */
class LicenseController extends Controller
{
    public function __construct(private readonly LicenseManager $licenses) {}

    public function show(Request $request): View
    {
        $this->authorizeAdmin($request);

        return view('licensing.show', ['info' => $this->licenses->diagnostics()]);
    }

    public function activate(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $data = $request->validate(['license_key' => ['required', 'string', 'max:64']]);

        try {
            $this->licenses->activate($data['license_key']);
        } catch (LicenseActivationException $e) {
            Log::warning('Activación de licencia rechazada', ['reason' => $e->reason, 'user_id' => $request->user()->id]);

            return back()->withErrors(['license_key' => $e->getMessage()]);
        }

        Log::info('Licencia activada desde el panel', ['user_id' => $request->user()->id]);

        return redirect()->route('license.show')->with('license_ok', __('Licencia activada correctamente.'));
    }

    public function refresh(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $error = $this->licenses->refresh();

        return $error === null
            ? redirect()->route('license.show')->with('license_ok', __('Licencia renovada.'))
            : redirect()->route('license.show')->withErrors(['refresh' => (new LicenseActivationException($error))->getMessage()]);
    }

    public function deactivate(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $request->validate(['confirm' => ['accepted']]);

        try {
            $error = $this->licenses->deactivate();
        } catch (LicenseActivationException $e) {
            return back()->withErrors(['deactivate' => $e->getMessage()]);
        }

        Log::warning('Licencia liberada desde el panel', ['user_id' => $request->user()->id, 'error' => $error]);

        return $error === null
            ? redirect()->route('license.show')->with('license_ok', __('Instalación liberada. Ya puede activarla en otro servidor o dominio.'))
            : redirect()->route('license.show')->withErrors(['deactivate' => (new LicenseActivationException($error))->getMessage()]);
    }

    /**
     * La licencia es de toda la instalación: la gestionan los superadministradores
     * (ADMINISTRATOR_USERNAMES). Solo si no hay ninguno configurado y existe un
     * único negocio, puede hacerlo el administrador de ese negocio.
     */
    private function authorizeAdmin(Request $request): void
    {
        $user = $request->user();
        $superadmins = array_values(array_filter(array_map('trim', explode(',', (string) config('constants.administrator_usernames')))));

        $allowed = false;
        if ($user !== null) {
            if ($superadmins !== []) {
                $allowed = in_array($user->username, $superadmins, true);
            } else {
                $allowed = ! empty($user->business_id)
                    && Business::count() === 1
                    && $user->hasRole('Admin#'.$user->business_id);
            }
        }

        abort_unless($allowed, 403, __('Solo el administrador de la instalación puede gestionar la licencia.'));
    }
}
