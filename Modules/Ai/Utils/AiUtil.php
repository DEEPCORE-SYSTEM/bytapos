<?php

namespace Modules\Ai\Utils;

use App\Models\User;
use Illuminate\Support\Str;
use Modules\Ai\Entities\AiKnowledgeDocument;
use Modules\Ai\Entities\AiSetting;
use Modules\Ai\Entities\AiTrainingRun;
use Modules\Ai\Entities\AiVisionAnalysis;
use Modules\Ai\Entities\AiVisionDataset;

class AiUtil
{
    public function defaultSupportPrompt(): string
    {
        return "Tu nombre es ARIA. Eres la asistente virtual de este negocio. Ayudas a los clientes con sus preguntas sobre productos, precios, disponibilidad y soporte. "
            . "Cuando alguien te pregunte cómo te llamas o quién eres, responde siempre que eres ARIA. "
            . "Si no tienes información suficiente para responder algo, dilo con honestidad y sugiere que contacten directamente al negocio.";
    }

    public function defaultSettings(): array
    {
        return [
            'support_enabled' => false,
            'support_provider' => 'openai',
            'support_model' => null,
            'support_endpoint' => null,
            'support_prompt' => null,
            'support_scope' => null,
            'support_handoff_channel' => null,
            'vision_enabled' => false,
            'vision_provider' => 'openai',
            'vision_model' => null,
            'vision_endpoint' => null,
            'vision_use_cases' => null,
            'runtime_base_url' => null,
            'training_device' => '0',
            'training_stack' => 'python_fastapi_openai',
            'dataset_notes' => null,
            'openai_api_key' => null,
        ];
    }

    public function providerOptions(): array
    {
        return [
            'openai' => __('ai::lang.provider_openai'),
        ];
    }

    public function trainingStackOptions(): array
    {
        return [
            'openai_only' => __('ai::lang.training_stack_openai_only'),
            'python_fastapi_openai' => __('ai::lang.training_stack_python_fastapi_openai'),
            'python_pytorch_yolo' => __('ai::lang.training_stack_python_pytorch_yolo'),
        ];
    }

    public function documentScopeOptions(): array
    {
        return [
            'support' => __('ai::lang.scope_support'),
            'vision' => __('ai::lang.scope_vision'),
            'both' => __('ai::lang.scope_both'),
        ];
    }

    public function documentSourceTypeOptions(): array
    {
        return [
            'manual' => __('ai::lang.source_manual'),
            'faq' => __('ai::lang.source_faq'),
            'policy' => __('ai::lang.source_policy'),
            'catalog' => __('ai::lang.source_catalog'),
            'url' => __('ai::lang.source_url'),
            'note' => __('ai::lang.source_note'),
        ];
    }

    public function datasetStatusOptions(): array
    {
        return [
            'draft' => __('ai::lang.status_draft'),
            'collecting' => __('ai::lang.status_collecting'),
            'ready' => __('ai::lang.status_ready'),
            'archived' => __('ai::lang.status_archived'),
        ];
    }

    public function runStatusOptions(): array
    {
        return [
            'planned' => __('ai::lang.run_planned'),
            'running' => __('ai::lang.run_running'),
            'completed' => __('ai::lang.run_completed'),
            'failed' => __('ai::lang.run_failed'),
            'cancelled' => __('ai::lang.run_cancelled'),
        ];
    }

    public function getSettings(int $businessId): array
    {
        $row = AiSetting::forBusiness($businessId)->first();
        $settings = $row ? $row->toArray() : [];

        return array_replace($this->defaultSettings(), $this->normaliseSettings($settings));
    }

    public function persistSettings(int $businessId, array $settings): void
    {
        $payload = $this->normaliseSettings($settings);
        $payload['business_id'] = $businessId;

        AiSetting::updateOrCreate(
            ['business_id' => $businessId],
            $payload
        );
    }

