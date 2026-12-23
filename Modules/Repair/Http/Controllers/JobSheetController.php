<?php

namespace Modules\Repair\Http\Controllers;

use App\Models\CustomerGroup;
use App\Models\Brands;
use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Media;
use App\Models\Variation;
use App\Utils\CashRegisterUtil;
use App\Utils\ContactUtil;
use App\Utils\ModuleUtil;
use App\Utils\ProductUtil;
use App\Utils\Util;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Modules\Repair\Entities\DeviceModel;
use Modules\Repair\Entities\JobSheet;
use Modules\Repair\Entities\RepairStatus;
use Modules\Repair\Utils\RepairUtil;
use Spatie\Activitylog\Models\Activity;
use Yajra\DataTables\Facades\DataTables;

class JobSheetController extends Controller
{
    /**
     * All Utils instance.
     */
    protected $repairUtil;

    protected $commonUtil;

    protected $cashRegisterUtil;

    protected $moduleUtil;

    protected $contactUtil;

    /**
     * Constructor
     *
     * @return void
     */
    public function __construct(RepairUtil $repairUtil, Util $commonUtil, CashRegisterUtil $cashRegisterUtil, ModuleUtil $moduleUtil,
        ContactUtil $contactUtil, ProductUtil $productUtil)
    {
        $this->repairUtil = $repairUtil;
        $this->commonUtil = $commonUtil;
        $this->cashRegisterUtil = $cashRegisterUtil;
        $this->moduleUtil = $moduleUtil;
        $this->contactUtil = $contactUtil;
        $this->productUtil = $productUtil;
    }

    /**
     * Consulta base de órdenes visibles para el usuario actual:
     * del negocio, en sus sucursales permitidas y, si no es admin ni tiene
     * `job_sheet.view_all`, solo las asignadas a él o creadas por él.
     */
    private function jobSheetQuery($business_id)
    {
        $user = auth()->user();
        $query = JobSheet::where('repair_job_sheets.business_id', $business_id);

        if (! ($user->can('superadmin') || $this->commonUtil->is_admin($user, $business_id) || $user->can('job_sheet.view_all'))) {
            $user_id = $user->id;
            $query->where(function ($q) use ($user_id) {
                $q->where('repair_job_sheets.service_staff', $user_id)
                    ->orWhere('repair_job_sheets.created_by', $user_id);
            });
        }

        $permitted_locations = $user->permitted_locations();
        if ($permitted_locations != 'all') {
            $query->whereIn('repair_job_sheets.location_id', $permitted_locations);
        }

        return $query;
    }

