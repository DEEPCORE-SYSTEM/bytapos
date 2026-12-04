<?php

namespace Modules\Ai\Http\Controllers;

use App\Models\Business;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Ai\Entities\AiKnowledgeDocument;
use Modules\Ai\Entities\AiTrainingRun;
use Modules\Ai\Entities\AiVisionAnalysis;
use Modules\Ai\Entities\AiVisionDataset;
use Modules\Ai\Utils\AiAccess;
use Modules\Ai\Utils\AiUtil;
use Modules\Ai\Utils\CommercialInsightUtil;
use ZipArchive;

class AiController extends Controller
{
    protected $aiUtil;

    protected $commercialInsightUtil;

    public function __construct(AiUtil $aiUtil, CommercialInsightUtil $commercialInsightUtil)
    {
        $this->aiUtil = $aiUtil;
        $this->commercialInsightUtil = $commercialInsightUtil;
    }

    public function index()
    {
        $businessId = (int) session()->get('user.business_id');
        $this->authorizeAccess([AiAccess::VIEW_DASHBOARD]);

        $business = Business::findOrFail($businessId);
        $settings = $this->aiUtil->getSettings($businessId);
        $summary = $this->aiUtil->dashboardSummary($businessId);
        $readiness = $this->aiUtil->readiness($businessId, $settings);
        $recentDocuments = AiKnowledgeDocument::forBusiness($businessId)->latest('id')->take(5)->get();
        $recentRuns = AiTrainingRun::forBusiness($businessId)->with('dataset')->latest('id')->take(5)->get();
        $recentAnalyses = AiVisionAnalysis::forBusiness($businessId)->latest('id')->take(5)->get();

        return view('ai::admin.index', compact('business', 'settings', 'summary', 'readiness', 'recentDocuments', 'recentRuns', 'recentAnalyses'));
    }

    public function settings()
    {
        $businessId = (int) session()->get('user.business_id');
        $this->authorizeAccess(array_keys(AiAccess::SETTINGS_FIELDS));

        $settings = $this->aiUtil->getSettings($businessId);
        $providerOptions = $this->aiUtil->providerOptions();
        $trainingStackOptions = $this->aiUtil->trainingStackOptions();
        $readiness = $this->aiUtil->readiness($businessId, $settings);

        $user = auth()->user();
        $canSupport = AiAccess::can($user, AiAccess::SETTINGS_SUPPORT);
        $canVision = AiAccess::can($user, AiAccess::SETTINGS_VISION);
        $canApiKeys = AiAccess::can($user, AiAccess::MANAGE_API_KEYS);

        return view('ai::admin.settings', compact('settings', 'providerOptions', 'trainingStackOptions', 'readiness', 'canSupport', 'canVision', 'canApiKeys'));
    }

    public function commercial(Request $request)
    {
        $businessId = (int) session()->get('user.business_id');
        $this->authorizeAccess([AiAccess::VIEW_COMMERCIAL]);

        $business = Business::findOrFail($businessId);
        $snapshot = $this->commercialInsightUtil->buildSnapshot($businessId, $request->only([
            'history_days',
            'forecast_days',
            'lead_time_days',
            'limit',
        ]));

        return view('ai::admin.commercial', compact('business', 'snapshot'));
    }