    public function normaliseSettings(array $settings): array
    {
        $defaults = $this->defaultSettings();
        $providers = array_keys($this->providerOptions());
        $stacks = array_keys($this->trainingStackOptions());

        $supportProvider = (string) ($settings['support_provider'] ?? $defaults['support_provider']);
        if (! in_array($supportProvider, $providers, true)) {
            $supportProvider = $defaults['support_provider'];
        }

        $visionProvider = (string) ($settings['vision_provider'] ?? $defaults['vision_provider']);
        if (! in_array($visionProvider, $providers, true)) {
            $visionProvider = $defaults['vision_provider'];
        }

        $trainingStack = (string) ($settings['training_stack'] ?? $defaults['training_stack']);
        if (! in_array($trainingStack, $stacks, true)) {
            $trainingStack = $defaults['training_stack'];
        }

        return [
            'support_enabled' => ! empty($settings['support_enabled']),
            'support_provider' => $supportProvider,
            'support_model' => $this->emptyToNull($settings['support_model'] ?? null),
            'support_endpoint' => $this->emptyToNull($settings['support_endpoint'] ?? null),
            'support_prompt' => $this->emptyToNull($settings['support_prompt'] ?? null),
            'support_scope' => $this->emptyToNull($settings['support_scope'] ?? null),
            'support_handoff_channel' => $this->emptyToNull($settings['support_handoff_channel'] ?? null),
            'vision_enabled' => ! empty($settings['vision_enabled']),
            'vision_provider' => $visionProvider,
            'vision_model' => $this->emptyToNull($settings['vision_model'] ?? null),
            'vision_endpoint' => $this->emptyToNull($settings['vision_endpoint'] ?? null),
            'vision_use_cases' => $this->emptyToNull($settings['vision_use_cases'] ?? null),
            'runtime_base_url' => $this->emptyToNull($settings['runtime_base_url'] ?? null),
            'training_device' => $this->emptyToNull($settings['training_device'] ?? null) ?? $defaults['training_device'],
            'training_stack' => $trainingStack,
            'dataset_notes' => $this->emptyToNull($settings['dataset_notes'] ?? null),
            'openai_api_key' => $this->emptyToNull($settings['openai_api_key'] ?? null),
        ];
    }

    public function dashboardSummary(int $businessId): array
    {
        return [
            'documents' => AiKnowledgeDocument::forBusiness($businessId)->count(),
            'datasets' => AiVisionDataset::forBusiness($businessId)->count(),
            'vision_analyses' => AiVisionAnalysis::forBusiness($businessId)->count(),
            'active_runs' => AiTrainingRun::forBusiness($businessId)->where('status', 'running')->count(),
            'completed_runs' => AiTrainingRun::forBusiness($businessId)->where('status', 'completed')->count(),
        ];
    }

    public function readiness(int $businessId, ?array $settings = null): array
    {
        $settings = $settings ?? $this->getSettings($businessId);
        $documentsCount = AiKnowledgeDocument::forBusiness($businessId)
            ->whereIn('scope', ['support', 'both'])
            ->count();
        $datasetsCount = AiVisionDataset::forBusiness($businessId)->count();
        $runsCount = AiTrainingRun::forBusiness($businessId)->count();

        $supportChecks = [
            ! empty($settings['support_enabled']),
            ! empty($settings['support_model']),
            ! empty($settings['support_prompt']),
            ! empty($settings['support_handoff_channel']),
            $documentsCount > 0,
        ];

        $visionChecks = [
            ! empty($settings['vision_enabled']),
            ! empty($settings['vision_model']),
            ! empty($settings['vision_use_cases']),
            $datasetsCount > 0,
            $runsCount > 0,
        ];

        $supportCompleted = count(array_filter($supportChecks));
        $visionCompleted = count(array_filter($visionChecks));
        $totalCompleted = $supportCompleted + $visionCompleted;
        $totalChecks = count($supportChecks) + count($visionChecks);

        return [
            'score' => $totalChecks > 0 ? (int) round(($totalCompleted / $totalChecks) * 100) : 0,
            'support' => ['completed' => $supportCompleted, 'total' => count($supportChecks)],
            'vision' => ['completed' => $visionCompleted, 'total' => count($visionChecks)],
            'documents_count' => $documentsCount,
            'datasets_count' => $datasetsCount,
            'runs_count' => $runsCount,
        ];
    }

    public function userCanAccess(?User $user, array $abilities = []): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->can('superadmin')) {
            return true;
        }

        $businessId = (int) session()->get('user.business_id');
        if ($businessId && $user->hasRole('Admin#' . $businessId)) {
            return true;
        }

        $requestedAbilities = empty($abilities) ? [
            'ai.view_dashboard',
            'ai.manage_settings',
            'ai.manage_documents',
            'ai.manage_datasets',
            'ai.manage_runs',
        ] : array_values(array_unique($abilities));

        return $user->hasAnyPermission($requestedAbilities);
    }

    public function trimTagString(?string $value): ?string
    {
        $value = $this->emptyToNull($value);

        if ($value === null) {
            return null;
        }

        $tags = collect(explode(',', $value))
            ->map(function ($tag) {
                return trim(Str::lower($tag));
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        return empty($tags) ? null : implode(', ', $tags);
    }

    private function emptyToNull(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : $value;

        return $value === '' || $value === null ? null : (string) $value;
    }
}
