<?php

namespace Modules\Repair\Http\Controllers;

use App\Contracts\AdminMenuContributor;
use App\Models\Brands;
use App\Models\Category;
use App\Models\Warranty;
use App\Utils\ModuleUtil;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Repair\Entities\DeviceModel;
use Modules\Repair\Entities\JobSheet;
use Modules\Repair\Entities\RepairStatus;
use Modules\Repair\Utils\RepairUtil;
use Spatie\Menu\Laravel\Link;
use Spatie\Menu\Laravel\Menu;

class DataController extends Controller implements AdminMenuContributor
{
    /**
     * Sets sell fields from module
     * An input field with name "has_module_data" is required in the request to call this function
     *
     * @param  array  $data
     * @return obj
     */
    public function after_sale_saved($data)
    {
        $transaction = $data['transaction'];
        $input = $data['input'];

        $repairUtil = new RepairUtil;
        $business_id = $transaction->business_id;
        $status_before = $transaction->repair_status_id;
        $completed_on_before = $transaction->repair_completed_on;

        // Los IDs relacionados deben pertenecer al mismo negocio.
        $owned = [
            'repair_status_id' => RepairStatus::class,
            'repair_job_sheet_id' => JobSheet::class,
            'repair_model_id' => DeviceModel::class,
        ];
        foreach ($owned as $field => $class) {
            if (! empty($input[$field]) && ! $class::where('business_id', $business_id)->whereKey($input[$field])->exists()) {
                unset($input[$field]);
            }
        }

        // Campos que el usuario puede vaciar: si vienen en el formulario, se guardan aunque estén vacíos.
        $clearable_fields = [
            'repair_brand_id',
            'repair_device_id',
            'repair_model_id',
            'repair_serial_no',
            'repair_security_pwd',
            'repair_security_pattern',
            'repair_defects',
            'repair_warranty_id',
        ];
        foreach ($clearable_fields as $field) {
            if (array_key_exists($field, $input)) {
                $transaction->$field = $input[$field] !== '' ? $input[$field] : null;
            }
        }

        // El estado y el vínculo con la orden nunca se borran por venir vacíos.
        foreach (['repair_status_id', 'repair_job_sheet_id'] as $field) {
            if (! empty($input[$field])) {
                $transaction->$field = $input[$field];
            }
        }
        if (isset($input['repair_checklist'])) {
            $transaction->repair_checklist = json_encode($input['repair_checklist']);
        }

        // Solo se tocan las fechas si vienen en el formulario (no se borran por omisión).
        if (array_key_exists('repair_completed_on', $input)) {
            $transaction->repair_completed_on = ! empty($input['repair_completed_on']) ? $repairUtil->uf_date($input['repair_completed_on'], true) : null;
        }
        if (array_key_exists('repair_due_date', $input)) {
            $transaction->repair_due_date = ! empty($input['repair_due_date']) ? $repairUtil->uf_date($input['repair_due_date'], true) : null;
        }

        $status = ! empty($transaction->repair_status_id)
            ? RepairStatus::where('business_id', $business_id)->find($transaction->repair_status_id)
            : null;

        // Reparación reabierta: se borra la fecha de término anterior, salvo que el usuario la haya cambiado.
        if (! empty($status) && $status->is_completed_status != 1
            && ! empty($completed_on_before) && ! empty($transaction->repair_completed_on)
            && (int) $status_before !== (int) $status->id
            && RepairStatus::where('business_id', $business_id)->whereKey($status_before)->where('is_completed_status', 1)->exists()
            && \Carbon\Carbon::parse($completed_on_before)->format('Y-m-d H:i') === \Carbon\Carbon::parse($transaction->repair_completed_on)->format('Y-m-d H:i')) {
            $transaction->repair_completed_on = null;
        }

        // Estado "completado" sin fecha de término: se usa ahora (inicio de garantía).
        if (! empty($status) && $status->is_completed_status == 1 && empty($transaction->repair_completed_on)) {
            $transaction->repair_completed_on = \Carbon\Carbon::now()->toDateTimeString();
        }

        $transaction->save();

        // Si el estado de la factura cambió, se refleja en la orden de trabajo.
        if (! empty($status) && (int) $status_before !== (int) $status->id) {
            $repairUtil->syncInvoiceStatusToJobSheet($transaction, $status);
        }

        return $transaction;
    }

