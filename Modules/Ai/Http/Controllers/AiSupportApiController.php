<?php

namespace Modules\Ai\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Ai\Utils\SupportAnswerUtil;

class AiSupportApiController extends Controller
{
    public function __construct(protected SupportAnswerUtil $supportAnswerUtil)
    {
    }

    public function support(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question' => 'required|string|max:5000',
            'conversation' => 'nullable|array|max:12',
            'conversation.*.role' => 'required_with:conversation|string|in:user,assistant',
            'conversation.*.content' => 'required_with:conversation|string|max:5000',
        ]);

        $conversation = collect($validated['conversation'] ?? [])
            ->map(fn ($msg) => [
                'role' => (string) ($msg['role'] ?? 'user'),
                'content' => trim((string) ($msg['content'] ?? '')),
            ])
            ->filter(fn ($msg) => $msg['content'] !== '')
            ->values()
            ->all();

        try {
            $businessId = (int) $request->user()->business_id;
            abort_if($businessId < 1, 403, 'Authenticated user is not assigned to a business.');

            $result = $this->supportAnswerUtil->answer(
                $businessId,
                trim((string) $validated['question']),
                $conversation
            );

            return response()->json($result);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status' => 'error',
                'answer' => __('ai::lang.support_runtime_error'),
            ], 503);
        }
    }
}
