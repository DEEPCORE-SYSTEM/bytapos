<?php

namespace App\Http\Controllers;

use App\Models\InvoiceLayout;
use App\Utils\Util;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceLayoutController extends Controller
{
    protected $commonUtil;

    public $user;

    public function __construct(Util $commonUtil)
    {
        $this->commonUtil = $commonUtil;
        $this->middleware(['auth', 'SetAuthenticatedUser']);
    }

    public function index() {}

    public function create()
    {
        if (! $this->user->can('invoice_settings.access')) {
            abort(403, 'Unauthorized action.');
        }

        $designs = $this->getDesigns();
        $common_settings = session()->get('business.common_settings');
        $is_warranty_enabled = ! empty($common_settings['enable_product_warranty']) ? true : false;

        return view('invoice_layout.create')->with(compact('designs', 'is_warranty_enabled'));
    }

    public function store(Request $request)
    {
        if (! $this->user->can('invoice_settings.access')) {
            abort(403, 'Unauthorized action.');
        }

        Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'design' => 'required|in:'.implode(',', array_keys($this->getDesigns())),
            'logo' => 'nullable|image|mimes:jpeg,jpg,gif,png|max:1000',
        ])->validate();

        try {
            DB::beginTransaction();
            $input = $request->only(['name', 'header_text',
                'invoice_no_prefix', 'invoice_heading', 'sub_total_label', 'discount_label', 'tax_label', 'total_label', 'highlight_color', 'footer_text', 'invoice_heading_not_paid', 'invoice_heading_paid', 'total_due_label', 'customer_label', 'paid_label', 'sub_heading_line1', 'sub_heading_line2',
                'sub_heading_line3', 'sub_heading_line4', 'sub_heading_line5',
                'table_product_label', 'table_qty_label', 'table_unit_price_label',
                'table_subtotal_label', 'client_id_label', 'date_label', 'quotation_heading', 'quotation_no_prefix', 'design', 'client_tax_label', 'cat_code_label', 'cn_heading', 'cn_no_label', 'cn_amount_label', 'sales_person_label', 'prev_bal_label', 'date_time_format', 'common_settings', 'change_return_label', 'round_off_label', 'qr_code_fields', 'commission_agent_label']);

            $business_id = $request->session()->get('user.business_id');
            $input['business_id'] = $business_id;

            $checkboxes = ['show_business_name', 'show_location_name', 'show_landmark', 'show_city', 'show_state', 'show_country', 'show_zip_code', 'show_mobile_number', 'show_alternate_number', 'show_email', 'show_tax_1', 'show_tax_2', 'show_logo', 'show_barcode', 'show_payments', 'show_customer', 'show_client_id',
                'show_brand', 'show_sku', 'show_cat_code', 'show_sale_description', 'show_sales_person', 'show_expiry', 'show_lot', 'show_previous_bal', 'show_image', 'show_reward_point', 'show_qr_code', 'show_commission_agent'];
            foreach ($checkboxes as $name) {
                $input[$name] = ! empty($request->input($name)) ? 1 : 0;
            }

            $logo_name = $this->commonUtil->uploadFile($request, 'logo', 'invoice_logos', 'image');
            if (! empty($logo_name)) {
                $input['logo'] = $logo_name;
            }

            if (! empty($request->input('is_default'))) {
                $default = InvoiceLayout::where('business_id', $business_id)
                    ->where('is_default', 1)
                    ->update(['is_default' => 0]);
                $input['is_default'] = 1;
            }

            if ($request->has('module_info')) {
                $input['module_info'] = json_encode($request->input('module_info'));
            }

            if (! empty($request->input('table_tax_headings'))) {
                $input['table_tax_headings'] = json_encode($request->input('table_tax_headings'));
            }
            $input['product_custom_fields'] = ! empty($request->input('product_custom_fields')) ? $request->input('product_custom_fields') : null;
            $input['contact_custom_fields'] = ! empty($request->input('contact_custom_fields')) ? $request->input('contact_custom_fields') : null;
            $input['location_custom_fields'] = ! empty($request->input('location_custom_fields')) ? $request->input('location_custom_fields') : null;

            InvoiceLayout::create($input);
            DB::commit();
            $output = ['success' => 1,
                'msg' => __('invoice.layout_added_success'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return redirect('invoice-schemes')->with('status', $output);
    }

    public function show(InvoiceLayout $invoiceLayout) {}

    public function edit($id)
    {
        if (! $this->user->can('invoice_settings.access')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $invoice_layout = InvoiceLayout::where('business_id', $business_id)->findOrFail($id);

        $invoice_layout->module_info = json_decode($invoice_layout->module_info, true);
        $invoice_layout->table_tax_headings = ! empty($invoice_layout->table_tax_headings) ? json_decode($invoice_layout->table_tax_headings) : ['', '', '', ''];

        $designs = $this->getDesigns();

        return view('invoice_layout.edit')
            ->with(compact('invoice_layout', 'designs'));
    }

    public function update(Request $request, $id)
    {
        if (! $this->user->can('invoice_settings.access')) {
            abort(403, 'Unauthorized action.');
        }

        Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'design' => 'required|in:'.implode(',', array_keys($this->getDesigns())),
            'logo' => 'nullable|image|mimes:jpeg,jpg,gif,png|max:1000',
        ])->validate();

        try {
            DB::beginTransaction();
            $isSunatLayout = $request->boolean('sunat_simplified_layout');
            if ($isSunatLayout) {
                Validator::make($request->all(), [
                    'name' => 'required|string|max:255',
                    'design' => 'required|in:'.implode(',', array_keys($this->getDesigns())),
                    'footer_text' => 'nullable|string|max:1000',
                    'thermal_width' => 'nullable|in:58,80',
                ])->validate();
                $input = $this->officialSunatLayoutInput($request);
            } else {
                $input = $request->only(['name', 'header_text',
                    'invoice_no_prefix', 'invoice_heading', 'sub_total_label', 'discount_label', 'tax_label', 'total_label', 'highlight_color', 'footer_text', 'invoice_heading_not_paid', 'invoice_heading_paid', 'total_due_label', 'customer_label', 'paid_label', 'sub_heading_line1', 'sub_heading_line2',
                    'sub_heading_line3', 'sub_heading_line4', 'sub_heading_line5',
                    'table_product_label', 'table_qty_label', 'table_unit_price_label',
                    'table_subtotal_label', 'client_id_label', 'date_label', 'quotation_heading', 'quotation_no_prefix', 'design',
                    'client_tax_label', 'cat_code_label', 'cn_heading', 'cn_no_label', 'cn_amount_label',
                    'sales_person_label', 'prev_bal_label', 'date_time_format', 'change_return_label', 'round_off_label', 'commission_agent_label']);
            }
            $business_id = $request->session()->get('user.business_id');

            if (! $isSunatLayout) {
                $checkboxes = ['show_business_name', 'show_location_name', 'show_landmark', 'show_city', 'show_state', 'show_country', 'show_zip_code', 'show_mobile_number', 'show_alternate_number', 'show_email', 'show_tax_1', 'show_tax_2', 'show_logo', 'show_barcode', 'show_payments', 'show_customer', 'show_client_id',
                    'show_brand', 'show_sku', 'show_cat_code', 'show_sale_description', 'show_sales_person', 'show_expiry', 'show_lot', 'show_previous_bal', 'show_image', 'show_reward_point', 'show_qr_code', 'show_commission_agent'];
                foreach ($checkboxes as $name) {
                    $input[$name] = ! empty($request->input($name)) ? 1 : 0;
                }
            }

            $logo_name = $this->commonUtil->uploadFile($request, 'logo', 'invoice_logos', 'image');
            if (! empty($logo_name)) {
                $input['logo'] = $logo_name;
            }

            if (! empty($request->input('is_default'))) {
                $default = InvoiceLayout::where('business_id', $business_id)
                    ->where('is_default', 1)
                    ->update(['is_default' => 0]);
                $input['is_default'] = 1;
            }

            if ($request->has('module_info')) {
                $input['module_info'] = json_encode($request->input('module_info'));
            }

            if (! empty($request->input('table_tax_headings'))) {
                $input['table_tax_headings'] = json_encode($request->input('table_tax_headings'));
            }

            if (! $isSunatLayout) {
                $input['product_custom_fields'] = ! empty($request->input('product_custom_fields')) ? json_encode($request->input('product_custom_fields')) : null;
                $input['contact_custom_fields'] = ! empty($request->input('contact_custom_fields')) ? json_encode($request->input('contact_custom_fields')) : null;
                $input['location_custom_fields'] = ! empty($request->input('location_custom_fields')) ? json_encode($request->input('location_custom_fields')) : null;
                $input['common_settings'] = ! empty($request->input('common_settings')) ? json_encode($request->input('common_settings')) : null;
                $input['qr_code_fields'] = ! empty($request->input('qr_code_fields')) ? json_encode($request->input('qr_code_fields')) : null;
            }

            InvoiceLayout::where('id', $id)
                ->where('business_id', $business_id)
                ->update($input);
            DB::commit();
            $output = ['success' => 1,
                'msg' => __('invoice.layout_updated_success'),
            ];
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return redirect('invoice-schemes')->with('status', $output);
    }

    private function getDesigns()
    {
        return ['classic' => __('lang_v1.classic').' ('.__('lang_v1.for_normal_printer').')',
            'elegant' => __('lang_v1.elegant').' ('.__('lang_v1.for_normal_printer').')',
            'detailed' => __('lang_v1.detailed').' ('.__('lang_v1.for_normal_printer').')',
            'columnize-taxes' => __('lang_v1.columnize_taxes').' ('.__('lang_v1.for_normal_printer').')',
            'slim' => __('lang_v1.slim').' ('.__('lang_v1.recomended_for_80mm').')',
            'slim2' => __('lang_v1.slim').' 2 ('.__('lang_v1.recomended_for_58mm').')',
        ];
    }

    private function officialSunatLayoutInput(Request $request): array
    {
        return [
            'name' => trim((string) $request->input('name')),
            'design' => (string) $request->input('design'),
            'footer_text' => $request->input('footer_text'),
            'show_logo' => $request->boolean('show_logo') ? 1 : 0,
            'header_text' => null,
            'sub_heading_line1' => null,
            'sub_heading_line2' => null,
            'sub_heading_line3' => null,
            'sub_heading_line4' => null,
            'sub_heading_line5' => null,
            'invoice_heading' => 'TICKET INTERNO',
            'invoice_heading_not_paid' => null,
            'invoice_heading_paid' => null,
            'invoice_no_prefix' => 'N.º',
            'date_label' => 'Fecha:',
            'customer_label' => 'Cliente:',
            'client_id_label' => null,
            'client_tax_label' => 'Documento:',
            'table_product_label' => 'Descripción',
            'table_qty_label' => 'Cant.',
            'table_unit_price_label' => 'Precio unit.',
            'table_subtotal_label' => 'Importe',
            'sub_total_label' => 'Subtotal:',
            'discount_label' => 'Descuento:',
            'tax_label' => 'IGV:',
            'total_label' => 'Total:',
            'paid_label' => 'Pagado:',
            'total_due_label' => 'Saldo:',
            'show_business_name' => $request->boolean('show_business_name') ? 1 : 0,
            'show_location_name' => 0,
            'show_landmark' => 1,
            'show_city' => 1,
            'show_state' => 1,
            'show_country' => 1,
            'show_zip_code' => 1,
            'show_mobile_number' => 0,
            'show_alternate_number' => 0,
            'show_email' => 0,
            'show_tax_1' => 1,
            'show_tax_2' => 0,
            'show_payments' => 1,
            'show_customer' => 1,
            'show_client_id' => 0,
            'show_barcode' => 0,
            'show_brand' => 0,
            'show_sku' => 0,
            'show_cat_code' => 0,
            'show_sale_description' => 0,
            'show_sales_person' => 0,
            'show_expiry' => 0,
            'show_lot' => 0,
            'show_previous_bal' => 0,
            'show_image' => 0,
            'show_reward_point' => 0,
            'show_qr_code' => 0,
            'show_commission_agent' => 0,
            'product_custom_fields' => null,
            'contact_custom_fields' => null,
            'location_custom_fields' => null,
            'qr_code_fields' => null,
            'common_settings' => json_encode([
                'thermal_width' => (int) $request->input('thermal_width', 80),
                'show_total_in_words' => 1,
                'num_to_word_format' => 'international',
                'show_due_date' => 1,
                'due_date_label' => 'Vencimiento:',
            ]),
        ];
    }
}
