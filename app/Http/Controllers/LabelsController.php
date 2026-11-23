<?php

namespace App\Http\Controllers;

use App\Models\Barcode;
use App\Models\Product;
use App\Utils\ProductUtil;
use App\Utils\TransactionUtil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LabelsController extends Controller
{
    protected $transactionUtil;

    protected $productUtil;

    public function __construct(TransactionUtil $transactionUtil, ProductUtil $productUtil)
    {
        $this->transactionUtil = $transactionUtil;
        $this->productUtil = $productUtil;
    }

    public function show(Request $request)
    {
        $business_id = $request->session()->get('user.business_id');
        $purchase_id = $request->get('purchase_id', false);
        $product_id = $request->get('product_id', false);

        $products = [];
        if ($purchase_id) {
            $products = $this->transactionUtil->getPurchaseProducts($business_id, $purchase_id);
        } elseif ($product_id) {
            $products = $this->productUtil->getDetailsFromProduct($business_id, $product_id);
        }

        $barcode_settings = Barcode::where('business_id', $business_id)
            ->orWhereNull('business_id')
            ->select(DB::raw('CONCAT(name, ", ", COALESCE(description, "")) as name, id, is_default'))
            ->get();
        $default = $barcode_settings->where('is_default', 1)->first();
        $barcode_settings = $barcode_settings->pluck('name', 'id');

        return view('labels.show')
            ->with(compact('products', 'barcode_settings', 'default'));
    }

    public function addProductRow(Request $request)
    {
        if ($request->ajax()) {
            $product_id = $request->input('product_id');
            $variation_id = $request->input('variation_id');
            $business_id = $request->session()->get('user.business_id');

            if (! empty($product_id)) {
                $index = $request->input('row_count');
                $products = $this->productUtil->getDetailsFromProduct($business_id, $product_id, $variation_id);

                return view('labels.partials.show_table_rows')
                    ->with(compact('products', 'index'));
            }
        }
    }

    public function preview(Request $request)
    {
        try {
            $products = $request->get('products');
            $print = $request->get('print');
            $barcode_setting = $request->get('barcode_setting');
            $business_id = $request->session()->get('user.business_id');

            $barcode_details = Barcode::where(function ($query) use ($business_id) {
                $query->whereNull('business_id')->orWhere('business_id', $business_id);
            })->findOrFail($barcode_setting);
            $barcode_details->stickers_in_one_sheet = $barcode_details->is_continuous ? $barcode_details->stickers_in_one_row : $barcode_details->stickers_in_one_sheet;
            $barcode_details->paper_height = $barcode_details->is_continuous ? $barcode_details->height : $barcode_details->paper_height;
            if ($barcode_details->stickers_in_one_row == 1) {
                $barcode_details->col_distance = 0;
                $barcode_details->row_distance = 0;
            }
            $labelWidth = (float) $barcode_details->width;
            $labelHeight = (float) $barcode_details->height;
            $paperWidth = (float) $barcode_details->paper_width;
            $paperHeight = (float) $barcode_details->paper_height;
            $sideMargin = $barcode_details->is_continuous ? 0.0 : (float) $barcode_details->left_margin;
            $topMargin = $barcode_details->is_continuous ? 0.0 : (float) $barcode_details->top_margin;
            $columnGap = (float) $barcode_details->col_distance;
            $rowGap = (float) $barcode_details->row_distance;
            if ($labelWidth <= 0 || $labelHeight <= 0 || $paperWidth <= 0 || $paperHeight <= 0) {
                throw new \InvalidArgumentException('Dimensiones de etiqueta inválidas.');
            }
            // Stored label presets round inches to three decimals (e.g. 0.188).
            $fittingColumns = (int) floor(($paperWidth - 2 * $sideMargin + $columnGap + 0.005) / ($labelWidth + $columnGap));
            $fittingRows = (int) floor(($paperHeight - 2 * $topMargin + $rowGap + 0.005) / ($labelHeight + $rowGap));
            if ($fittingColumns < 1 || $fittingRows < 1) {
                throw new \InvalidArgumentException('Las etiquetas no caben en el papel seleccionado.');
            }
            $barcode_details->stickers_in_one_row = min((int) $barcode_details->stickers_in_one_row, $fittingColumns);
            $barcode_details->stickers_in_one_sheet = min((int) $barcode_details->stickers_in_one_sheet, $barcode_details->stickers_in_one_row * $fittingRows);

            $business_name = $request->session()->get('business.name');

            $product_details_page_wise = [];
            $total_qty = 0;
            foreach ($products as $value) {
                $details = $this->productUtil->getDetailsFromVariation($value['variation_id'], $business_id, null, false);

                if (! empty($value['exp_date'])) {
                    $details->exp_date = $value['exp_date'];
                }
                if (! empty($value['packing_date'])) {
                    $details->packing_date = $value['packing_date'];
                }
                if (! empty($value['lot_number'])) {
                    $details->lot_number = $value['lot_number'];
                }

                for ($i = 0; $i < $value['quantity']; $i++) {

                    $page = intdiv($total_qty, $barcode_details->stickers_in_one_sheet);

                    if ($total_qty % $barcode_details->stickers_in_one_sheet == 0) {
                        $product_details_page_wise[$page] = [];
                    }

                    $product_details_page_wise[$page][] = $details;
                    $total_qty++;
                }
            }

            $margin_top = $barcode_details->is_continuous ? 0 : $barcode_details->top_margin * 1;
            $margin_left = $barcode_details->is_continuous ? 0 : $barcode_details->left_margin * 1;
            $paper_width = $barcode_details->paper_width * 1;
            $paper_height = $barcode_details->paper_height * 1;



            $i = 0;
            $len = count($product_details_page_wise);
            $is_first = false;
            $is_last = false;

            foreach ($product_details_page_wise as $page => $page_products) {

                if ($i == 0) {
                    $is_first = true;
                }

                if ($i == $len - 1) {
                    $is_last = true;
                }

                $output = view('labels.partials.preview_2')
                    ->with(compact('print', 'page_products', 'business_name', 'barcode_details', 'margin_top', 'margin_left', 'paper_width', 'paper_height', 'is_first', 'is_last'))->render();
                print_r($output);


                $i++;
            }

            print_r('<script>window.print()</script>');
            exit;




        } catch (\Exception $e) {
            Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = __('lang_v1.barcode_label_error');
            return response($output, 422);
        }

    }
}
