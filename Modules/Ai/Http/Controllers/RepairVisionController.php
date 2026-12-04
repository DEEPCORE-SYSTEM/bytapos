<?php

namespace Modules\Ai\Http\Controllers;

use App\Utils\ModuleUtil;
use App\Utils\Util;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Ai\Utils\VisionAnalysisUtil;
use Modules\Repair\Entities\JobSheet;

class RepairVisionController extends Controller
{
    public function __construct(
        protected VisionAnalysisUtil $visionAnalysisUtil,
        protected ModuleUtil $moduleUtil,
        protected Util $commonUtil
    ) {
    }

    public function store(Request $request, $jobSheet)
    {
        $businessId = (int) $request->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($businessId, 'repair_module') && (auth()->user()->can('job_sheet.view_assigned') || auth()->user()->can('job_sheet.view_all') || auth()->user()->can('job_sheet.edit'))))) {
            abort(403, 'Unauthorized action.');
        }
        abort_unless(\Modules\Ai\Utils\AiAccess::can(auth()->user(), \Modules\Ai\Utils\AiAccess::REPAIR_VISION), 403, 'Unauthorized action.');

        $query = JobSheet::with(['media', 'brand', 'device', 'deviceModel'])
            ->where('business_id', $businessId);

        if (! ($this->commonUtil->is_admin(auth()->user(), $businessId) || auth()->user()->can('job_sheet.view_all'))) {
            $userId = auth()->id();
            $query->where(function ($q) use ($userId) {
                $q->where('repair_job_sheets.service_staff', $userId)
                    ->orWhere('repair_job_sheets.created_by', $userId);
            });
        }

        $jobSheet = $query->findOrFail($jobSheet);
        $analysis = $this->visionAnalysisUtil->analyzeJobSheet(
            $jobSheet,
            auth()->user(),
            $request->input('prompt_override')
        );

        return redirect()
            ->action('\Modules\Repair\Http\Controllers\JobSheetController@show', [$jobSheet->id])
            ->with('status', [
                'success' => $analysis->status === 'ok' ? 1 : 0,
                'msg' => $analysis->status === 'ok'
                    ? __('ai::lang.job_sheet_analysis_completed')
                    : __('ai::lang.job_sheet_analysis_saved_with_error'),
            ]);
    }
}
