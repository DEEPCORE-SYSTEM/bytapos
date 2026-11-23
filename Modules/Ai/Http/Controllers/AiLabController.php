<?php

namespace Modules\Ai\Http\Controllers;

use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Ai\Entities\AiVisionAnalysis;
use Modules\Ai\Utils\AiUtil;
use Modules\Ai\Utils\SupportAnswerUtil;
use Modules\Ai\Utils\VisionLabUtil;

class AiLabController extends Controller
{
    public function __construct(
        protected AiUtil $aiUtil,
        protected SupportAnswerUtil $supportAnswerUtil,
        protected VisionLabUtil $visionLabUtil
    ) {
    }

    public function index()
    {
        $businessId = (int) session()->get('user.business_id');
        $this->authorizeAccess();

        $business = Business::findOrFail($businessId);
        $settings = $this->aiUtil->getSettings($businessId);
        $readiness = $this->aiUtil->readiness($businessId, $settings);
        $recentAnalyses = AiVisionAnalysis::forBusiness($businessId)
            ->where('source_context', 'ai_module_lab')
            ->latest('id')
            ->take(8)
            ->get();

        return view('ai::admin.lab', [
            'business' => $business,
            'settings' => $settings,
            'readiness' => $readiness,
            'recentAnalyses' => $recentAnalyses,
            'supportResult' => session('ai_lab_support_result'),
            'visionResult' => session('ai_lab_vision_result'),
        ]);
    }

    public function support(Request $request)
    {
        $businessId = (int) session()->get('user.business_id');
        $this->authorizeAccess();

        $validated = $request->validate([
            'question' => 'required|string|max:5000',
        ]);

        $result = $this->supportAnswerUtil->answer($businessId, trim((string) $validated['question']), [], 'support');

        return redirect()
            ->route('ai.lab.index')
            ->withInput()
            ->with('ai_lab_support_result', $result)
            ->with('status', [
                'success' => (($result['status'] ?? '') === 'ok' || (($result['details']['documents_used'] ?? 0) > 0)) ? 1 : 0,
                'msg' => __('ai::lang.support_result_ready'),
            ]);
    }

    public function vision(Request $request)
    {
        $businessId = (int) session()->get('user.business_id');
        $this->authorizeAccess();

        $validated = $request->validate([
            'image' => 'required|file|mimes:jpg,jpeg,png,webp,bmp|max:10240',
            'use_case' => 'nullable|string|max:255',
            'prompt_override' => 'nullable|string|max:5000',
        ]);

        $analysis = $this->visionLabUtil->analyzeUpload(
            $businessId,
            auth()->user(),
            $request->file('image'),
            $validated['prompt_override'] ?? null,
            $validated['use_case'] ?? null
        );

        return redirect()
            ->route('ai.lab.index')
            ->withInput($request->except('image'))
            ->with('ai_lab_vision_result', [
                'id' => $analysis->id,
                'status' => $analysis->status,
                'provider' => $analysis->provider,
                'model' => $analysis->model,
                'analysis' => $analysis->analysis,
                'mode' => data_get($analysis->runtime_meta, 'mode'),
                'finish_reason' => data_get($analysis->runtime_meta, 'finish_reason'),
                'created_at' => optional($analysis->created_at)->format('Y-m-d H:i'),
                'source_context' => $analysis->source_context,
            ])
            ->with('status', [
                'success' => $analysis->status === 'ok' ? 1 : 0,
                'msg' => __('ai::lang.vision_result_ready'),
            ]);
    }

    private function authorizeAccess(): void
    {
        abort_unless(
            $this->aiUtil->userCanAccess(auth()->user(), [
                'ai.view_dashboard',
                'ai.manage_settings',
                'ai.manage_documents',
                'ai.manage_datasets',
                'ai.manage_runs',
            ]),
            403,
            'Unauthorized action.'
        );
    }
}