    /**
     * Valida que los IDs enviados pertenezcan al negocio actual.
     */
    private function validateJobSheetRequest(Request $request, $business_id, $is_create)
    {
        $exists = function ($table) use ($business_id) {
            return Rule::exists($table, 'id')->where('business_id', $business_id);
        };

        $rules = [
            'contact_id' => ['required', $exists('contacts')],
            'status_id' => ['required', $exists('repair_statuses')],
            'service_type' => ['required', Rule::in(['carry_in', 'pick_up', 'on_site'])],
            'brand_id' => ['nullable', $exists('brands')],
            'device_id' => ['nullable', $exists('categories')],
            'device_model_id' => ['nullable', $exists('repair_device_models')],
            'service_staff' => ['nullable', $exists('users')],
        ];

        if ($is_create) {
            $rules['location_id'] = ['required', $exists('business_locations')];
        }

        $request->validate($rules);

        if ($is_create) {
            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all' && ! in_array($request->input('location_id'), $permitted_locations)) {
                abort(403, 'Unauthorized action.');
            }
        }
    }

    /**
     * Envía SMS / correo con las plantillas del estado actual de la orden.
     * Se llama después del commit: un fallo de envío no debe deshacer la orden.
     */
    private function sendStatusTemplateNotifications(Request $request, $business_id, $job_sheet)
    {
        $channels = (array) $request->input('send_notification', []);
        if (empty($channels)) {
            return;
        }

        try {
            $status = RepairStatus::where('business_id', $business_id)
                ->find($job_sheet->status_id);

            if (empty($status)) {
                return;
            }

            if (in_array('sms', $channels) && ! empty($status->sms_template)) {
                $this->repairUtil->sendJobSheetUpdateSmsNotification($status->sms_template, $job_sheet);
            }

            if (in_array('email', $channels) && ! empty($status->email_subject) && ! empty($status->email_body)) {
                $this->repairUtil->sendJobSheetUpdateEmailNotification([
                    'subject' => $status->email_subject,
                    'body' => $status->email_body,
                ], $job_sheet);
            }
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());
        }
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'repair_module') && (auth()->user()->can('job_sheet.view_assigned') || auth()->user()->can('job_sheet.view_all') || auth()->user()->can('job_sheet.create'))))) {
            abort(403, 'Unauthorized action.');
        }

        $is_user_admin = $this->commonUtil->is_admin(auth()->user(), $business_id);

        if (request()->ajax()) {
            $job_sheets = JobSheet::with('invoices')
                ->leftJoin('contacts', 'repair_job_sheets.contact_id', '=', 'contacts.id')
                ->leftJoin(
                    'repair_statuses AS rs',
                    'repair_job_sheets.status_id',
                    '=',
                    'rs.id'
                )
                ->leftJoin('users as technecian', 'repair_job_sheets.service_staff', '=', 'technecian.id')
                ->leftJoin(
                    'repair_device_models as rdm',
                    'rdm.id',
                    '=',
                    'repair_job_sheets.device_model_id'
                )
                ->leftJoin(
                    'brands AS b',
                    'repair_job_sheets.brand_id',
                    '=',
                    'b.id'
                )
                ->leftJoin(
                    'business_locations AS bl',
                    'repair_job_sheets.location_id',
                    '=',
                    'bl.id'
                )
                ->leftJoin(
                    'categories as device',
                    'device.id',
                    '=',
                    'repair_job_sheets.device_id'
                )
                ->leftJoin('users', 'repair_job_sheets.created_by', '=', 'users.id')
                ->where('repair_job_sheets.business_id', $business_id)
                ->select('delivery_date', 'job_sheet_no', DB::raw("CONCAT(COALESCE(technecian.surname, ''),' ',COALESCE(technecian.first_name, ''),' ',COALESCE(technecian.last_name,'')) as technecian"), DB::raw("CONCAT(COALESCE(users.surname, ''),' ',COALESCE(users.first_name, ''),' ',COALESCE(users.last_name,'')) as added_by"), 'contacts.name as customer', 'b.name as brand', 'rdm.name as device_model', 'serial_no', 'estimated_cost', 'rs.name as status', 'repair_job_sheets.id as id', 'repair_job_sheets.created_at as created_at', 'service_type', 'rs.color as status_color', 'bl.name as location', 'rs.is_completed_status', 'device.name as device');

            // if user is not admin get only assgined/created_by job sheet
            if (! auth()->user()->can('job_sheet.view_all')) {
                if (! $is_user_admin) {
                    $user_id = auth()->user()->id;
                    $job_sheets->where(function ($query) use ($user_id) {
                        $query->where('repair_job_sheets.service_staff', $user_id)
                            ->orWhere('repair_job_sheets.created_by', $user_id);
                    });
                }
            }

            // if location is not all get only assgined location job sheet
            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $job_sheets->whereIn('repair_job_sheets.location_id', $permitted_locations);
            }

            // filter location
            if (! empty(request()->get('location_id'))) {
                $job_sheets->where('repair_job_sheets.location_id', request()->get('location_id'));
            }

            // filter by customer
            if (! empty(request()->contact_id)) {
                $job_sheets->where('repair_job_sheets.contact_id', request()->contact_id);
            }

            // filter by technecian
            if (! empty(request()->technician)) {
                $job_sheets->where('repair_job_sheets.service_staff', request()->technician);
            }

            // filter by status
            if (! empty(request()->status_id)) {
                $job_sheets->where('repair_job_sheets.status_id', request()->status_id);
            }

            // filter out mark as completed status
            if (request()->get('is_completed_status') === '1') {
                $job_sheets->where('rs.is_completed_status', 1);
            } else {
                $job_sheets->where(function ($q) {
                    $q->where('rs.is_completed_status', 0)
                        ->orWhereNull('rs.is_completed_status');
                });
            }

            return DataTables::of($job_sheets)
                ->addColumn('action', function ($row) {
                    $html = '<div class="btn-group">
                                <button class="btn btn-outline-info dropdown-toggle btn-sm" type="button"  data-bs-toggle="dropdown" aria-expanded="false">
                                    '.__('messages.action').'
                                    <span class="caret"></span>
                                    <span class="visually-hidden">
                                    '.__('messages.action').'
                                    </span>
                                </button>';

                    $html .= '<ul class="dropdown-menu dropdown-menu-start" role="menu">';

                    if (auth()->user()->can('job_sheet.view_assigned') || auth()->user()->can('job_sheet.view_all') || auth()->user()->can('job_sheet.create')) {
                        $html .= '<li>
                                <a href="'.action('\Modules\Repair\Http\Controllers\JobSheetController@show', [$row->id]).'" class="cursor-pointer"><i class="fa fa-eye"></i> '.__('messages.view').'
                                </a>
                                </li>';
                    }

                    if (auth()->user()->can('repair.create')) {
                        $html .= '<li>
                                    <a href="'.action('SellPosController@create').'?sub_type=repair&job_sheet_id='.$row->id.'" class="cursor-pointer"><i class="fas fa-plus-circle"></i> '.__('repair::lang.add_invoice').'
                                    </a>
                                </li>';
                    }

                    if (auth()->user()->can('job_sheet.edit')) {
                        $html .= '<li>
                                    <a href="'.action('\Modules\Repair\Http\Controllers\JobSheetController@edit', [$row->id]).'" class="cursor-pointer edit_job_sheet"><i class="fa fa-edit"></i> '.__('messages.edit').'
                                    </a>
                                </li>';

                        $html .= '<li>
                                    <a href="'.action('\Modules\Repair\Http\Controllers\JobSheetController@addParts', [$row->id]).'" class="cursor-pointer">
                                        <i class="fas fa-toolbox"></i>
                                        '.__('repair::lang.add_parts').'
                                    </a>
                                </li>';

                        $html .= '<li>
                                    <a href="'.action('\Modules\Repair\Http\Controllers\JobSheetController@getUploadDocs', [$row->id]).'" class="cursor-pointer">
                                        <i class="fas fa-file-alt"></i>
                                        '.__('repair::lang.upload_docs').'
                                    </a>
                                </li>';
                    }

                    $html .= '<li>
                                    <a href="'.action('\Modules\Repair\Http\Controllers\JobSheetController@print', [$row->id]).'" target="_blank"><i class="fa fa-print"></i> '.__('messages.print').'
                                    </a>
                                </li>';

                    if (auth()->user()->can('job_sheet.create') || auth()->user()->can('job_sheet.edit')) {
                        $html .= '<li>
                                    <a data-href="'.action('\Modules\Repair\Http\Controllers\JobSheetController@editStatus', [$row->id]).'" class="cursor-pointer edit_job_sheet_status">
                                        <i class="fa fa-edit"></i>
                                        '.__('repair::lang.change_status').'
                                    </a>
                                </li>';
                    }

                    if (auth()->user()->can('job_sheet.delete')) {
                        $html .= '<li>
                                    <a data-href="'.action('\Modules\Repair\Http\Controllers\JobSheetController@destroy', [$row->id]).'"  id="delete_job_sheet" class="cursor-pointer">
                                        <i class="fas fa-trash"></i>
                                        '.__('messages.delete').'
                                    </a>
                                </li>';
                    }

                    $html .= '</ul>
                            </div>';

                    return $html;
                })
                ->editColumn('delivery_date',
                    '
                        @if($delivery_date)
                            {{@format_datetime($delivery_date)}}
                        @endif
                    '
                )
                ->editColumn('created_at',
                    '
                    {{@format_datetime($created_at)}}
                    '
                )
                ->editColumn('service_type', function ($row) {
                    return __('repair::lang.'.$row->service_type);
                })
                ->editColumn('estimated_cost', function ($row) {
                    $cost = '<span class="display_currency total-discount" data-currency_symbol="true" data-orig-value="'.$row->estimated_cost.'">'.$row->estimated_cost.'</span>';

                    return $cost;
                })
                ->editColumn('repair_no', function ($row) {
                    $invoice_no = [];
                    if ($row->invoices->count() > 0) {
                        foreach ($row->invoices as $key => $invoice) {
                            $invoice_no[] = $invoice->invoice_no;
                        }
                    }

                    $add_invoice = '';
                    if (auth()->user()->can('repair.create')) {
                        $add_invoice = '<br><a href="'.action('SellPosController@create').'?sub_type=repair&job_sheet_id='.$row->id.'" class="cursor-pointer" data-bs-toggle="tooltip" title="'.__('repair::lang.add_invoice').'">
                                <i class="fas fa-plus-circle"></i>
                            </a>';
                    }

                    return implode(', ', $invoice_no).$add_invoice;
                })
                ->editColumn('status', function ($row) {
                    $html = '<a data-href="'.action("\Modules\Repair\Http\Controllers\JobSheetController@editStatus", [$row->id]).'" class="edit_job_sheet_status cursor-pointer" data-orig-value="'.$row->status.'" data-status-name="'.$row->status.'">
                                <span class="badge " style="background-color:'.$row->status_color.';" >
                                    '.$row->status.'
                                </span>
                            </a>
                        ';

                    return $html;
                })
                ->removeColumn('id')
                ->rawColumns(['action', 'service_type', 'delivery_date', 'repair_no', 'status', 'estimated_cost', 'created_at'])
                ->make(true);
        }

        $business_locations = BusinessLocation::forDropdown($business_id, false);
        $customers = Contact::customersDropdown($business_id, false);
        $status_dropdown = RepairStatus::forDropdown($business_id);
        $service_staffs = $this->commonUtil->serviceStaffDropdown($business_id);

        $user_role_as_service_staff = auth()->user()->roles()
            ->where('is_service_staff', 1)
            ->get()
            ->toArray();
        $is_user_service_staff = false;
        if (! empty($user_role_as_service_staff) && ! $is_user_admin) {
            $is_user_service_staff = true;
        }

        return view('repair::job_sheet.index')
            ->with(compact('business_locations', 'customers', 'status_dropdown', 'service_staffs', 'is_user_service_staff'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'repair_module') && auth()->user()->can('job_sheet.create')))) {
            abort(403, 'Unauthorized action.');
        }

        $repair_statuses = RepairStatus::getRepairSatuses($business_id);
        $device_models = DeviceModel::forDropdown($business_id);
        $brands = Brands::forDropdown($business_id, false, true);
        $devices = Category::forDropdown($business_id, 'device');
        $repair_settings = $this->repairUtil->getRepairSettings($business_id);
        $business_locations = BusinessLocation::forDropdown($business_id);
        $types = Contact::getContactTypes();
        $customer_groups = CustomerGroup::forDropdown($business_id);
        $walk_in_customer = $this->contactUtil->getWalkInCustomer($business_id);
        $default_status = '';
        if (! empty($repair_settings['default_status'])) {
            $default_status = $repair_settings['default_status'];
        }

        // get service staff(technecians)
        $technecians = [];
        if ($this->commonUtil->isModuleEnabled('service_staff')) {
            $technecians = $this->commonUtil->serviceStaffDropdown($business_id);
        }

        return view('repair::job_sheet.create')
            ->with(compact('repair_statuses', 'device_models', 'brands', 'devices', 'default_status', 'technecians', 'business_locations', 'types', 'customer_groups', 'walk_in_customer', 'repair_settings'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Response
     */
    public function store(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'repair_module') && auth()->user()->can('job_sheet.create')))) {
            abort(403, 'Unauthorized action.');
        }

        $this->validateJobSheetRequest($request, $business_id, true);

        try {
            $input = $request->only('contact_id', 'service_type', 'brand_id', 'device_id', 'device_model_id', 'security_pwd', 'security_pattern', 'serial_no', 'status_id', 'delivery_date', 'estimated_cost', 'product_configuration', 'defects', 'product_condition', 'service_staff', 'location_id', 'pick_up_on_site_addr', 'comment_by_ss', 'custom_field_1', 'custom_field_2', 'custom_field_3', 'custom_field_4', 'custom_field_5');

            if (! empty($input['delivery_date'])) {
                $input['delivery_date'] = $this->commonUtil->uf_date($input['delivery_date'], true);
            }

            if (! empty($input['estimated_cost'])) {
                $input['estimated_cost'] = $this->commonUtil->num_uf($input['estimated_cost']);
            }

            if (! empty($request->input('repair_checklist'))) {
                $input['checklist'] = $request->input('repair_checklist');
            }

            DB::beginTransaction();

            // Generate reference number
            $ref_count = $this->commonUtil->setAndGetReferenceCount('job_sheet', $business_id);
            $business = Business::find($business_id);
            $repair_settings = json_decode($business->repair_settings, true);

            $job_sheet_prefix = '';
            if (isset($repair_settings['job_sheet_prefix'])) {
                $job_sheet_prefix = $repair_settings['job_sheet_prefix'];
            }

            $input['job_sheet_no'] = $this->commonUtil->generateReferenceNumber('job_sheet', $ref_count, null, $job_sheet_prefix);

            $input['created_by'] = $request->user()->id;
            $input['business_id'] = $business_id;

            $job_sheet = JobSheet::create($input);

            // upload media
            Media::uploadMedia($business_id, $job_sheet, $request, 'images');

            DB::commit();

            $this->sendStatusTemplateNotifications($request, $business_id, $job_sheet);

            if ($request->expectsJson()) {
                $destination = match ($request->input('submit_type')) {
                    'save_and_add_parts' => 'addParts',
                    'save_and_upload_docs' => 'getUploadDocs',
                    default => 'show',
                };
                return response()->json(['success' => true, 'redirect' => action(
                    '\\Modules\\Repair\\Http\\Controllers\\JobSheetController@'.$destination, [$job_sheet->id]
                )]);
            }


            if (! empty($request->input('submit_type')) && $request->input('submit_type') == 'save_and_add_parts') {
                return redirect()
                    ->action('\Modules\Repair\Http\Controllers\JobSheetController@addParts', [$job_sheet->id])
                    ->with('status', ['success' => true,
                        'msg' => __('lang_v1.success')]);
            } elseif (! empty($request->input('submit_type')) && $request->input('submit_type') == 'save_and_upload_docs') {
                return redirect()
                    ->action('\Modules\Repair\Http\Controllers\JobSheetController@getUploadDocs', [$job_sheet->id])
                    ->with('status', ['success' => true, 'msg' => __('lang_v1.success')]);
            }

            return redirect()
                ->action('\Modules\Repair\Http\Controllers\JobSheetController@show', [$job_sheet->id])
                ->with('status', ['success' => true,
                    'msg' => __('lang_v1.success')]);

        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            if ($request->expectsJson()) {
                return response()->json(['message' => __('messages.something_went_wrong')], 500);
            }

            return redirect()->back()->withInput()
                ->with('status', ['success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ]);
        }
    }

    /**
     * Show the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function show($id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'repair_module') && (auth()->user()->can('job_sheet.view_assigned') || auth()->user()->can('job_sheet.view_all') || auth()->user()->can('job_sheet.create'))))) {
            abort(403, 'Unauthorized action.');
        }

        $query = $this->jobSheetQuery($business_id)
            ->with('customer',
                'customer.business', 'technician',
                'status', 'Brand', 'Device', 'deviceModel', 'businessLocation', 'invoices', 'media');

        $job_sheet = $query->findOrFail($id);

        $parts = $job_sheet->getPartsUsed();

        $business = Business::find($business_id);
        $repair_settings = json_decode($business->repair_settings, true);

        $activities = Activity::forSubject($job_sheet)
            ->with(['causer', 'subject'])
            ->latest()
            ->get();

        $ai_settings = null;
        $job_sheet_analyses = collect();
        $can_analyze_with_ai = false;
        if ($this->moduleUtil->isModuleInstalled('Ai') &&
            class_exists(\Modules\Ai\Utils\AiUtil::class) &&
            class_exists(\Modules\Ai\Entities\AiVisionAnalysis::class)) {
            $ai_settings = app(\Modules\Ai\Utils\AiUtil::class)->getSettings($business_id);
            $job_sheet_analyses = \Modules\Ai\Entities\AiVisionAnalysis::forBusiness($business_id)
                ->forNotable(\Modules\Repair\Entities\JobSheet::class, (int) $job_sheet->id)
                ->latest('id')
                ->take(5)
                ->get();

            $can_analyze_with_ai = class_exists(\Modules\Ai\Utils\AiAccess::class) &&
                \Modules\Ai\Utils\AiAccess::can(auth()->user(), \Modules\Ai\Utils\AiAccess::REPAIR_VISION) &&
                ! empty($ai_settings['vision_enabled']) &&
                ! empty($ai_settings['runtime_base_url']) &&
                $job_sheet->media->count() > 0;
        }

        return view('repair::job_sheet.show')
            ->with(compact('job_sheet', 'repair_settings', 'parts', 'activities', 'ai_settings', 'job_sheet_analyses', 'can_analyze_with_ai'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'repair_module') && auth()->user()->can('job_sheet.edit')))) {
            abort(403, 'Unauthorized action.');
        }

        $job_sheet = $this->jobSheetQuery($business_id)->findOrFail($id);

        $repair_statuses = RepairStatus::getRepairSatuses($business_id);
        $device_models = DeviceModel::forDropdown($business_id);
        $brands = Brands::forDropdown($business_id, false, true);
        $devices = Category::forDropdown($business_id, 'device');
        $repair_settings = $this->repairUtil->getRepairSettings($business_id);
        $types = Contact::getContactTypes();
        $customer_groups = CustomerGroup::forDropdown($business_id);
        $default_status = '';
        if (! empty($repair_settings['default_status'])) {
            $default_status = $repair_settings['default_status'];
        }

        // get service staff(technecians)
        $technecians = [];
        if ($this->commonUtil->isModuleEnabled('service_staff')) {
            $technecians = $this->commonUtil->serviceStaffDropdown($business_id);
        }

        return view('repair::job_sheet.edit')
            ->with(compact('job_sheet', 'repair_statuses', 'device_models', 'brands', 'devices', 'default_status', 'technecians', 'types', 'customer_groups', 'repair_settings'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function update(Request $request, $id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'repair_module') && auth()->user()->can('job_sheet.edit')))) {
            abort(403, 'Unauthorized action.');
        }

        $this->validateJobSheetRequest($request, $business_id, false);

        try {
            $input = $request->only('contact_id', 'service_type', 'brand_id', 'device_id', 'device_model_id', 'security_pwd', 'security_pattern', 'serial_no', 'status_id', 'delivery_date', 'estimated_cost', 'product_configuration', 'defects', 'product_condition', 'service_staff', 'pick_up_on_site_addr', 'comment_by_ss', 'custom_field_1', 'custom_field_2', 'custom_field_3', 'custom_field_4', 'custom_field_5');

            // Campos vaciados en el formulario se guardan como NULL (no como '').
            if (array_key_exists('delivery_date', $input)) {
                $input['delivery_date'] = ! empty($input['delivery_date']) ? $this->commonUtil->uf_date($input['delivery_date'], true) : null;
            }

            if (array_key_exists('estimated_cost', $input)) {
                $input['estimated_cost'] = (isset($input['estimated_cost']) && $input['estimated_cost'] !== '') ? $this->commonUtil->num_uf($input['estimated_cost']) : null;
            }

            if (! empty($request->input('repair_checklist'))) {
                $input['checklist'] = $request->input('repair_checklist');
            }

            DB::beginTransaction();

            $job_sheet = $this->jobSheetQuery($business_id)->findOrFail($id);
            $status_before = $job_sheet->status_id;

            $job_sheet->update($input);

            // Si el estado cambió desde el formulario de edición, se registra en el
            // historial y se sincroniza con las facturas de la orden.
            if ((int) $status_before !== (int) $job_sheet->status_id) {
                $status = RepairStatus::where('business_id', $business_id)->findOrFail($job_sheet->status_id);
                activity()
                    ->performedOn($job_sheet)
                    ->withProperties(['update_note' => null, 'updated_status' => $status->name])
                    ->log('status_changed');
                $this->repairUtil->syncJobSheetStatusToInvoices($job_sheet, $status);
            }

            // upload media
            Media::uploadMedia($business_id, $job_sheet, $request, 'images');

            DB::commit();

            $this->sendStatusTemplateNotifications($request, $business_id, $job_sheet);

            if (! empty($request->input('submit_type')) && $request->input('submit_type') == 'save_and_add_parts') {
                return redirect()
                    ->action('\Modules\Repair\Http\Controllers\JobSheetController@addParts', [$job_sheet->id])
                    ->with('status', ['success' => true,
                        'msg' => __('lang_v1.success')]);
            } elseif (! empty($request->input('submit_type')) && $request->input('submit_type') == 'save_and_upload_docs') {
                return redirect()
                    ->action('\Modules\Repair\Http\Controllers\JobSheetController@getUploadDocs', [$job_sheet->id])
                    ->with('status', ['success' => true, 'msg' => __('lang_v1.success')]);
            }

            return redirect()
                ->action('\Modules\Repair\Http\Controllers\JobSheetController@show', [$job_sheet->id])
                ->with('status', ['success' => true,
                    'msg' => __('lang_v1.success')]);

        } catch (\Exception $e) {
            DB::rollBack();

            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            return redirect()->back()
                ->with('status', ['success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ]);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'repair_module') && auth()->user()->can('job_sheet.delete')))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $job_sheet = $this->jobSheetQuery($business_id)->findOrFail($id);

                // No se elimina una orden que ya tiene facturas: quedarían huérfanas.
                if ($job_sheet->invoices()->exists()) {
                    return ['success' => false,
                        'msg' => __('repair::lang.job_sheet_has_invoices'),
                    ];
                }

                DB::beginTransaction();

                // Borra registros y archivos físicos de las imágenes/documentos.
                foreach ($job_sheet->media()->pluck('id') as $media_id) {
                    Media::deleteMedia($business_id, $media_id);
                }

                $job_sheet->delete();

                DB::commit();

                $output = ['success' => true,
                    'msg' => __('lang_v1.success'),
                ];
            } catch (\Exception $e) {
                DB::rollBack();
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = ['success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    /**
     * Show the form for editing the status
     *
     * @param  int  $id
     * @return Response
     */
    public function editStatus($id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'repair_module') && (auth()->user()->can('job_sheet.create') || auth()->user()->can('job_sheet.edit'))))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {

            $job_sheet = $this->jobSheetQuery($business_id)->with(['status'])->findOrFail($id);

            $status_dropdown = RepairStatus::forDropdown($business_id, true);
            $status_template_tags = $this->repairUtil->getRepairStatusTemplateTags();

            return view('repair::job_sheet.partials.edit_status')
                ->with(compact('job_sheet', 'status_dropdown', 'status_template_tags'));
        }
    }

    private function updateJobsheetStatus($input, $jobsheet_id)
    {
        $status = RepairStatus::where('business_id', $input['business_id'])->findOrFail($input['status_id']);

        DB::beginTransaction();

        $job_sheet = $this->jobSheetQuery($input['business_id'])->findOrFail($jobsheet_id);
        $job_sheet->status_id = $status->id;
        $job_sheet->save();

        activity()
            ->performedOn($job_sheet)
            ->withProperties(['update_note' => $input['update_note'] ?? null, 'updated_status' => $status->name])
            ->log('status_changed');

        // Mantiene el mismo estado en las facturas de la orden.
        $this->repairUtil->syncJobSheetStatusToInvoices($job_sheet, $status);

        DB::commit();

        // Las notificaciones van después del commit: si fallan no deshacen el cambio.
        try {
            if (! empty($input['send_sms']) && ! empty($input['sms_body'])) {
                $this->repairUtil->sendJobSheetUpdateSmsNotification($input['sms_body'], $job_sheet);
            }

            if (! empty($input['send_email']) && ! empty($input['email_subject']) && ! empty($input['email_body'])) {
                $this->repairUtil->sendJobSheetUpdateEmailNotification([
                    'subject' => $input['email_subject'],
                    'body' => $input['email_body'],
                ], $job_sheet);
            }
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());
        }
    }

    private function statusUpdateInput(Request $request, $business_id)
    {
        $input = $request->only([
            'status_id',
            'update_note',
        ]);

        $input['business_id'] = $business_id;

        if (! empty($request->input('send_sms'))) {
            $input['send_sms'] = true;
            $input['sms_body'] = $request->input('sms_body');
        }
        if (! empty($request->input('send_email'))) {
            $input['send_email'] = true;
            $input['email_body'] = $request->input('email_body');
            $input['email_subject'] = $request->input('email_subject');
        }

        return $input;
    }

    public function updateStatus(Request $request, $id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'repair_module') && (auth()->user()->can('job_sheet.create') || auth()->user()->can('job_sheet.edit'))))) {
            abort(403, 'Unauthorized action.');
        }

        if ($request->ajax()) {
            try {
                $input = $this->statusUpdateInput($request, $business_id);

                $job_sheet = $this->jobSheetQuery($business_id)->findOrFail($id);
                $status = RepairStatus::where('business_id', $business_id)
                    ->findOrFail($request->input('status_id'));

                // Al pasar a "completado": primero se registran los repuestos usados
                // (JobSheetController@addParts) y allí se aplica el cambio.
                // Entre dos estados completados el cambio se guarda directamente.
                $was_completed = optional($job_sheet->status)->is_completed_status == 1;
                if ($status->is_completed_status == 1 && ! $was_completed) {
                    $input['job_sheet_id'] = $job_sheet->id;
                    $request->session()->put('repair_status_update_data', $input);

                    return ['success' => true];
                }

                $this->updateJobsheetStatus($input, $job_sheet->id);

                // Descarta un cambio pendiente anterior de esta misma orden.
                $pending = $request->session()->get('repair_status_update_data');
                if (($pending['job_sheet_id'] ?? null) == $job_sheet->id) {
                    $request->session()->forget('repair_status_update_data');
                }

                $output = ['success' => true,
                    'msg' => __('lang_v1.success'),
                ];
            } catch (\Exception $e) {
                DB::rollBack();
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = ['success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    public function deleteJobSheetImage(Request $request, $id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'repair_module') && (auth()->user()->can('job_sheet.create') || auth()->user()->can('job_sheet.edit'))))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                // Solo archivos que pertenecen a una orden visible para el usuario.
                $media = Media::where('business_id', $business_id)
                    ->where('model_type', (new JobSheet)->getMorphClass())
                    ->findOrFail($id);

                $this->jobSheetQuery($business_id)->findOrFail($media->model_id);

                Media::deleteMedia($business_id, $media->id);

                $output = ['success' => true,
                    'msg' => __('lang_v1.success'),
                ];
            } catch (\Exception $e) {
                $output = ['success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    public function addParts($id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'repair_module') && (auth()->user()->can('job_sheet.create') || auth()->user()->can('job_sheet.edit'))))) {
            abort(403, 'Unauthorized action.');
        }

        $status_update_data = request()->session()->get('repair_status_update_data');

        $job_sheet = $this->jobSheetQuery($business_id)->findOrFail($id);

        $parts = $job_sheet->getPartsUsed();
        $invoice_numbers = $job_sheet->finalInvoices()->pluck('invoice_no')->implode(', ');

        $status_dropdown = RepairStatus::forDropdown($business_id, true);
        $status_template_tags = $this->repairUtil->getRepairStatusTemplateTags();

        return view('repair::job_sheet.add_parts')
            ->with(compact('job_sheet', 'parts', 'invoice_numbers', 'status_update_data', 'status_dropdown', 'status_template_tags'));
    }

    /**
     * Normaliza los repuestos enviados: solo variaciones del negocio y cantidad > 0.
     */
    private function sanitizeParts($parts, $business_id)
    {
        $clean = [];
        foreach ((array) $parts as $variation_id => $part) {
            $quantity = $this->commonUtil->num_uf($part['quantity'] ?? 0);
            if ((int) $variation_id > 0 && $quantity > 0) {
                $clean[(int) $variation_id] = ['quantity' => $quantity];
            }
        }

        if (empty($clean)) {
            return null;
        }

        $valid_ids = Variation::join('products as p', 'variations.product_id', '=', 'p.id')
            ->where('p.business_id', $business_id)
            ->whereIn('variations.id', array_keys($clean))
            ->pluck('variations.id')
            ->all();

        $clean = array_intersect_key($clean, array_flip($valid_ids));

        return ! empty($clean) ? $clean : null;
    }

    public function saveParts(Request $request, $id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'repair_module') && (auth()->user()->can('job_sheet.create') || auth()->user()->can('job_sheet.edit'))))) {
            abort(403, 'Unauthorized action.');
        }

        $job_sheet = $this->jobSheetQuery($business_id)->findOrFail($id);

        try {
            $job_sheet->parts = $this->sanitizeParts($request->input('parts'), $business_id);
            $job_sheet->save();

            // Aplica el cambio a estado "completado" pendiente, solo si es de esta misma orden.
            $pending = $request->session()->get('repair_status_update_data');
            if (! empty($pending) && ($pending['job_sheet_id'] ?? null) == $job_sheet->id && ! empty($request->input('status_id'))) {
                $input = $this->statusUpdateInput($request, $business_id);

                $this->updateJobsheetStatus($input, $job_sheet->id);

                $request->session()->forget('repair_status_update_data');
            }

            $output = ['success' => true,
                'msg' => __('lang_v1.success'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return redirect()
            ->action('\Modules\Repair\Http\Controllers\JobSheetController@show', [$job_sheet->id])
            ->with('status', $output);
    }

    public function jobsheetPartRow(Request $request)
    {
        if (request()->ajax()) {
            $business_id = $request->session()->get('user.business_id');

            if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'repair_module') && (auth()->user()->can('job_sheet.create') || auth()->user()->can('job_sheet.edit'))))) {
                abort(403, 'Unauthorized action.');
            }

            $variation_id = $request->input('variation_id');
            $product = $this->productUtil->getDetailsFromVariation($variation_id, $business_id, null, false);
            if (empty($product)) {
                abort(404);
            }

            $variation_name = $product->product_name.' - '.$product->sub_sku;
            $variation_id = $product->variation_id;
            $quantity = 1;
            $unit = $product->unit;

            return view('repair::job_sheet.partials.job_sheet_part_row')
                ->with(compact('variation_name', 'variation_id', 'quantity', 'unit'));
        }
    }

    /**
     * Show the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function print($id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'repair_module') && (auth()->user()->can('job_sheet.view_assigned') || auth()->user()->can('job_sheet.view_all') || auth()->user()->can('job_sheet.create'))))) {
            abort(403, 'Unauthorized action.');
        }

        $query = $this->jobSheetQuery($business_id)
            ->with('customer',
                'customer.business', 'technician',
                'status', 'Brand', 'Device', 'deviceModel', 'businessLocation', 'invoices', 'media');

        $job_sheet = $query->findOrFail($id);

        $parts = $job_sheet->getPartsUsed();

        $business = Business::find($business_id);
        $repair_settings = json_decode($business->repair_settings, true);

        $html = view('repair::job_sheet.print_pdf')
            ->with(compact('job_sheet', 'repair_settings', 'parts'))->render();
        $mpdf = new \Mpdf\Mpdf(['tempDir' => public_path('uploads/temp'),
            'mode' => 'utf-8',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'margin_top' => 8,
            'margin_bottom' => 8,
        ]);
        $mpdf->useSubstitutions = true;
        $mpdf->SetTitle(__('repair::lang.job_sheet').' | '.$job_sheet->job_sheet_no);
        $mpdf->WriteHTML($html);
        $mpdf->Output('job_sheet.pdf', 'I');

        return view('repair::job_sheet.print_pdf')
            ->with(compact('job_sheet', 'repair_settings', 'parts'));
    }

    public function getUploadDocs($id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'repair_module') && (auth()->user()->can('job_sheet.create') || auth()->user()->can('job_sheet.edit'))))) {
            abort(403, 'Unauthorized action.');
        }

        $job_sheet = $this->jobSheetQuery($business_id)
            ->with(['media'])
            ->findOrFail($id);

        return view('repair::job_sheet.upload_doc', compact('job_sheet'));
    }

    public function postUploadDocs(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'repair_module') && (auth()->user()->can('job_sheet.create') || auth()->user()->can('job_sheet.edit'))))) {
            abort(403, 'Unauthorized action.');
        }

        $job_sheet = $this->jobSheetQuery($business_id)
            ->findOrFail($request->input('job_sheet_id'));

        try {

            $images = json_decode($request->input('images'), true);

            if (! empty($images)) {

                Media::attachMediaToModel($job_sheet, $business_id, $images);
            }

            $output = ['success' => true,
                'msg' => __('lang_v1.success'),
            ];

        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());
            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return redirect()
            ->action('\Modules\Repair\Http\Controllers\JobSheetController@show', [$job_sheet->id])
            ->with('status', $output);
    }
}
