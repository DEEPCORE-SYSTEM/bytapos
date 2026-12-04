<?php

namespace Modules\Ecommerce\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Ecommerce\Services\EcommerceAccess;
use Modules\Ecommerce\Utils\EcommerceUtil;

class EcommerceAiController extends Controller
{
    protected $ecommerceUtil;

    public function __construct(EcommerceUtil $ecommerceUtil)
    {
        $this->ecommerceUtil = $ecommerceUtil;
    }

    public function index()
    {
        // La IA de la tienda se configura en AI Center, que aplica sus propios permisos.
        abort_unless(EcommerceAccess::canAccessSettings(auth()->user()), 403, 'Unauthorized action.');

        return redirect()->route('ai.index');
    }

    public function update(Request $request)
    {
        // La IA de la tienda se configura en AI Center, que aplica sus propios permisos.
        abort_unless(EcommerceAccess::canAccessSettings(auth()->user()), 403, 'Unauthorized action.');

        return redirect()
            ->route('ai.settings')
            ->with('status', [
                'success' => 1,
                'msg' => __('ai::lang.settings_updated'),
            ]);
    }

    private function authorizeAccess(array $abilities = [])
    {
        abort_unless(
            $this->ecommerceUtil->userCanAccess(auth()->user(), $abilities),
            403,
            'Unauthorized action.'
        );
    }
}