    /**
     * Defines user permissions for the module.
     *
     * @return array
     */
    public function user_permissions()
    {
        return [
            [
                'value' => 'repair.create',
                'label' => __('repair::lang.add_invoice'),
                'default' => false,
            ],
            [
                'value' => 'repair.update',
                'label' => __('repair::lang.edit_invoice'),
                'default' => false,
            ],
            [
                'value' => 'repair.view',
                'label' => __('repair::lang.view_invoice'),
                'default' => false,
            ],
            [
                'value' => 'repair.delete',
                'label' => __('repair::lang.delete_invoice'),
                'default' => false,
            ],
            [
                'value' => 'repair_status.update',
                'label' => __('repair::lang.change_invoice_status'),
                'default' => false,
            ],
            [
                'value' => 'repair_status.access',
                'label' => __('repair::lang.access_job_sheet_status'),
                'default' => false,
            ],
            [
                'value' => 'job_sheet.create',
                'label' => __('repair::lang.add_job_sheet'),
                'default' => false,
            ],
            [
                'value' => 'job_sheet.edit',
                'label' => __('repair::lang.edit_job_sheet'),
                'default' => false,
            ],
            [
                'value' => 'job_sheet.delete',
                'label' => __('repair::lang.delete_job_sheet'),
                'default' => false,
            ],
            [
                'value' => 'job_sheet.view_assigned',
                'label' => __('repair::lang.view_assigned_job_sheet'),
                'default' => false,
            ],
            [
                'value' => 'job_sheet.view_all',
                'label' => __('repair::lang.view_all_job_sheet'),
                'default' => false,
            ],
            [
                'value' => 'edit_repair_settings',
                'label' => __('repair::lang.repair_settings'),
                'default' => false,
            ],

        ];
    }

    public function superadmin_package()
    {
        return [
            [
                'name' => 'repair_module',
                'label' => __('repair::lang.repair_module'),
                'default' => false,
            ],
        ];
    }

    /**
     * Adds Repair menus
     *
     * @return null
     */
    public function adminMenuModule(): string
    {
        return 'Repair';
    }

    public function adminMenuSlots(): array
    {
        return [self::SLOT_AFTER_PRODUCTS];
    }

    public function adminMenuPriority(): int
    {
        return 20;
    }

    public function modifyAdminMenu(Menu $menu, string $slot = self::SLOT_AFTER_PRODUCTS): void
    {
        $business_id = session()->get('user.business_id');
        $module_util = new ModuleUtil;
        $is_repair_enabled = (bool) $module_util->hasThePermissionInSubscription($business_id, 'repair_module');

        $background_color = '';
        if (config('app.env') == 'demo') {
            $background_color = '#bc8f8f !important';
        }

        if ($is_repair_enabled && (auth()->user()->can('superadmin') || auth()->user()->can('repair.view') || auth()->user()->can('job_sheet.view_assigned') || auth()->user()->can('job_sheet.view_all'))) {
            $menu->add(Link::to(
                action('\Modules\Repair\Http\Controllers\DashboardController@index'),
                '<i class="fas fa-wrench"></i> <span>'.__('repair::lang.repair').'</span>'
            ));
        }
    }

