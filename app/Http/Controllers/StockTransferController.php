<?php

namespace App\Http\Controllers;

use App\Models\BusinessLocation;
use App\Models\PurchaseLine;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionSellLinesPurchaseLines;
use App\Utils\ModuleUtil;
use App\Utils\ProductUtil;
use App\Utils\TransactionUtil;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Log;

class StockTransferController extends Controller
{
    protected $productUtil;

    protected $transactionUtil;

    protected $moduleUtil;

    protected $status_colors;

    public $user;

    public function __construct(ProductUtil $productUtil, TransactionUtil $transactionUtil, ModuleUtil $moduleUtil)
    {
        $this->productUtil = $productUtil;
        $this->transactionUtil = $transactionUtil;
        $this->moduleUtil = $moduleUtil;
        $this->middleware(['auth', 'SetAuthenticatedUser']);
        $this->status_colors = [
            'in_transit' => 'bg-warning text-dark',
            'completed' => 'bg-success text-white',
            'pending' => 'bg-danger text-white',
        ];
    }

    public function index()
    {
        if (! $this->user->can('purchase.view') && ! $this->user->can('purchase.create')) {
            abort(403, 'Unauthorized action.');
        }

        $statuses = $this->stockTransferStatuses();

        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');
            $edit_days = request()->session()->get('business.transaction_edit_days');

            $stock_transfers = Transaction::join(
                'business_locations AS l1',
                'transactions.location_id',
                '=',
                'l1.id'
            )
                ->join('transactions as t2', 't2.transfer_parent_id', '=', 'transactions.id')
                ->join(
                    'business_locations AS l2',
                    't2.location_id',
                    '=',
                    'l2.id'
                )
                ->where('transactions.business_id', $business_id)
                ->where('transactions.type', 'sell_transfer')
                ->select(
                    'transactions.id',
                    'transactions.transaction_date',
                    'transactions.ref_no',
                    'l1.name as location_from',
                    'l2.name as location_to',
                    'transactions.final_total',
                    'transactions.shipping_charges',
                    'transactions.additional_notes',
                    'transactions.id as DT_RowId',
                    'transactions.status'
                );

            return Datatables::of($stock_transfers)
                ->addColumn('action', function ($row) use ($edit_days) {
                    $html = '<div class="d-flex flex-wrap gap-1">';
                    if ($this->user->can('purchase.view')) {
                        $html .= '<button type="button" title="'.__('stock_adjustment.view_details').'" class="btn btn-outline-primary btn-sm btn-modal" data-container=".view_modal" data-href="'.action('StockTransferController@show', [$row->id]).'"><i class="fa fa-eye" aria-hidden="true"></i> '.__('messages.view').'</button>';
                        $html .= '<a href="#" class="print-invoice btn btn-outline-info btn-sm" data-href="'.action('StockTransferController@printInvoice', [$row->id]).'"><i class="fa fa-print" aria-hidden="true"></i> '.__('messages.print').'</a>';
                    }

                    $date = Carbon::parse($row->transaction_date)
                        ->addDays($edit_days);
                    $today = today();

                    if ($date->gte($today) && $this->user->can('purchase.delete')) {
                        $html .= '<button type="button" data-href="'.action('StockTransferController@destroy', [$row->id]).'" class="btn btn-outline-danger btn-sm delete_stock_transfer"><i class="fa fa-trash" aria-hidden="true"></i> '.__('messages.delete').'</button>';
                    }

                    if ($row->status != 'final' && $this->user->can('purchase.update')) {
                        $html .= '<a href="'.action('StockTransferController@edit', [$row->id]).'" class="btn btn-outline-primary btn-sm"><i class="fa fa-edit" aria-hidden="true"></i> '.__('messages.edit').'</a>';
                    }

                    return $html === '<div class="d-flex flex-wrap gap-1">'
                        ? '—'
                        : $html.'</div>';
                })
                ->editColumn(
                    'final_total',
                    '<span class="display_currency" data-currency_symbol="true">{{$final_total}}</span>'
                )
                ->editColumn(
                    'shipping_charges',
                    '<span class="display_currency" data-currency_symbol="true">{{$shipping_charges}}</span>'
                )
                ->editColumn('status', function ($row) use ($statuses) {
                    $row->status = $row->status == 'final' ? 'completed' : $row->status;
                    $status = $statuses[$row->status];
                    $status_color = ! empty($this->status_colors[$row->status]) ? $this->status_colors[$row->status] : 'bg-body-secondary';
                    $can_update = $this->user->can('purchase.update');
                    $status = $row->status != 'completed' && $can_update
                        ? '<a href="#" class="stock_transfer_status" data-status="'.$row->status.'" data-href="'.action('StockTransferController@updateStatus', [$row->id]).'"><span class="badge '.$status_color.'">'.$statuses[$row->status].'</span></a>'
                        : '<span class="badge '.$status_color.'">'.$statuses[$row->status].'</span>';

                    return $status;
                })
                ->editColumn('transaction_date', '{{@format_datetime($transaction_date)}}')
                // Las fechas se guardan al minuto: con dos transferencias en el
                // mismo minuto el orden quedaba al azar. Desempatar por id.
                ->orderColumn('transaction_date', 'transactions.transaction_date $1, transactions.id $1')
                ->rawColumns(['final_total', 'action', 'shipping_charges', 'status'])
                ->setRowAttr([
                    'data-href' => function ($row) {
                        return action('StockTransferController@show', [$row->id]);
                    }])
                ->make(true);
        }

