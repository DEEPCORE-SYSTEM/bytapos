<?php

namespace Modules\Ecommerce\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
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
        $this->authorizeAccess(['ecommerce.manage_store']);

        return redirect()->route('ai.index');
    }

    public function update(Request $request)
    {
        $this->authorizeAccess(['ecommerce.manage_store']);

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
