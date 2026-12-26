<?php

namespace App\Http\Controllers;

use App\Models\BusinessLocation;
use App\Models\CashRegister;
use App\Models\TransactionSellLine;
use App\Utils\CashRegisterUtil;
use App\Utils\ModuleUtil;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CashRegisterController extends Controller
{
    protected $cashRegisterUtil;

    protected $moduleUtil;

    public $user;

    public function __construct(CashRegisterUtil $cashRegisterUtil, ModuleUtil $moduleUtil)
    {
        $this->cashRegisterUtil = $cashRegisterUtil;
        $this->moduleUtil = $moduleUtil;
        $this->middleware(['auth', 'SetAuthenticatedUser']);
    }

    public function index()
    {
        return view('cash_register.index');
    }

    /**
     * Cada usuario accede a sus cajas; las ajenas del mismo negocio solo con el permiso del reporte de cajas.
     */
    private function findRegister($id = null)
    {
        $business_id = request()->session()->get('user.business_id');

        if (empty($id)) {
            $location_id = request()->input('location_id');
            $register = $this->cashRegisterUtil->getCurrentCashRegister($this->user->id, $location_id ?: request()->session()->get('pos_location_id'));
            if (empty($register) && empty($location_id)) {
                $register = $this->cashRegisterUtil->getCurrentCashRegister($this->user->id);
            }
            abort_if(empty($register), 404, 'No tienes una caja abierta en esta sucursal.');

            return $register;
        }

        $register = CashRegister::where('business_id', $business_id)->findOrFail($id);
        if ($register->user_id != $this->user->id) {
            $permitted_locations = $this->user->permitted_locations();
            if (! $this->user->can('register_report.view')
                || ($permitted_locations != 'all' && ! in_array($register->location_id, $permitted_locations))) {
                abort(403, 'Unauthorized action.');
            }
        }

        return $register;
    }

    public function create()
    {
        $sub_type = request()->get('sub_type');

        $location_id = request()->get('location_id');
        $job_sheet_id = request()->get('job_sheet_id');

        if ($this->cashRegisterUtil->countOpenedRegister($location_id) != 0) {
            return redirect()->action('SellPosController@create', compact('sub_type', 'location_id', 'job_sheet_id'));
        }
        $business_id = request()->session()->get('user.business_id');
        $business_locations = BusinessLocation::forDropdown($business_id);

        return view('cash_register.create')->with(compact('business_locations', 'sub_type', 'location_id', 'job_sheet_id'));
    }

    public function store(Request $request)
    {
        $sub_type = request()->get('sub_type');
        $job_sheet_id = $request->input('job_sheet_id');
        $location_id = $request->input('location_id');

        if (! BusinessLocation::forDropdown($request->session()->get('user.business_id'))->has($location_id)) {
            return redirect()->action('CashRegisterController@create', compact('sub_type', 'job_sheet_id'))
                ->with('status', ['success' => 0, 'msg' => 'Elige la sucursal de la caja.']);
        }

        if ($this->cashRegisterUtil->countOpenedRegister($location_id) != 0) {
            return redirect()->action('SellPosController@create', compact('sub_type', 'location_id', 'job_sheet_id'));
        }

        try {
            $initial_amount = 0;
            if (! empty($request->input('amount'))) {
                $initial_amount = $this->cashRegisterUtil->num_uf($request->input('amount'));
            }
            $user_id = $this->user->id;
            $business_id = $request->session()->get('user.business_id');

            $register = CashRegister::create([
                'business_id' => $business_id,
                'user_id' => $user_id,
                'status' => 'open',
                'location_id' => $location_id,
                'created_at' => Carbon::now()->format('Y-m-d H:i:00'),
            ]);
            if (! empty($initial_amount)) {
                $register->cash_register_transactions()->create([
                    'amount' => $initial_amount,
                    'pay_method' => 'cash',
                    'type' => 'credit',
                    'transaction_type' => 'initial',
                ]);
            }

        } catch (\Exception $e) {
            Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());
        }

        return redirect()->action('SellPosController@create', compact('sub_type', 'location_id', 'job_sheet_id'));
    }

    public function show($id)
    {
        if (! $this->user->can('view_cash_register')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        $register_details = $this->cashRegisterUtil->getRegisterDetails($this->findRegister($id)->id);
        $user_id = $register_details->user_id;
        $open_time = $register_details['open_time'];
        $close_time = ! empty($register_details['closed_at']) ? $register_details['closed_at'] : Carbon::now()->toDateTimeString();
        $details = $this->cashRegisterUtil->getRegisterTransactionDetails($user_id, $open_time, $close_time, false, $register_details->location_id);
        $register_sales = $this->cashRegisterUtil->getRegisterSales($id, $user_id, $open_time, $close_time, $business_id, $register_details->location_id);

        $payment_types = $this->cashRegisterUtil->payment_types(null, false, $business_id);
        $location_payment_types = $this->cashRegisterUtil->payment_types($register_details->location_id, true, $business_id);

        return view('cash_register.register_details')
            ->with(compact('register_details', 'details', 'payment_types', 'location_payment_types', 'close_time', 'register_sales'));
    }

    public function getRegisterDetails()
    {
        if (! $this->user->can('view_cash_register')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        $register_details = $this->cashRegisterUtil->getRegisterDetails($this->findRegister()->id);

        $user_id = $this->user->id;
        $open_time = $register_details['open_time'];
        $close_time = Carbon::now()->toDateTimeString();

        $is_types_of_service_enabled = $this->moduleUtil->isModuleEnabled('types_of_service');

        $details = $this->cashRegisterUtil->getRegisterTransactionDetails($user_id, $open_time, $close_time, $is_types_of_service_enabled, $register_details->location_id);
        $register_sales = $this->cashRegisterUtil->getRegisterSales($register_details->id ?? null, $user_id, $open_time, $close_time, $business_id, $register_details->location_id);

        $payment_types = $this->cashRegisterUtil->payment_types($register_details->location_id, true, $business_id);

        return view('cash_register.register_details')
            ->with(compact('register_details', 'details', 'payment_types', 'close_time', 'register_sales'));
    }

    public function getRegisterProductsDetails($id = null)
    {
        if (! $this->user->can('view_cash_register')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        $id = $this->findRegister($id)->id;
        $register_details = $this->cashRegisterUtil->getRegisterDetails($id);

        $user_id = $register_details->user_id;
        $open_time = $register_details->open_time;
        $close_time = ! empty($register_details->closed_at) ? $register_details->closed_at : Carbon::now()->toDateTimeString();

        $register_sales = $this->cashRegisterUtil->getRegisterSales($id, $user_id, $open_time, $close_time, $business_id, $register_details->location_id);
        $transaction_ids = $register_sales->pluck('id')->filter()->unique()->toArray();

        $products_sold = collect([]);
        if (! empty($transaction_ids)) {
            $products_sold = TransactionSellLine::whereIn('transaction_sell_lines.transaction_id', $transaction_ids)
                ->join('products as p', 'transaction_sell_lines.product_id', '=', 'p.id')
                ->join('variations as v', 'transaction_sell_lines.variation_id', '=', 'v.id')
                ->leftJoin('product_variations as pv', 'v.product_variation_id', '=', 'pv.id')
                ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
                ->leftJoin('brands as b', 'p.brand_id', '=', 'b.id')
                ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
                ->select(
                    'p.name as product_name',
                    'p.type as product_type',
                    'pv.name as product_variation_name',
                    'v.name as variation_name',
                    'v.sub_sku',
                    'c.name as category_name',
                    'b.name as brand_name',
                    'u.short_name as unit_name',
                    DB::raw('SUM(transaction_sell_lines.quantity - transaction_sell_lines.quantity_returned) as total_quantity'),
                    DB::raw('SUM((transaction_sell_lines.quantity - transaction_sell_lines.quantity_returned) * transaction_sell_lines.unit_price_inc_tax) as total_subtotal'),
                    DB::raw('CASE WHEN SUM(transaction_sell_lines.quantity - transaction_sell_lines.quantity_returned) > 0 THEN SUM((transaction_sell_lines.quantity - transaction_sell_lines.quantity_returned) * transaction_sell_lines.unit_price_inc_tax) / SUM(transaction_sell_lines.quantity - transaction_sell_lines.quantity_returned) ELSE AVG(transaction_sell_lines.unit_price_inc_tax) END as avg_unit_price')
                )
                ->groupBy('v.id', 'p.name', 'p.type', 'pv.name', 'v.name', 'v.sub_sku', 'c.name', 'b.name', 'u.short_name')
                ->orderBy('p.name', 'asc')
                ->get();
        }

        if (! empty($transaction_ids)) {
            $services = \App\Models\TransactionServiceLine::whereIn('transaction_id', $transaction_ids)
                ->selectRaw('description, SUM(quantity) as total_quantity, SUM(quantity * unit_price_inc_tax) as total_subtotal, SUM(quantity * unit_price_inc_tax) / NULLIF(SUM(quantity), 0) as avg_unit_price')
                ->groupBy('description')
                ->get();
            foreach ($services as $service) {
                $service->product_name = $service->description;
                $service->product_type = 'service';
                $service->unit_name = '';
                $products_sold->push($service);
            }
        }

        $total_qty = $products_sold->sum('total_quantity');
        $total_amount = $products_sold->sum('total_subtotal');

        if (request()->get('export') == 'csv' || request()->get('export') == 'excel') {
            $filename = 'productos_cierre_caja_' . ($id ?? 'actual') . '_' . date('Ymd_His') . '.csv';
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Pragma' => 'no-cache',
                'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
                'Expires' => '0',
            ];

            $callback = function () use ($products_sold, $register_details, $open_time, $close_time, $total_qty, $total_amount) {
                $output = fopen('php://output', 'w');
                fputs($output, "\xEF\xBB\xBF");

                fputcsv($output, ['REPORTE DE PRODUCTOS VENDIDOS EN TURNO / CIERRE DE CAJA']);
                fputcsv($output, ['Cajero:', $register_details->user_name ?? '']);
                fputcsv($output, ['Sucursal / Caja:', $register_details->location_name ?? '']);
                fputcsv($output, ['Apertura:', $open_time]);
                fputcsv($output, ['Cierre:', $close_time]);
                fputcsv($output, []);

                fputcsv($output, [
                    '#',
                    'Producto',
                    'Variacion',
                    'SKU',
                    'Categoria',
                    'Marca',
                    'Cantidad',
                    'Unidad',
                    'Precio Unit. Promedio',
                    'Subtotal',
                ]);

                $i = 1;
                foreach ($products_sold as $item) {
                    $variation_name = ($item->product_type == 'variable' && $item->variation_name != 'DUMMY') ? $item->variation_name : '-';
                    fputcsv($output, [
                        $i++,
                        $item->product_name,
                        $variation_name,
                        $item->sub_sku ?? '-',
                        $item->category_name ?? '-',
                        $item->brand_name ?? '-',
                        number_format($item->total_quantity, 2, '.', ''),
                        $item->unit_name ?? '',
                        number_format($item->avg_unit_price, 2, '.', ''),
                        number_format($item->total_subtotal, 2, '.', ''),
                    ]);
                }

                fputcsv($output, []);
                fputcsv($output, [
                    'TOTALES',
                    '',
                    '',
                    '',
                    '',
                    '',
                    number_format($total_qty, 2, '.', ''),
                    '',
                    '',
                    number_format($total_amount, 2, '.', ''),
                ]);

                fclose($output);
            };

            return response()->stream($callback, 200, $headers);
        }

        return view('cash_register.register_products_modal')
            ->with(compact('register_details', 'products_sold', 'total_qty', 'total_amount', 'open_time', 'close_time'));
    }

    public function getCloseRegister($id = null)
    {
        if (! $this->user->can('close_cash_register')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $register_details = $this->cashRegisterUtil->getRegisterDetails($this->findRegister($id)->id);

        $user_id = $register_details->user_id;
        $open_time = $register_details['open_time'];
        $close_time = Carbon::now()->toDateTimeString();

        $is_types_of_service_enabled = $this->moduleUtil->isModuleEnabled('types_of_service');

        $details = $this->cashRegisterUtil->getRegisterTransactionDetails($user_id, $open_time, $close_time, $is_types_of_service_enabled, $register_details->location_id);

        $payment_types = $this->cashRegisterUtil->payment_types($register_details->location_id, true, $business_id);

        $pos_settings = ! empty(request()->session()->get('business.pos_settings')) ? json_decode(request()->session()->get('business.pos_settings'), true) : [];

        return view('cash_register.close_register_modal')
            ->with(compact('register_details', 'details', 'payment_types', 'pos_settings'));
    }

    public function postCloseRegister(Request $request)
    {
        if (! $this->user->can('close_cash_register')) {
            abort(403, 'Unauthorized action.');
        }

        abort_if(empty($request->input('register_id')), 404);
        $register = $this->findRegister($request->input('register_id'));

        try {
            if (config('app.env') == 'demo') {
                $output = ['success' => 0,
                    'msg' => 'Feature disabled in demo!!',
                ];

                return redirect()->action('HomeController@index')->with('status', $output);
            }

            $input = $request->only(['closing_amount', 'total_card_slips', 'total_cheques', 'closing_note']);
            $input['closing_amount'] = $this->cashRegisterUtil->num_uf($input['closing_amount']);
            $input['closed_at'] = Carbon::now()->format('Y-m-d H:i:s');
            $input['status'] = 'close';
            $input['denominations'] = ! empty(request()->input('denominations')) ? json_encode(request()->input('denominations')) : null;

            $closed = CashRegister::where('id', $register->id)
                ->where('status', 'open')
                ->update($input);
            $output = ['success' => $closed,
                'msg' => $closed ? __('cash_register.close_success') : 'Esta caja ya estaba cerrada.',
            ];
        } catch (\Exception $e) {
            Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());
            $output = ['success' => 0,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return redirect()->back()->with('status', $output);
    }
}
