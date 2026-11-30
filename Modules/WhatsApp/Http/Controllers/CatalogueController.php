<?php

namespace Modules\WhatsApp\Http\Controllers;

use App\Models\Product;
use App\Utils\ModuleUtil;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\WhatsApp\Entities\WhatsAppConnection;
use Modules\WhatsApp\Services\MessageInterpreter;
use Modules\WhatsApp\Services\PriceQuoteService;
use Modules\WhatsApp\Services\WhatsAppAccess;

/**
 * Panel interno para el vendedor: busca productos de la sucursal de la
 * conexión y muestra foto, descripción y los mismos precios públicos que
 * cotiza el bot. No envía nada al cliente. Si ProductCatalogue está
 * disponible, enlaza a su ficha.
 */
class CatalogueController extends Controller
{
    public function index(Request $request, WhatsAppAccess $access, PriceQuoteService $quotes, MessageInterpreter $interpreter, ModuleUtil $moduleUtil)
    {
        $businessId = (int) session('user.business_id');
        abort_unless($access->canAttend(auth()->user(), $businessId), 403);
        $connection = WhatsAppConnection::forBusiness($businessId)->first();
        abort_unless($connection !== null, 404, __('whatsapp::lang.not_configured'));
        abort_unless($access->canAttendConnection(auth()->user(), $connection), 403);

        $q = mb_substr(trim((string) $request->query('q', '')), 0, 120);
        $result = ['status' => 'none', 'options' => []];
        $products = collect();

        if ($q !== '') {
            $terms = array_values(array_filter(explode(' ', $interpreter->normalize($q))));
            $result = $quotes->search($connection, $terms, 40);
            $productIds = collect($result['options'])->pluck('product_id')->unique()->all();
            $products = Product::where('business_id', $businessId)->whereIn('id', $productIds)
                ->get(['id', 'name', 'image', 'product_description'])->keyBy('id');
        }

        $catalogueAvailable = $moduleUtil->isModuleInstalled('ProductCatalogue')
            && $moduleUtil->hasThePermissionInSubscription($businessId, 'productcatalogue_module')
            && app(\App\Services\Licensing\LicenseManager::class)->hasModule('productcatalogue');
        $currency = $quotes->currency($businessId);

        return view('whatsapp::catalogue.index', compact('connection', 'q', 'result', 'products', 'catalogueAvailable', 'currency'));
    }
}
