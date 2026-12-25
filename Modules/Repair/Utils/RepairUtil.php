<?php

namespace Modules\Repair\Utils;

use App\Charts\CommonChart;
use App\Models\Brands;
use App\Models\Business;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Utils\Util;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Repair\Entities\DeviceModel;
use Modules\Repair\Entities\JobSheet;
use Modules\Repair\Entities\RepairStatus;
use Modules\Repair\Notifications\RepairStatusUpdated;
use Notification;

class RepairUtil extends Util
{
    public function replaceModuleTags($business_id, $data, $model)
    {
        if ($model instanceof Transaction && empty($model->repair_job_sheet_id)) {
            $values = $this->repairSaleTagValues($business_id, $model);
        } else {
            $id = $model instanceof Transaction ? $model->repair_job_sheet_id : $model->id;
            $values = $this->jobSheetTagValues($business_id, $id);
        }

        $values['{business_name}'] = Business::findOrFail($business_id)->name;


        $values = array_map(fn ($value) => (string) $value, $values);

        foreach ($data as $key => $value) {
            $data[$key] = strtr((string) $value, $values);
        }

        return $data;
    }

    private function jobSheetTagValues($business_id, $job_sheet_id)
    {
        $job_sheet = JobSheet::with(
            'customer',
            'technician',
            'Brand',
            'Device',
            'deviceModel',
            'status'
        )
            ->where('business_id', $business_id)
            ->findOrFail($job_sheet_id);

        return [
            '{customer_name}' => optional($job_sheet->customer)->name,
            '{job_sheet_no}' => $job_sheet->job_sheet_no,
            '{status}' => optional($job_sheet->status)->name,
            '{serial_number}' => $job_sheet->serial_no,
            '{delivery_date}' => ! empty($job_sheet->delivery_date) ? $this->format_date($job_sheet->delivery_date, true) : '',
            '{service_staff}' => optional($job_sheet->technician)->user_full_name,
            '{brand}' => optional($job_sheet->Brand)->name,
            '{device}' => optional($job_sheet->Device)->name,
            '{device_model}' => optional($job_sheet->deviceModel)->name,
        ];
    }

    private function repairSaleTagValues($business_id, $transaction)
    {
        $name = function ($class, $id) use ($business_id) {
            return ! empty($id) ? $class::where('business_id', $business_id)->whereKey($id)->value('name') : '';
        };
        $technician = ! empty($transaction->res_waiter_id)
            ? User::where('business_id', $business_id)->find($transaction->res_waiter_id)
            : null;

        return [
            '{customer_name}' => optional($transaction->contact)->name,
            '{job_sheet_no}' => '',
            '{status}' => $name(RepairStatus::class, $transaction->repair_status_id),
            '{serial_number}' => $transaction->repair_serial_no,
            '{delivery_date}' => ! empty($transaction->repair_due_date) ? $this->format_date($transaction->repair_due_date, true) : '',
            '{service_staff}' => optional($technician)->user_full_name,
            '{brand}' => $name(Brands::class, $transaction->repair_brand_id),
            '{device}' => $name(Category::class, $transaction->repair_device_id),
            '{device_model}' => $name(DeviceModel::class, $transaction->repair_model_id),
        ];
    }

    public function repairWarrantyExpiresIn($repair)
    {
        $warranty = '';
        // Sin garantía asignada no hay vencimiento que mostrar.
        if (! empty($repair->repair_completed_on) && ! empty($repair->duration)) {
            $repair_completed_on = Carbon::parse($repair->repair_completed_on);

            $warranty_expires_on = $repair_completed_on;
            if ($repair->duration_type == 'months') {
                $warranty_expires_on = $warranty_expires_on->addMonths($repair->duration);
            } elseif ($repair->duration_type == 'years') {
                $warranty_expires_on = $warranty_expires_on->addYears($repair->duration);
            } elseif ($repair->duration_type == 'days') {
                $warranty_expires_on = $warranty_expires_on->addDays($repair->duration);
            }

            $warranty = $warranty_expires_on->diffForHumans();
            if ($warranty_expires_on->isPast()) {
                $warranty = __('repair::lang.warranty_expired') . ' (' . $warranty . ')';
            }
        }

        return $warranty;
    }

    /**
     * Copia el estado de la orden de trabajo a sus facturas de reparación.
     * Si el estado es "completado", fija la fecha de término (inicio de garantía)
     * en las facturas que aún no la tienen. Si se reabre una reparación completada,
     * borra esa fecha para que la garantía empiece al volver a completarla.
     */
    public function syncJobSheetStatusToInvoices($job_sheet, $status)
    {
        $query = Transaction::where('business_id', $job_sheet->business_id)
            ->where('type', 'sell')
            ->where('sub_type', 'repair')
            ->where('repair_job_sheet_id', $job_sheet->id);

        if ($status->is_completed_status != 1) {
            $completed_ids = RepairStatus::where('business_id', $job_sheet->business_id)
                ->where('is_completed_status', 1)
                ->pluck('id');

            (clone $query)->whereIn('repair_status_id', $completed_ids)
                ->update(['repair_completed_on' => null]);
        }

        (clone $query)->update(['repair_status_id' => $status->id]);

        if ($status->is_completed_status == 1) {
            (clone $query)->whereNull('repair_completed_on')
                ->update(['repair_completed_on' => Carbon::now()->toDateTimeString()]);
        }
    }