    /**
     * Returns view/js path with required extra data.
     * for pos screen
     *
     * @return array
     */
    public function get_pos_screen_view($params)
    {
        $business_id = session()->get('user.business_id');
        $module_util = new ModuleUtil;
        $is_repair_enabled = (bool) $module_util->hasThePermissionInSubscription($business_id, 'repair_module');

        if ($is_repair_enabled && (! is_null($params['sub_type']) && $params['sub_type'] == 'repair')) {
            $repairUtil = new RepairUtil;
            $repair_settings = $repairUtil->getRepairSettings($business_id);

            $default_status = '';
            if (! empty($repair_settings['default_status'])) {
                $default_status = $repair_settings['default_status'];
            }

            $repair_statuses = RepairStatus::getRepairSatuses($business_id);
            $device_models = DeviceModel::forDropdown($business_id);
            $brands = Brands::forDropdown($business_id);
            $devices = Category::forDropdown($business_id, 'device');

            $warranties = [];
            if (request()->session()->get('business.common_settings.enable_product_warranty')) {
                $warranties = Warranty::forDropdown($business_id);
            }

            $job_sheet = [];
            $parts = [];
            if (! empty($params['job_sheet_id'])) {
                $job_sheet = JobSheet::where('business_id', $business_id)
                    ->find($params['job_sheet_id']);

                // Los repuestos solo se precargan en la PRIMERA venta final de la orden
                // (un borrador o cotización no cuenta),
                // para no cobrarlos ni descontar stock dos veces.
                if (! empty($job_sheet) && ! $job_sheet->finalInvoices()->exists()) {
                    $parts = $job_sheet->getPartsUsed();
                }

                $job_sheet = $job_sheet ?? [];
            }

            return [
                'view_path' => 'repair::repair.partials.repair_pos',
                'view_data' => [
                    'repair_statuses' => $repair_statuses,
                    'default_status' => $default_status,
                    'device_models' => $device_models,
                    'brands' => $brands,
                    'devices' => $devices,
                    'warranties' => $warranties,
                    'job_sheet' => $job_sheet,
                    'repair_settings' => $repair_settings,
                    'parts' => $parts,
                ],
                'module_js_path' => 'repair::layouts.partials.javascripts',
                'module_css_path' => 'repair::job_sheet.tagify_css',
                'go_back_url' => action('\Modules\Repair\Http\Controllers\RepairController@index'),
                'transaction_sub_type' => 'repair',
            ];
        } else {
            return [];
        }
    }

    /**
     * Function to add repair module taxonomies
     *
     * @return array
     */
    public function addTaxonomies()
    {
        $module_util = new ModuleUtil;
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $module_util->hasThePermissionInSubscription($business_id, 'repair_module'))) {
            return [
                'device' => [],
            ];
        }

        return [
            'device' => [
                'taxonomy_label' => __('repair::lang.device'),
                'heading' => __('repair::lang.devices'),
                'sub_heading' => __('repair::lang.manage_device'),
                'enable_taxonomy_code' => false,
                'enable_sub_taxonomy' => false,
            ],
        ];
    }

    /**
     * Returns view/js path with required extra data.
     * for product
     *
     * @return array
     */
    public function get_product_screen_top_view()
    {
        $business_id = session()->get('user.business_id');
        $module_util = new ModuleUtil;
        $is_repair_enabled = (bool) $module_util->hasThePermissionInSubscription($business_id, 'repair_module');

        if ($is_repair_enabled) {
            $device_models = DeviceModel::forDropdown($business_id);

            return [
                'view_path' => 'repair::device_model.partials.repair_product_screen',
                'view_data' => [
                    'device_models' => $device_models,
                ],
                'module_js_path' => 'repair::layouts.partials.javascripts',
            ];
        } else {
            return [];
        }
    }

    /**
     * Sets product fields from module
     * An input field with name "has_module_data" is required in the request to call this function
     *
     * @param  array  $data
     * @return obj
     */
    public function after_product_saved($data)
    {
        $product = $data['product'];
        $request = $data['request'];

        if ($request->has('repair_model_id')) {
            $model_id = $request->input('repair_model_id');

            if (empty($model_id)) {
                $product->repair_model_id = null;
            } elseif (DeviceModel::where('business_id', $product->business_id)->whereKey($model_id)->exists()) {
                $product->repair_model_id = $model_id;
            }
        }

        $product->save();

        return $product;
    }

    public function get_filters_for_list_product_screen()
    {
        $business_id = session()->get('user.business_id');
        $module_util = new ModuleUtil;
        $is_repair_enabled = (bool) $module_util->hasThePermissionInSubscription($business_id, 'repair_module');

        if ($is_repair_enabled) {
            $device_models = DeviceModel::forDropdown($business_id);

            return [
                'view_path' => 'repair::device_model.partials.list_product_filters',
                'view_data' => [
                    'device_models' => $device_models,
                ],
            ];
        } else {
            return [];
        }
    }
}