        return view('stock_transfer.index')->with(compact('statuses'));
    }

    public function create()
    {
        if (! $this->user->can('purchase.create')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        if (! $this->moduleUtil->isSubscribed($business_id)) {
            return $this->moduleUtil->expiredResponse(action('StockTransferController@index'));
        }

        $business_locations = BusinessLocation::forDropdown($business_id);

        $statuses = $this->stockTransferStatuses();

        return view('stock_transfer.create')
            ->with(compact('business_locations', 'statuses'));
    }

    private function stockTransferStatuses()
    {
        return [
            'pending' => __('lang_v1.pending'),
            'in_transit' => __('lang_v1.in_transit'),
            'completed' => __('restaurant.completed'),
        ];
    }

    public function store(Request $request)
    {
        if (! $this->user->can('purchase.create')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'location_id' => ['required'],
            'transfer_location_id' => ['required', 'different:location_id'],
            'transaction_date' => ['required'],
            'status' => ['required', 'in:pending,in_transit,completed'],
            'products' => ['required', 'array', 'min:1'],
        ]);

        try {
            $business_id = $request->session()->get('user.business_id');

            if (! $this->moduleUtil->isSubscribed($business_id)) {
                return $this->moduleUtil->expiredResponse(action('StockTransferController@index'));
            }

            DB::beginTransaction();

            $input_data = $request->only(['location_id', 'ref_no', 'transaction_date', 'additional_notes', 'shipping_charges', 'final_total']);
            BusinessLocation::where('business_id', $business_id)->findOrFail($input_data['location_id']);
            BusinessLocation::where('business_id', $business_id)->findOrFail($request->input('transfer_location_id'));
            $status = $request->input('status');
            $user_id = $request->session()->get('user.id');

            $input_data['final_total'] = $this->productUtil->num_uf($input_data['final_total']);
            $input_data['total_before_tax'] = $input_data['final_total'];

            $input_data['type'] = 'sell_transfer';
            $input_data['business_id'] = $business_id;
            $input_data['created_by'] = $user_id;
            $input_data['transaction_date'] = $this->productUtil->uf_date($input_data['transaction_date'], true);
            $input_data['shipping_charges'] = $this->productUtil->num_uf($input_data['shipping_charges']);
            $input_data['payment_status'] = 'paid';
            $input_data['status'] = $status == 'completed' ? 'final' : $status;

            $ref_count = $this->productUtil->setAndGetReferenceCount('stock_transfer');
            if (empty($input_data['ref_no'])) {
                $input_data['ref_no'] = $this->productUtil->generateReferenceNumber('stock_transfer', $ref_count);
            }

            $products = $request->input('products');
            $sell_lines = [];
            $purchase_lines = [];
            $stock_enabled = [];

            if (! empty($products)) {
                foreach ($products as $product) {
                    $db_product = Product::where('business_id', $business_id)
                        ->whereKey($product['product_id'])
                        ->whereHas('variations', fn ($query) => $query->whereKey($product['variation_id']))
                        ->firstOrFail();
                    $stock_enabled[$db_product->id] = (bool) $db_product->enable_stock;
                    $sell_line_arr = [
                        'product_id' => $product['product_id'],
                        'variation_id' => $product['variation_id'],
                        'quantity' => $this->productUtil->num_uf($product['quantity']),
                        'item_tax' => 0,
                        'tax_id' => null];

                    $purchase_line_arr = $sell_line_arr;
                    $sell_line_arr['unit_price'] = $this->productUtil->num_uf($product['unit_price']);
                    $sell_line_arr['unit_price_inc_tax'] = $sell_line_arr['unit_price'];

                    $purchase_line_arr['purchase_price'] = $sell_line_arr['unit_price'];
                    $purchase_line_arr['purchase_price_inc_tax'] = $sell_line_arr['unit_price'];

                    if (! empty($product['lot_no_line_id'])) {
                        $sell_line_arr['lot_no_line_id'] = $product['lot_no_line_id'];

                        $lot_details = PurchaseLine::where('product_id', $product['product_id'])
                            ->where('variation_id', $product['variation_id'])
                            ->whereHas('transaction', fn ($query) => $query->where('business_id', $business_id))
                            ->findOrFail($product['lot_no_line_id']);
                        $purchase_line_arr['lot_number'] = $lot_details->lot_number;
                        $purchase_line_arr['mfg_date'] = $lot_details->mfg_date;
                        $purchase_line_arr['exp_date'] = $lot_details->exp_date;
                    }

                    $sell_lines[] = $sell_line_arr;
                    $purchase_lines[] = $purchase_line_arr;
                }
            }

            $sell_transfer = Transaction::create($input_data);

            $input_data['type'] = 'purchase_transfer';
            $input_data['location_id'] = $request->input('transfer_location_id');
            $input_data['transfer_parent_id'] = $sell_transfer->id;
            $input_data['status'] = $status == 'completed' ? 'received' : $status;

            $purchase_transfer = Transaction::create($input_data);

            if (! empty($sell_lines)) {
                $this->transactionUtil->createOrUpdateSellLines($sell_transfer, $sell_lines, $input_data['location_id']);
            }

            if (! empty($purchase_lines)) {
                $purchase_transfer->purchase_lines()->createMany($purchase_lines);
            }

            if ($status == 'completed') {
                foreach ($products as $product) {
                    if (! empty($stock_enabled[$product['product_id']])) {
                        $this->productUtil->decreaseProductQuantity(
                            $product['product_id'],
                            $product['variation_id'],
                            $sell_transfer->location_id,
                            $this->productUtil->num_uf($product['quantity'])
                        );

                        $this->productUtil->updateProductQuantity(
                            $purchase_transfer->location_id,
                            $product['product_id'],
                            $product['variation_id'],
                            $product['quantity']
                        );
                    }
                }

                $this->productUtil->adjustStockOverSelling($purchase_transfer);

                $business = ['id' => $business_id,
                    'accounting_method' => $request->session()->get('business.accounting_method'),
                    'location_id' => $sell_transfer->location_id,
                ];
                $this->transactionUtil->mapPurchaseSell($business, $sell_transfer->sell_lines, 'purchase');
            }

            $this->transactionUtil->activityLog($sell_transfer, 'added');

            $output = ['success' => 1,
                'msg' => __('lang_v1.stock_transfer_added_successfully'),
            ];

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0,
                'msg' => $e->getMessage(),
            ];
        }

        return redirect('stock-transfers')->with('status', $output);
    }

    public function show($id)
    {
        if (! $this->user->can('purchase.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        $sell_transfer = Transaction::where('business_id', $business_id)
            ->where('id', $id)
            ->where('type', 'sell_transfer')
            ->with(
                'contact',
                'sell_lines',
                'sell_lines.product',
                'sell_lines.variations',
                'sell_lines.variations.product_variation',
                'sell_lines.lot_details',
                'location',
                'sell_lines.product.unit'
            )
            ->firstOrFail();

        $purchase_transfer = Transaction::where('business_id', $business_id)
            ->where('transfer_parent_id', $sell_transfer->id)
            ->where('type', 'purchase_transfer')
            ->firstOrFail();

        $location_details = ['sell' => $sell_transfer->location, 'purchase' => $purchase_transfer->location];

        $lot_n_exp_enabled = false;
        if (request()->session()->get('business.enable_lot_number') == 1 || request()->session()->get('business.enable_product_expiry') == 1) {
            $lot_n_exp_enabled = true;
        }

        $statuses = $this->stockTransferStatuses();

        $statuses['final'] = __('restaurant.completed');

        $activities = Activity::forSubject($sell_transfer)
            ->with(['causer', 'subject'])
            ->latest()
            ->get();

        return view('stock_transfer.show')
            ->with(compact('sell_transfer', 'location_details', 'lot_n_exp_enabled', 'statuses', 'activities'));
    }

    public function destroy($id)
    {
        if (! $this->user->can('purchase.delete')) {
            abort(403, 'Unauthorized action.');
        }
        try {
            if (request()->ajax()) {
                $business_id = request()->session()->get('user.business_id');
                $edit_days = request()->session()->get('business.transaction_edit_days');
                $sell_transfer = Transaction::where('id', $id)
                    ->where('business_id', $business_id)
                    ->where('type', 'sell_transfer')
                    ->with(['sell_lines'])
                    ->firstOrFail();

                if (! $this->transactionUtil->canBeEdited($sell_transfer->id, $edit_days)) {
                    return ['success' => 0,
                        'msg' => __('messages.transaction_edit_not_allowed', ['days' => $edit_days])];
                }

                $purchase_transfer = Transaction::where('transfer_parent_id', $sell_transfer->id)
                    ->where('business_id', $business_id)
                    ->where('type', 'purchase_transfer')
                    ->with(['purchase_lines'])
                    ->firstOrFail();

                $purchase_lines = $purchase_transfer->purchase_lines;
                foreach ($purchase_lines as $purchase_line) {
                    if ($purchase_line->quantity_sold > 0) {
                        return ['success' => 0,
                            'msg' => __('lang_v1.stock_transfer_cannot_be_deleted'),
                        ];
                    }
                }

                DB::beginTransaction();
                $sell_lines = $sell_transfer->sell_lines;
                $deleted_sell_purchase_ids = [];
                $products = []; // variation_id as array

                foreach ($sell_lines as $sell_line) {
                    $purchase_sell_line = TransactionSellLinesPurchaseLines::where('sell_line_id', $sell_line->id)->first();

                    if (! empty($purchase_sell_line)) {
                        PurchaseLine::where('id', $purchase_sell_line->purchase_line_id)
                            ->decrement('quantity_sold', $sell_line->quantity);

                        $deleted_sell_purchase_ids[] = $purchase_sell_line->id;

                        if (isset($products[$sell_line->variation_id])) {
                            $products[$sell_line->variation_id]['quantity'] += $sell_line->quantity;
                            $products[$sell_line->variation_id]['product_id'] = $sell_line->product_id;
                        } else {
                            $products[$sell_line->variation_id]['quantity'] = $sell_line->quantity;
                            $products[$sell_line->variation_id]['product_id'] = $sell_line->product_id;
                        }
                    }
                }

                if (! empty($products)) {
                    foreach ($products as $key => $value) {
                        $this->productUtil->decreaseProductQuantity(
                            $products[$key]['product_id'],
                            $key,
                            $purchase_transfer->location_id,
                            $products[$key]['quantity']
                        );

                        $this->productUtil->updateProductQuantity(
                            $sell_transfer->location_id,
                            $products[$key]['product_id'],
                            $key,
                            $products[$key]['quantity']
                        );
                    }
                }

                if (! empty($deleted_sell_purchase_ids)) {
                    TransactionSellLinesPurchaseLines::whereIn('id', $deleted_sell_purchase_ids)
                        ->delete();
                }

                $sell_transfer->delete();
                $purchase_transfer->delete();

                $output = ['success' => 1,
                    'msg' => __('lang_v1.stock_transfer_delete_success'),
                ];
                DB::commit();
            }
        } catch (\Exception $e) {
            DB::rollBack();
            Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }

    public function printInvoice($id)
    {
        try {
            $business_id = request()->session()->get('user.business_id');

            $sell_transfer = Transaction::where('business_id', $business_id)
                ->where('id', $id)
                ->where('type', 'sell_transfer')
                ->with(
                    'contact',
                    'sell_lines',
                    'sell_lines.product',
                    'sell_lines.variations',
                    'sell_lines.variations.product_variation',
                    'sell_lines.lot_details',
                    'location',
                    'sell_lines.product.unit'
                )
                ->firstOrFail();

            $purchase_transfer = Transaction::where('business_id', $business_id)
                ->where('transfer_parent_id', $sell_transfer->id)
                ->where('type', 'purchase_transfer')
                ->firstOrFail();

            $location_details = ['sell' => $sell_transfer->location, 'purchase' => $purchase_transfer->location];

            $lot_n_exp_enabled = false;
            if (request()->session()->get('business.enable_lot_number') == 1 || request()->session()->get('business.enable_product_expiry') == 1) {
                $lot_n_exp_enabled = true;
            }

            $output = ['success' => 1, 'receipt' => [], 'print_title' => $sell_transfer->ref_no];
            $output['receipt']['html_content'] = view('stock_transfer.print', compact('sell_transfer', 'location_details', 'lot_n_exp_enabled'))->render();
        } catch (\Exception $e) {
            Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }

    public function edit($id)
    {
        if (! $this->user->can('purchase.update')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        $business_locations = BusinessLocation::forDropdown($business_id);

        $statuses = $this->stockTransferStatuses();

        $sell_transfer = Transaction::where('business_id', $business_id)
            ->where('type', 'sell_transfer')
            ->where('status', '!=', 'final')
            ->with(['sell_lines'])
            ->findOrFail($id);

        $purchase_transfer = Transaction::where('business_id',
            $business_id)
            ->where('transfer_parent_id', $id)
            ->where('status', '!=', 'received')
            ->where('type', 'purchase_transfer')
            ->firstOrFail();

        $products = [];
        foreach ($sell_transfer->sell_lines as $sell_line) {
            $product = $this->productUtil->getDetailsFromVariation($sell_line->variation_id, $business_id, $sell_transfer->location_id);
            $product->formatted_qty_available = $this->productUtil->num_f($product->qty_available);
            $product->quantity_ordered = $sell_line->quantity;
            $product->transaction_sell_lines_id = $sell_line->id;
            $product->lot_no_line_id = $sell_line->lot_no_line_id;

            $lot_numbers = [];
            if (request()->session()->get('business.enable_lot_number') == 1 || request()->session()->get('business.enable_product_expiry') == 1) {
                $lot_number_obj = $this->transactionUtil->getLotNumbersFromVariation($sell_line->variation_id, $business_id, $sell_transfer->location_id, true);
                foreach ($lot_number_obj as $lot_number) {
                    $lot_number->qty_formated = $this->productUtil->num_f($lot_number->qty_available);
                    $lot_numbers[] = $lot_number;
                }
            }
            $product->lot_numbers = $lot_numbers;

            $products[] = $product;
        }

        return view('stock_transfer.edit')
            ->with(compact('sell_transfer', 'purchase_transfer', 'business_locations', 'statuses', 'products'));
    }

    public function update(Request $request, $id)
    {
        if (! $this->user->can('purchase.update')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'transaction_date' => ['required'],
            'status' => ['required', 'in:pending,in_transit,completed'],
            'products' => ['required', 'array', 'min:1'],
        ]);

        try {
            $business_id = $request->session()->get('user.business_id');

            if (! $this->moduleUtil->isSubscribed($business_id)) {
                return $this->moduleUtil->expiredResponse(action('StockTransferController@index'));
            }

            $status = $request->input('status');

            DB::beginTransaction();

            [$sell_transfer, $purchase_transfer] = $this->lockTransferPair($business_id, $id);
            $purchase_transfer->load(['purchase_lines']);

            // Una transferencia completada no se puede volver a editar: hacerlo
            // movería el stock otra vez (la pantalla de edición ya la oculta,
            // pero la petición directa no estaba protegida).
            if ($this->isTransferCompleted($sell_transfer, $purchase_transfer)) {
                DB::rollBack();

                return redirect('stock-transfers')->with('status', [
                    'success' => 0,
                    'msg' => __('lang_v1.stock_transfer_already_completed'),
                ]);
            }

            $sell_transfer_before = $sell_transfer->replicate();

            $input_data = $request->only(['transaction_date', 'additional_notes', 'shipping_charges', 'final_total']);
            $status = $request->input('status');

            $input_data['final_total'] = $this->productUtil->num_uf($input_data['final_total']);
            $input_data['total_before_tax'] = $input_data['final_total'];

            $input_data['transaction_date'] = $this->productUtil->uf_date($input_data['transaction_date'], true);
            $input_data['shipping_charges'] = $this->productUtil->num_uf($input_data['shipping_charges']);
            $input_data['status'] = $status == 'completed' ? 'final' : $status;

            $products = $request->input('products');
            $sell_lines = [];
            $purchase_lines = [];
            $stock_enabled = [];
            $edited_purchase_lines = [];
            if (! empty($products)) {
                foreach ($products as $product) {
                    $db_product = Product::where('business_id', $business_id)
                        ->whereKey($product['product_id'])
                        ->whereHas('variations', fn ($query) => $query->whereKey($product['variation_id']))
                        ->firstOrFail();
                    $stock_enabled[$db_product->id] = (bool) $db_product->enable_stock;
                    $sell_line_arr = [
                        'product_id' => $product['product_id'],
                        'variation_id' => $product['variation_id'],
                        'quantity' => $this->productUtil->num_uf($product['quantity']),
                        'item_tax' => 0,
                        'tax_id' => null];

                    $purchase_line_arr = $sell_line_arr;
                    $sell_line_arr['unit_price'] = $this->productUtil->num_uf($product['unit_price']);
                    $sell_line_arr['unit_price_inc_tax'] = $sell_line_arr['unit_price'];

                    $purchase_line_arr['purchase_price'] = $sell_line_arr['unit_price'];
                    $purchase_line_arr['purchase_price_inc_tax'] = $sell_line_arr['unit_price'];
                    if (isset($product['transaction_sell_lines_id'])) {
                        $sell_line_arr['transaction_sell_lines_id'] = $product['transaction_sell_lines_id'];
                    }

                    if (! empty($product['lot_no_line_id'])) {
                        $sell_line_arr['lot_no_line_id'] = $product['lot_no_line_id'];

                        $lot_details = PurchaseLine::where('product_id', $product['product_id'])
                            ->where('variation_id', $product['variation_id'])
                            ->whereHas('transaction', fn ($query) => $query->where('business_id', $business_id))
                            ->findOrFail($product['lot_no_line_id']);
                        $purchase_line_arr['lot_number'] = $lot_details->lot_number;
                        $purchase_line_arr['mfg_date'] = $lot_details->mfg_date;
                        $purchase_line_arr['exp_date'] = $lot_details->exp_date;
                    }

                    $sell_lines[] = $sell_line_arr;

                    $purchase_line = [];
                    foreach ($purchase_transfer->purchase_lines as $pl) {
                        if ($pl->variation_id == $purchase_line_arr['variation_id']) {
                            $pl->update($purchase_line_arr);
                            $edited_purchase_lines[] = $pl->id;
                            $purchase_line = $pl;
                            break;
                        }
                    }
                    if (empty($purchase_line)) {
                        $purchase_line = new PurchaseLine($purchase_line_arr);
                    }

                    $purchase_lines[] = $purchase_line;
                }
            }

            $sell_transfer->update($input_data);
            $sell_transfer->save();

            $input_data['status'] = $status == 'completed' ? 'received' : $status;

            $purchase_transfer->update($input_data);
            $purchase_transfer->save();

            if (! empty($sell_lines)) {
                $this->transactionUtil->createOrUpdateSellLines($sell_transfer, $sell_lines, $sell_transfer->location_id, false, 'draft');
            }

            if (! empty($purchase_lines)) {
                if (! empty($edited_purchase_lines)) {
                    PurchaseLine::where('transaction_id', $purchase_transfer->id)
                        ->whereNotIn('id', $edited_purchase_lines)
                        ->delete();
                }
                $purchase_transfer->purchase_lines()->saveMany($purchase_lines);
            }

            if ($status == 'completed') {
                foreach ($products as $product) {
                    if (! empty($stock_enabled[$product['product_id']])) {
                        $this->productUtil->decreaseProductQuantity(
                            $product['product_id'],
                            $product['variation_id'],
                            $sell_transfer->location_id,
                            $this->productUtil->num_uf($product['quantity'])
                        );

                        $this->productUtil->updateProductQuantity(
                            $purchase_transfer->location_id,
                            $product['product_id'],
                            $product['variation_id'],
                            $product['quantity']
                        );
                    }
                }

                $this->productUtil->adjustStockOverSelling($purchase_transfer);

                $business = ['id' => $business_id,
                    'accounting_method' => $request->session()->get('business.accounting_method'),
                    'location_id' => $sell_transfer->location_id,
                ];
                $this->transactionUtil->mapPurchaseSell($business, $sell_transfer->sell_lines, 'purchase');
            }

            $this->transactionUtil->activityLog($sell_transfer, 'edited', $sell_transfer_before);

            $output = ['success' => 1,
                'msg' => __('lang_v1.updated_succesfully'),
            ];

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0,
                'msg' => $e->getMessage(),
            ];
        }

        return redirect('stock-transfers')->with('status', $output);
    }

    public function updateStatus(Request $request, $id)
    {
        if (! $this->user->can('purchase.update')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'status' => ['required', 'in:pending,in_transit,completed'],
        ]);

        try {
            $business_id = request()->session()->get('user.business_id');
            $status = $request->input('status');

            DB::beginTransaction();

            // Bloqueo de ambas transacciones (siempre en el mismo orden: origen y
            // luego destino) para que dos recepciones simultáneas no muevan el
            // stock dos veces.
            [$sell_transfer, $purchase_transfer] = $this->lockTransferPair($business_id, $id);
            $sell_transfer->load(['sell_lines', 'sell_lines.product']);
            $purchase_transfer->load(['purchase_lines']);

            $guard = $this->guardCompletedTransfer($sell_transfer, $purchase_transfer, $status);
            if ($guard !== null) {
                DB::rollBack();

                return $guard;
            }

            if ($status == 'completed') {

                foreach ($sell_transfer->sell_lines as $sell_line) {
                    if ($sell_line->product->enable_stock) {
                        $this->productUtil->decreaseProductQuantity(
                            $sell_line->product_id,
                            $sell_line->variation_id,
                            $sell_transfer->location_id,
                            $sell_line->quantity
                        );

                        $this->productUtil->updateProductQuantity(
                            $purchase_transfer->location_id,
                            $sell_line->product_id,
                            $sell_line->variation_id,
                            $sell_line->quantity,
                            0,
                            null,
                            false
                        );
                    }
                }

                $this->productUtil->adjustStockOverSelling($purchase_transfer);

                $business = ['id' => $business_id,
                    'accounting_method' => $request->session()->get('business.accounting_method'),
                    'location_id' => $sell_transfer->location_id,
                ];
                $this->transactionUtil->mapPurchaseSell($business, $sell_transfer->sell_lines, 'purchase');
            }
            $purchase_transfer->status = $status == 'completed' ? 'received' : $status;
            $purchase_transfer->save();
            $sell_transfer->status = $status == 'completed' ? 'final' : $status;
            $sell_transfer->save();

            DB::commit();

            $output = ['success' => 1,
                'msg' => __('lang_v1.updated_succesfully'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0,
                'msg' => 'File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage(),
            ];
        }

        return $output;
    }

    /**
     * Carga y bloquea (SELECT ... FOR UPDATE) el par origen/destino de una
     * transferencia dentro de la transacción SQL en curso.
     */
    private function lockTransferPair($business_id, $id): array
    {
        $sell_transfer = Transaction::where('business_id', $business_id)
            ->where('type', 'sell_transfer')
            ->lockForUpdate()
            ->findOrFail($id);

        $purchase_transfer = Transaction::where('business_id', $business_id)
            ->where('transfer_parent_id', $sell_transfer->id)
            ->where('type', 'purchase_transfer')
            ->lockForUpdate()
            ->firstOrFail();

        return [$sell_transfer, $purchase_transfer];
    }

    /**
     * Completada = origen 'final' o destino 'received'. Si solo uno de los dos
     * lo está, el par es incoherente: se trata como completado para no volver a
     * mover inventario y se registra para revisión manual.
     */
    private function isTransferCompleted(Transaction $sell_transfer, Transaction $purchase_transfer): bool
    {
        $sell_done = $sell_transfer->status === 'final';
        $purchase_done = $purchase_transfer->status === 'received';

        if ($sell_done !== $purchase_done) {
            Log::warning('Transferencia con estados incoherentes', [
                'sell_transfer_id' => $sell_transfer->id,
                'sell_status' => $sell_transfer->status,
                'purchase_transfer_id' => $purchase_transfer->id,
                'purchase_status' => $purchase_transfer->status,
            ]);
        }

        return $sell_done || $purchase_done;
    }

    /**
     * Devuelve la respuesta a enviar si la transferencia ya está completada, o
     * null si se puede continuar con el cambio de estado.
     */
    private function guardCompletedTransfer(Transaction $sell_transfer, Transaction $purchase_transfer, string $status): ?array
    {
        if (! $this->isTransferCompleted($sell_transfer, $purchase_transfer)) {
            return null;
        }

        if ($status === 'completed') {
            // Recepción repetida (doble clic, reintento): no se toca nada.
            return ['success' => 1, 'msg' => __('lang_v1.stock_transfer_already_completed')];
        }

        // Retroceder una completada dejaría el stock movido sin revertir.
        return ['success' => 0, 'msg' => __('lang_v1.stock_transfer_completed_cannot_change')];
    }
}