    /**
     * Copia el estado de una factura de reparación a su orden de trabajo
     * y al resto de facturas de esa misma orden.
     */
    public function syncInvoiceStatusToJobSheet($transaction, $status)
    {
        if (empty($transaction->repair_job_sheet_id)) {
            return;
        }

        $job_sheet = JobSheet::where('business_id', $transaction->business_id)
            ->find($transaction->repair_job_sheet_id);

        if (empty($job_sheet) || (int) $job_sheet->status_id === (int) $status->id) {
            return;
        }

        $job_sheet->status_id = $status->id;
        $job_sheet->save();

        activity()
            ->performedOn($job_sheet)
            ->withProperties(['update_note' => null, 'updated_status' => $status->name])
            ->log('status_changed');

        $this->syncJobSheetStatusToInvoices($job_sheet, $status);
    }

    public function getRepairSettings($business_id)
    {
        $repair_settings = Business::where('id', $business_id)
            ->value('repair_settings');

        $repair_settings = ! empty($repair_settings) ? json_decode($repair_settings, true) : [];

        return $repair_settings;
    }

    public function sendRepairUpdateNotification($sms_body, $transaction)
    {
        $business_id = $transaction->business_id;
        $contact = $transaction->contact;
        $notification_data['sms_body'] = $sms_body;

        $tag_replaced_data = $this->replaceTags($business_id, $notification_data, $transaction);
        $tag_replaced_data = $this->replaceModuleTags($business_id, $tag_replaced_data, $transaction);

        $business = Business::findOrFail($business_id);
        $data['sms_settings'] = $business->sms_settings;
        $data['mobile_number'] = $contact->mobile;
        $data['sms_body'] = $tag_replaced_data['sms_body'];

        // Send sms
        if (! empty($contact->mobile) && ! empty($data['sms_body'])) {
            $response = $this->sendSms($data);

            if (! empty($response) && $response->getStatusCode() == 200) {
                $is_sent = __('repair::lang.sms_sent');
            } else {
                $is_sent = __('repair::lang.sms_not_sent');
            }

            // loging if notification sent
            activity()
                ->performedOn($transaction)
                ->withProperties(['sms_body' => $data['sms_body'], 'mobile_number' => $data['mobile_number'], 'sent' => $is_sent])
                ->log('is_sent_notification');

            return $response;
        } else {
            return null;
        }
    }

    public function sendJobSheetUpdateSmsNotification($sms_body, $job_sheet)
    {
        $business_id = $job_sheet->business_id;
        $customer = $job_sheet->customer;
        $notification_data['sms_body'] = $sms_body;

        // replace tag from template
        $tag_replaced_data = $this->replaceModuleTags($business_id, $notification_data, $job_sheet);

        $business = Business::findOrFail($business_id);
        $data['sms_settings'] = $business->sms_settings;
        $data['mobile_number'] = $customer->mobile;
        $data['sms_body'] = $tag_replaced_data['sms_body'];

        // Send sms
        if (! empty($data['sms_settings']) && ! empty($customer->mobile) && ! empty($data['sms_body'])) {
            $response = $this->sendSms($data);
            if (! empty($response) && $response->getStatusCode() == 200) {
                $is_sent = __('repair::lang.sms_sent');
            } else {
                $is_sent = __('repair::lang.sms_not_sent');
            }

            // loging if notification sent
            activity()
                ->performedOn($job_sheet)
                ->withProperties(['sms_body' => $data['sms_body'], 'mobile_number' => $data['mobile_number'], 'sent' => $is_sent])
                ->log('is_sent_notification');

            return $response;
        } else {
            return null;
        }
    }

    public function sendJobSheetUpdateEmailNotification($notification_data, $job_sheet)
    {
        $business_id = $job_sheet->business_id;
        $customer = $job_sheet->customer;

        // replace tag from template
        $tag_replaced_data = $this->replaceModuleTags($business_id, $notification_data, $job_sheet);

        if (! empty($customer->email)) {
            $customer->notify(new RepairStatusUpdated($tag_replaced_data));
        }
    }

    public function getRepairStatusTemplateTags()
    {
        return [
            'tags' => ['{customer_name}', '{job_sheet_no}', '{status}', '{serial_number}', '{delivery_date}', '{service_staff}', '{brand}', '{device}', '{device_model}', '{business_name}'],
            'help_text' => __('lang_v1.available_tags'),
        ];
    }

    public function getRepairByStatus($business_id)
    {
        $job_sheets_by_status = JobSheet::join(
            'repair_statuses as rs',
            'repair_job_sheets.status_id',
            '=',
            'rs.id'
        )
            ->where('repair_job_sheets.business_id', $business_id)
            ->select(
                DB::raw('COUNT(repair_job_sheets.id) as total_job_sheets'),
                'rs.name as status_name',
                'rs.color',
                'rs.sort_order'
            )
            ->groupBy('rs.id')
            ->orderBy('sort_order', 'asc')
            ->get();

        return $job_sheets_by_status;
    }