    public function updateSettings(Request $request)
    {
        $businessId = (int) session()->get('user.business_id');
        $this->authorizeAccess(array_keys(AiAccess::SETTINGS_FIELDS));

        // Las secciones que el rol no puede editar conservan su valor guardado.
        $user = auth()->user();
        $existingSettings = $this->aiUtil->getSettings($businessId);
        $allowedFields = [];
        foreach (AiAccess::SETTINGS_FIELDS as $permission => $fields) {
            if (AiAccess::can($user, $permission)) {
                $allowedFields = array_merge($allowedFields, $fields);
            }
        }
        foreach (['support_provider', 'vision_provider', 'training_stack', 'dataset_notes'] as $field) {
            if (! in_array($field, $allowedFields, true)) {
                $request->merge([$field => $existingSettings[$field] ?? null]);
            }
        }
        if (! AiAccess::can($user, AiAccess::MANAGE_API_KEYS)) {
            $request->request->remove('openai_api_key');
            $request->request->remove('support_api_key');
            $request->request->remove('vision_api_key');
        }

        $supportEnabled = $request->boolean('support_enabled');
        $visionEnabled = $request->boolean('vision_enabled');
        $trainingStack = (string) $request->input('training_stack');

        $validated = $request->validate([
            'support_provider' => ['required', Rule::in(array_keys($this->aiUtil->providerOptions()))],
            'support_model' => ['nullable', 'string', 'max:120'],
            'support_prompt' => ['nullable', 'string', 'max:5000'],
            'support_scope' => ['nullable', 'string', 'max:5000'],
            'support_handoff_channel' => ['nullable', 'string', 'max:255'],
            'vision_provider' => ['required', Rule::in(array_keys($this->aiUtil->providerOptions()))],
            'vision_model' => ['nullable', 'string', 'max:120'],
            'vision_use_cases' => ['nullable', 'string', 'max:5000'],
            'training_device' => ['nullable', 'string', 'max:50'],
            'training_stack' => ['required', Rule::in(array_keys($this->aiUtil->trainingStackOptions()))],
            'dataset_notes' => ['nullable', Rule::requiredIf($trainingStack === 'python_pytorch_yolo'), 'string', 'max:5000'],
            'openai_api_key' => ['nullable', 'string', 'max:500'],
            'support_api_key' => ['nullable', 'string', 'max:500'],
            'vision_api_key' => ['nullable', 'string', 'max:500'],
        ]);

        // Preserve existing API keys when the user submits a blank field
        $resolveKey = function (string $field) use ($validated, $existingSettings): ?string {
            $submitted = trim((string) ($validated[$field] ?? ''));
            return $submitted !== '' ? $submitted : ($existingSettings[$field] ?? null);
        };

        $apiKeys = [
            'openai_api_key' => $resolveKey('openai_api_key'),
        ];

        $providerKeyField = function (string $provider): ?string {
            return match ($provider) {
                'openai' => 'openai_api_key',
                default  => null,
            };
        };

        $applyProviderKey = function (string $provider, string $field) use (&$apiKeys, $validated, $providerKeyField): void {
            $submitted = trim((string) ($validated[$field] ?? ''));
            $keyField = $providerKeyField($provider);
            if ($submitted !== '' && $keyField !== null) {
                $apiKeys[$keyField] = $submitted;
            }
        };

        $applyProviderKey($validated['support_provider'], 'support_api_key');
        $applyProviderKey($validated['vision_provider'], 'vision_api_key');

        $supportModel = $validated['support_model'] ?? null;
        $visionModel = $validated['vision_model'] ?? null;

        $submittedSettings = [
            'support_enabled' => $supportEnabled,
            'support_provider' => $validated['support_provider'],
            'support_model' => $supportModel,
            'support_prompt' => $validated['support_prompt'] ?? null,
            'support_scope' => $validated['support_scope'] ?? null,
            'support_handoff_channel' => $validated['support_handoff_channel'] ?? null,
            'vision_enabled' => $visionEnabled,
            'vision_provider' => $validated['vision_provider'],
            'vision_model' => $visionModel,
            'vision_use_cases' => $validated['vision_use_cases'] ?? null,
            'training_device' => $validated['training_device'] ?? null,
            'training_stack' => $validated['training_stack'],
            'dataset_notes' => $validated['dataset_notes'] ?? null,
            'openai_api_key' => $apiKeys['openai_api_key'],
        ];

        // persistSettings() reemplaza la fila completa: se parte de lo guardado
        // y solo se sobrescriben los campos de las secciones permitidas.
        $finalSettings = $existingSettings;
        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $submittedSettings)) {
                $finalSettings[$field] = $submittedSettings[$field];
            }
        }
        $this->aiUtil->persistSettings($businessId, $finalSettings);

        return redirect()->route('ai.settings')->with('status', ['success' => 1, 'msg' => __('ai::lang.settings_updated')]);
    }

    public function providerModels(Request $request)
    {
        $businessId = (int) session()->get('user.business_id');
        $this->authorizeAccess([AiAccess::SETTINGS_SUPPORT, AiAccess::SETTINGS_VISION]);

        $validated = $request->validate([
            'provider' => ['required', Rule::in(array_keys($this->aiUtil->providerOptions()))],
            'api_key' => ['nullable', 'string', 'max:500'],
        ]);

        $settings = $this->aiUtil->getSettings($businessId);
        $provider = (string) $validated['provider'];
        $apiKey = trim((string) ($validated['api_key'] ?? '')) ?: $this->storedProviderKey($provider, $settings);

        try {
            $models = $this->fetchOpenAiModels($apiKey);

            return response()->json([
                'status' => 'ok',
                'models' => array_values($models),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'failed',
                'message' => $e->getMessage(),
                'models' => [],
            ], 422);
        }
    }

    public function documents()
    {
        $businessId = (int) session()->get('user.business_id');
        $this->authorizeAccess([AiAccess::VIEW_DOCUMENTS, AiAccess::MANAGE_DOCUMENTS]);

        $documents = AiKnowledgeDocument::forBusiness($businessId)->latest('id')->get();
        $scopeOptions = $this->aiUtil->documentScopeOptions();
        $sourceTypeOptions = $this->aiUtil->documentSourceTypeOptions();
        $statusOptions = [
            'draft' => __('ai::lang.status_draft'),
            'ready' => __('ai::lang.status_ready'),
            'archived' => __('ai::lang.status_archived'),
        ];

        return view('ai::admin.documents', compact('documents', 'scopeOptions', 'sourceTypeOptions', 'statusOptions'));
    }

    public function storeDocument(Request $request)
    {
        $businessId = (int) session()->get('user.business_id');
        $this->authorizeAccess([AiAccess::MANAGE_DOCUMENTS]);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'scope' => ['required', Rule::in(array_keys($this->aiUtil->documentScopeOptions()))],
            'source_type' => ['required', Rule::in(array_keys($this->aiUtil->documentSourceTypeOptions()))],
            'source_reference' => 'nullable|string|max:255',
            'content' => 'nullable|required_without_all:source_reference,uploaded_file|string|max:60000',
            'uploaded_file' => 'nullable|file|max:51200|mimes:txt,md,csv,json,html,htm,pdf',
            'tags' => 'nullable|string|max:500',
            'status' => ['required', Rule::in(['draft', 'ready', 'archived'])],
        ]);

        $documentPayload = [
            'business_id' => $businessId,
            'title' => $validated['title'],
            'scope' => $validated['scope'],
            'source_type' => $validated['source_type'],
            'source_reference' => $validated['source_reference'] ?? null,
            'content' => $validated['content'] ?? null,
            'tags' => $this->aiUtil->trimTagString($validated['tags'] ?? null),
            'status' => $validated['status'],
        ];

        if ($request->hasFile('uploaded_file')) {
            $upload = $this->storeDocumentUpload($businessId, $request->file('uploaded_file'));
            $documentPayload = array_merge($documentPayload, $upload);
            $documentPayload['source_reference'] = $documentPayload['source_reference'] ?: $request->file('uploaded_file')->getClientOriginalName();
            $documentPayload['content'] = $documentPayload['content'] ?: $this->extractDocumentContent($upload['storage_disk'], $upload['file_path'], $request->file('uploaded_file')->getClientOriginalExtension());
        }

        AiKnowledgeDocument::create([
            'business_id' => $documentPayload['business_id'],
            'title' => $documentPayload['title'],
            'scope' => $documentPayload['scope'],
            'source_type' => $documentPayload['source_type'],
            'source_reference' => $documentPayload['source_reference'],
            'storage_disk' => $documentPayload['storage_disk'] ?? null,
            'file_path' => $documentPayload['file_path'] ?? null,
            'mime_type' => $documentPayload['mime_type'] ?? null,
            'file_size' => $documentPayload['file_size'] ?? null,
            'content' => $documentPayload['content'],
            'tags' => $documentPayload['tags'],
            'status' => $documentPayload['status'],
        ]);

        return redirect()->route('ai.documents.index')->with('status', ['success' => 1, 'msg' => __('ai::lang.document_saved')]);
    }

    public function datasets()
    {
        $businessId = (int) session()->get('user.business_id');
        $this->authorizeAccess([AiAccess::VIEW_DATASETS, AiAccess::MANAGE_DATASETS]);

        $datasets = AiVisionDataset::forBusiness($businessId)->latest('id')->get();
        $statusOptions = $this->aiUtil->datasetStatusOptions();

        return view('ai::admin.datasets', compact('datasets', 'statusOptions'));
    }

    public function storeDataset(Request $request)
    {
        $businessId = (int) session()->get('user.business_id');
        $this->authorizeAccess([AiAccess::MANAGE_DATASETS]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'use_case' => 'required|string|max:255',
            'storage_disk' => 'nullable|string|max:50',
            'storage_path' => 'nullable|required_without:dataset_archive|string|max:500',
            'label_format' => 'required|string|max:50',
            'sample_count' => 'nullable|integer|min:0',
            'status' => ['required', Rule::in(array_keys($this->aiUtil->datasetStatusOptions()))],
            'notes' => 'nullable|string|max:5000',
            'dataset_archive' => 'nullable|file|max:262144|mimes:zip',
        ]);

        $datasetPayload = [
            'business_id' => $businessId,
            'name' => $validated['name'],
            'use_case' => $validated['use_case'],
            'storage_disk' => $validated['storage_disk'] ?? 'local',
            'storage_path' => $validated['storage_path'],
            'label_format' => $validated['label_format'],
            'sample_count' => $validated['sample_count'] ?? 0,
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
        ];

        if ($request->hasFile('dataset_archive')) {
            $datasetArchive = $this->storeDatasetArchive($businessId, $validated['name'], $request->file('dataset_archive'));
            $datasetPayload['storage_disk'] = $datasetArchive['archive_disk'];
            $datasetPayload['storage_path'] = $datasetPayload['storage_path'] ?: $datasetArchive['storage_path'];
            $datasetPayload['archive_disk'] = $datasetArchive['archive_disk'];
            $datasetPayload['archive_path'] = $datasetArchive['archive_path'];
            $datasetPayload['archive_name'] = $datasetArchive['archive_name'];
            $datasetPayload['extracted_path'] = $datasetArchive['extracted_path'];

            if (empty($validated['sample_count']) && $datasetArchive['sample_count'] !== null) {
                $datasetPayload['sample_count'] = $datasetArchive['sample_count'];
            }

            if (! empty($datasetArchive['note'])) {
                $datasetPayload['notes'] = trim(($datasetPayload['notes'] ? $datasetPayload['notes'] . PHP_EOL . PHP_EOL : '') . $datasetArchive['note']);
            }
        }

        AiVisionDataset::create($datasetPayload);

        return redirect()->route('ai.datasets.index')->with('status', ['success' => 1, 'msg' => __('ai::lang.dataset_saved')]);
    }

    public function runs()
    {
        $businessId = (int) session()->get('user.business_id');
        $this->authorizeAccess([AiAccess::VIEW_RUNS, AiAccess::MANAGE_RUNS]);

        $runs = AiTrainingRun::forBusiness($businessId)->with('dataset')->latest('id')->get();
        $datasets = AiVisionDataset::forBusiness($businessId)->orderBy('name')->get();
        $statusOptions = $this->aiUtil->runStatusOptions();
        $providerOptions = $this->aiUtil->providerOptions();
        $trainingStackOptions = $this->aiUtil->trainingStackOptions();
        $settings = $this->aiUtil->getSettings($businessId);

        return view('ai::admin.runs', compact('runs', 'datasets', 'statusOptions', 'providerOptions', 'trainingStackOptions', 'settings'));
    }

    public function storeRun(Request $request)
    {
        $businessId = (int) session()->get('user.business_id');
        $this->authorizeAccess([AiAccess::MANAGE_RUNS]);

        $settings = $this->aiUtil->getSettings($businessId);
        $datasetIds = AiVisionDataset::forBusiness($businessId)->pluck('id')->all();
        $selectedStack = (string) $request->input('stack');

        $validated = $request->validate([
            'run_name' => 'required|string|max:255',
            'dataset_id' => ['nullable', Rule::requiredIf($selectedStack === 'python_pytorch_yolo'), Rule::in($datasetIds)],
            'stack' => ['required', Rule::in(array_keys($this->aiUtil->trainingStackOptions()))],
            'provider' => ['required', Rule::in(array_keys($this->aiUtil->providerOptions()))],
            'model' => 'nullable|string|max:120',
            'status' => ['required', Rule::in(array_keys($this->aiUtil->runStatusOptions()))],
            'metrics_summary' => 'nullable|string|max:5000',
            'notes' => 'nullable|string|max:5000',
            'started_at' => 'nullable|date',
            'completed_at' => 'nullable|date|after_or_equal:started_at',
            'epochs' => 'nullable|integer|min:1|max:5000',
            'imgsz' => 'nullable|integer|min:64|max:4096',
            'batch' => 'nullable|integer|min:1|max:1024',
            'device' => 'nullable|string|max:50',
            'auto_dispatch' => 'nullable|boolean',
        ]);

        $dataset = ! empty($validated['dataset_id'])
            ? AiVisionDataset::forBusiness($businessId)->find($validated['dataset_id'])
            : null;

        $trainingParams = [
            'epochs' => (int) ($validated['epochs'] ?? 50),
            'imgsz' => (int) ($validated['imgsz'] ?? 640),
            'batch' => (int) ($validated['batch'] ?? 16),
            'device' => $validated['device'] ?? $settings['training_device'] ?? null,
        ];

        $run = AiTrainingRun::create([
            'business_id' => $businessId,
            'dataset_id' => $validated['dataset_id'] ?? null,
            'run_name' => $validated['run_name'],
            'stack' => $validated['stack'],
            'provider' => $validated['provider'],
            'model' => $validated['model'] ?? null,
            'status' => $validated['status'],
            'training_params' => $trainingParams,
            'metrics_summary' => $validated['metrics_summary'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'started_at' => $validated['started_at'] ?? null,
            'completed_at' => $validated['completed_at'] ?? null,
            'created_by' => auth()->id(),
        ]);

        $statusMessage = __('ai::lang.run_saved');
        if ($request->boolean('auto_dispatch') && $validated['stack'] !== 'openai_only') {
            $dispatchResult = $this->dispatchRuntimeRun($settings, $run, $dataset);
            $statusMessage = $dispatchResult['message'];
        }

        return redirect()->route('ai.runs.index')->with('status', ['success' => 1, 'msg' => $statusMessage]);
    }

    public function syncRun($run)
    {
        $businessId = (int) session()->get('user.business_id');
        $this->authorizeAccess([AiAccess::MANAGE_RUNS]);

        $settings = $this->aiUtil->getSettings($businessId);
        $run = AiTrainingRun::forBusiness($businessId)->with('dataset')->findOrFail($run);

        $result = $this->syncRuntimeRun($settings, $run);

        return redirect()->route('ai.runs.index')->with('status', [
            'success' => $result['success'] ? 1 : 0,
            'msg' => $result['message'],
        ]);
    }

    private function authorizeAccess(array $abilities = [])
    {
        abort_unless(AiAccess::canAny(auth()->user(), $abilities), 403, 'Unauthorized action.');
    }

    private function storeDocumentUpload(int $businessId, $uploadedFile): array
    {
        $storageDisk = 'private';
        $relativePath = $uploadedFile->store("ai/knowledge/{$businessId}", $storageDisk);

        return [
            'storage_disk' => $storageDisk,
            'file_path' => $relativePath,
            'mime_type' => $uploadedFile->getMimeType(),
            'file_size' => $uploadedFile->getSize(),
        ];
    }

    private function extractDocumentContent(string $storageDisk, string $filePath, string $extension): ?string
    {
        $extension = Str::lower($extension);
        if (! in_array($extension, ['txt', 'md', 'csv', 'json', 'html', 'htm'], true)) {
            return null;
        }

        if (! Storage::disk($storageDisk)->exists($filePath)) {
            return null;
        }

        $content = Storage::disk($storageDisk)->get($filePath);
        if (in_array($extension, ['html', 'htm'], true)) {
            $content = trim(strip_tags($content));
        }

        return Str::limit(trim($content), 60000, '');
    }

    private function storeDatasetArchive(int $businessId, string $datasetName, $uploadedFile): array
    {
        $storageDisk = 'private';
        $archiveRelativePath = $uploadedFile->store("ai/datasets/{$businessId}/archives", $storageDisk);
        $archiveAbsolutePath = Storage::disk($storageDisk)->path($archiveRelativePath);
        $slug = Str::slug($datasetName) ?: 'dataset';
        $extractRelativePath = "ai/datasets/{$businessId}/extracted/{$slug}-" . now()->format('YmdHis');
        $extractAbsolutePath = Storage::disk($storageDisk)->path($extractRelativePath);
        $storagePath = $archiveAbsolutePath;
        $sampleCount = null;
        $note = null;

        if (class_exists(ZipArchive::class)) {
            Storage::disk($storageDisk)->makeDirectory($extractRelativePath);
            $zip = new ZipArchive();
            $openResult = $zip->open($archiveAbsolutePath);

            if ($openResult === true) {
                $totalUncompressedBytes = 0;
                $archiveIsSafe = $zip->numFiles <= 10000;

                for ($index = 0; $archiveIsSafe && $index < $zip->numFiles; $index++) {
                    $entry = (string) $zip->getNameIndex($index);
                    $normalized = str_replace('\\', '/', $entry);
                    $segments = array_values(array_filter(explode('/', $normalized), fn ($segment) => $segment !== ''));
                    $stats = $zip->statIndex($index);
                    $totalUncompressedBytes += (int) ($stats['size'] ?? 0);

                    $opsys = 0;
                    $attributes = 0;
                    $zip->getExternalAttributesIndex($index, $opsys, $attributes);
                    $fileType = ($attributes >> 16) & 0170000;

                    if ($normalized === ''
                        || str_starts_with($normalized, '/')
                        || preg_match('/^[A-Za-z]:\//', $normalized)
                        || in_array('..', $segments, true)
                        || str_contains($normalized, "\0")
                        || $fileType === 0120000
                        || $totalUncompressedBytes > 1024 * 1024 * 1024) {
                        $archiveIsSafe = false;
                    }
                }

                if ($archiveIsSafe) {
                    $zip->extractTo($extractAbsolutePath);
                }
                $zip->close();

                if ($archiveIsSafe) {
                    $detectedManifest = $this->findDatasetManifest($extractAbsolutePath);
                    $storagePath = $detectedManifest ?: $extractAbsolutePath;
                    $sampleCount = $this->countDatasetSamples($extractAbsolutePath);
                } else {
                    Storage::disk($storageDisk)->deleteDirectory($extractRelativePath);
                    $note = __('ai::lang.dataset_archive_extract_failed');
                }
            } else {
                $note = __('ai::lang.dataset_archive_extract_failed');
            }
        } else {
            $note = __('ai::lang.dataset_archive_extract_unavailable');
        }

        return [
            'archive_disk' => $storageDisk,
            'archive_path' => $archiveRelativePath,
            'archive_name' => $uploadedFile->getClientOriginalName(),
            'extracted_path' => is_dir($extractAbsolutePath) ? $extractAbsolutePath : null,
            'storage_path' => $storagePath,
            'sample_count' => $sampleCount,
            'note' => $note,
        ];
    }

    private function findDatasetManifest(string $directory): ?string
    {
        if (! is_dir($directory)) {
            return null;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $filename = Str::lower($file->getFilename());
            if (in_array($filename, ['data.yaml', 'data.yml', 'dataset.yaml', 'dataset.yml'], true)) {
                return $file->getPathname();
            }
        }

        return null;
    }

    private function countDatasetSamples(string $directory): int
    {
        if (! is_dir($directory)) {
            return 0;
        }

        $count = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $extension = Str::lower($file->getExtension());
            if (in_array($extension, ['jpg', 'jpeg', 'png', 'bmp', 'webp'], true)) {
                $count++;
            }
        }

        return $count;
    }

    private function dispatchRuntimeRun(array $settings, AiTrainingRun $run, ?AiVisionDataset $dataset): array
    {
        if (empty($settings['runtime_base_url'])) {
            return ['success' => false, 'message' => __('ai::lang.runtime_missing_url')];
        }

        if (! $dataset || empty($dataset->storage_path)) {
            return ['success' => false, 'message' => __('ai::lang.runtime_missing_dataset')];
        }

        try {
            $params = $run->training_params ?? [];
            $response = Http::timeout(20)
                ->acceptJson()
                ->post(rtrim($settings['runtime_base_url'], '/') . '/training/runs', [
                    'run_name' => $run->run_name,
                    'dataset_path' => $dataset->storage_path,
                    'model' => $run->model ?: 'yolo11n.pt',
                    'epochs' => (int) ($params['epochs'] ?? 50),
                    'imgsz' => (int) ($params['imgsz'] ?? 640),
                    'batch' => (int) ($params['batch'] ?? 16),
                    'device' => $params['device'] ?? $settings['training_device'] ?? null,
                    'notes' => $run->notes,
                    'labels_format' => $dataset->label_format ?: 'yolo',
                ]);

            if (! $response->successful()) {
                $run->update([
                    'status' => 'failed',
                    'runtime_last_status' => 'http_error',
                    'runtime_meta' => ['status' => $response->status(), 'body' => $response->json() ?: $response->body()],
                    'runtime_synced_at' => now(),
                ]);

                return ['success' => false, 'message' => __('ai::lang.run_dispatch_failed')];
            }

            $runtimePayload = $response->json();
            $runtimeStatus = (string) data_get($runtimePayload, 'status', 'running');
            $run->update([
                'status' => $this->mapRuntimeStatus($runtimeStatus),
                'runtime_run_id' => data_get($runtimePayload, 'run_id'),
                'runtime_status_url' => rtrim($settings['runtime_base_url'], '/') . '/training/runs/' . data_get($runtimePayload, 'run_id'),
                'runtime_last_status' => $runtimeStatus,
                'runtime_meta' => $runtimePayload,
                'runtime_synced_at' => now(),
                'started_at' => $run->started_at ?: now(),
            ]);

            return ['success' => true, 'message' => __('ai::lang.run_dispatched')];
        } catch (\Throwable $e) {
            $run->update([
                'status' => 'failed',
                'runtime_last_status' => 'connection_failed',
                'runtime_meta' => ['error' => $e->getMessage()],
                'runtime_synced_at' => now(),
            ]);

            return ['success' => false, 'message' => __('ai::lang.run_dispatch_failed') . ': ' . $e->getMessage()];
        }
    }

    private function syncRuntimeRun(array $settings, AiTrainingRun $run): array
    {
        if (empty($settings['runtime_base_url']) || empty($run->runtime_run_id)) {
            return ['success' => false, 'message' => __('ai::lang.runtime_sync_unavailable')];
        }

        try {
            $response = Http::timeout(20)
                ->acceptJson()
                ->get(rtrim($settings['runtime_base_url'], '/') . '/training/runs/' . $run->runtime_run_id);

            if (! $response->successful()) {
                return ['success' => false, 'message' => __('ai::lang.runtime_sync_failed')];
            }

            $payload = $response->json();
            $runtimeStatus = (string) data_get($payload, 'status', 'planned');
            $updates = [
                'status' => $this->mapRuntimeStatus($runtimeStatus),
                'runtime_last_status' => $runtimeStatus,
                'runtime_meta' => $payload,
                'runtime_synced_at' => now(),
                'metrics_summary' => $run->metrics_summary ?: data_get($payload, 'message'),
            ];

            if (! empty($payload['started_at']) && empty($run->started_at)) {
                $updates['started_at'] = Carbon::parse($payload['started_at']);
            }

            if (! empty($payload['completed_at'])) {
                $updates['completed_at'] = Carbon::parse($payload['completed_at']);
            }

            $run->update($updates);

            return ['success' => true, 'message' => __('ai::lang.runtime_sync_success')];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => __('ai::lang.runtime_sync_failed') . ': ' . $e->getMessage()];
        }
    }

    private function storedProviderKey(string $provider, array $settings): string
    {
        return match ($provider) {
            'openai' => trim((string) ($settings['openai_api_key'] ?? config('services.openai.api_key', ''))),
            default  => '',
        };
    }

    private function fetchOpenAiModels(string $apiKey): array
    {
        if ($apiKey === '') {
            throw new \RuntimeException('Falta la API key de OpenAI.');
        }

        $baseUrl = rtrim((string) config('services.openai.base_url', 'https://api.openai.com/v1'), '/');
        $response = Http::timeout(25)->withToken($apiKey)->acceptJson()->get($baseUrl . '/models');

        if (! $response->successful()) {
            throw new \RuntimeException($this->extractProviderError($response, 'OpenAI no acepto la conexion.'));
        }

        return collect((array) data_get($response->json(), 'data', []))
            ->pluck('id')
            ->filter()
            ->sort()
            ->values()
            ->all();
    }

    private function extractProviderError($response, string $fallback): string
    {
        $payload = $response->json();
        $message = trim((string) data_get($payload, 'error.message', data_get($payload, 'message', '')));

        return $message !== '' ? $message : (trim((string) $response->body()) ?: $fallback);
    }

    private function mapRuntimeStatus(string $runtimeStatus): string
    {
        return match ($runtimeStatus) {
            'running', 'queued' => 'running',
            'completed', 'success' => 'completed',
            'failed', 'unknown' => 'failed',
            'cancelled' => 'cancelled',
            default => 'planned',
        };
    }
}