    public function getRepairByServiceStaff($business_id)
    {
        $job_sheets_by_service_staff = JobSheet::leftJoin(
            'users',
            'repair_job_sheets.service_staff',
            '=',
            'users.id'
        )
            ->where('repair_job_sheets.business_id', $business_id)
            ->whereNotNull('repair_job_sheets.service_staff')
            ->select(
                DB::raw("CONCAT(COALESCE(surname, ''),' ',COALESCE(first_name, ''),' ',COALESCE(last_name,'')) as service_staff"),
                DB::raw('COUNT(repair_job_sheets.id) as total_job_sheets')
            )
            ->groupBy('repair_job_sheets.service_staff')
            ->get();

        return $job_sheets_by_service_staff;
    }

    public function getTrendingRepairBrands($business_id)
    {
        $job_sheets = JobSheet::leftJoin(
            'brands',
            'repair_job_sheets.brand_id',
            '=',
            'brands.id'
        )
            ->where('repair_job_sheets.business_id', $business_id)
            ->whereNotNull('repair_job_sheets.brand_id')
            ->select(
                'brands.name as brand',
                DB::raw('COUNT(repair_job_sheets.id) as job_sheets_brands')
            )
            ->limit(5)
            ->groupBy('brands.id')
            ->orderBy('job_sheets_brands', 'desc')
            ->get();

        $labels = [];
        $values = [];
        foreach ($job_sheets as $key => $job_sheet) {
            $labels[] = $job_sheet['brand'];
            $values[] = $job_sheet['job_sheets_brands'];
        }

        $chart = new CommonChart();
        $chart->labels($labels)
            ->options($this->__chartOptions(__('repair::lang.total_unit_repaired')))
            ->dataset(__('repair::lang.total_unit_repaired'), 'column', $values);

        return $chart;
    }

    private function __chartOptions($title)
    {
        return [
            'yAxis' => [
                'title' => [
                    'text' => $title,
                ],
            ],
            'legend' => [
                'align' => 'right',
                'verticalAlign' => 'top',
                'floating' => true,
                'layout' => 'vertical',
            ],
        ];
    }

    public function getTrendingDevices($business_id)
    {
        $job_sheets = JobSheet::leftJoin(
            'categories as CAT',
            'repair_job_sheets.device_id',
            '=',
            'CAT.id'
        )
            ->where('repair_job_sheets.business_id', $business_id)
            ->whereNotNull('repair_job_sheets.device_id')
            ->select(
                'CAT.name as device',
                DB::raw('COUNT(repair_job_sheets.id) as job_sheet_devices')
            )
            ->limit(5)
            ->groupBy('CAT.id')
            ->orderBy('job_sheet_devices', 'desc')
            ->get();

        $labels = [];
        $values = [];
        foreach ($job_sheets as $key => $job_sheet) {
            $labels[] = $job_sheet['device'];
            $values[] = $job_sheet['job_sheet_devices'];
        }

        $chart = new CommonChart();
        $chart->labels($labels)
            ->options($this->__chartOptions(__('repair::lang.total_unit_repaired')))
            ->dataset(__('repair::lang.total_unit_repaired'), 'column', $values);

        return $chart;
    }

    public function getTrendingDeviceModels($business_id)
    {
        $job_sheets = JobSheet::leftJoin(
            'repair_device_models as RDM',
            'repair_job_sheets.device_model_id',
            '=',
            'RDM.id'
        )
            ->leftJoin(
                'brands',
                'RDM.brand_id',
                '=',
                'brands.id'
            )
            ->leftJoin(
                'categories as CAT',
                'RDM.device_id',
                '=',
                'CAT.id'
            )
            ->where('repair_job_sheets.business_id', $business_id)
            ->whereNotNull('repair_job_sheets.device_model_id')
            ->select(
                'RDM.name as device_model',
                'brands.name as brand',
                DB::raw('COUNT(repair_job_sheets.id) as job_sheet_models'),
                'CAT.name as device'
            )
            ->limit(5)
            ->groupBy('RDM.id')
            ->orderBy('job_sheet_models', 'desc')
            ->get();

        $labels = [];
        $values = [];
        foreach ($job_sheets as $key => $job_sheet) {
            $label = $job_sheet['device_model'];
            $brand = $job_sheet['brand'];
            $device = $job_sheet['device'];
            if (! empty($brand) && ! empty($device)) {
                $label = $job_sheet['device_model'] . ' (' . $brand . ' / ' . $device . ')';
            } elseif (! empty($brand)) {
                $label = $job_sheet['device_model'] . ' (' . $brand . ')';
            } elseif (! empty($device)) {
                $label = $job_sheet['device_model'] . ' (' . $device . ')';
            }
            $labels[] = $label;
            $values[] = $job_sheet['job_sheet_models'];
        }

        $chart = new CommonChart();
        $chart->labels($labels)
            ->options($this->__chartOptions(__('repair::lang.total_unit_repaired')))
            ->dataset(__('repair::lang.total_unit_repaired'), 'column', $values);

        return $chart;
    }
}
