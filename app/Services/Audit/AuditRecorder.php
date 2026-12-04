<?php

namespace App\Services\Audit;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

/**
 * Auditoría automática: registra quién, cuándo y qué cambió en los modelos
 * importantes (log_name "audit"), además de los registros manuales existentes.
 *
 * - Solo guarda cambios confirmados: si la transacción de BD se revierte, no se registra.
 * - Al final de la petición agrupa los cambios por registro (varios guardados del
 *   mismo registro = una sola línea) y omite los registros que ya tienen un log
 *   manual en esa misma petición, para no duplicar.
 */
class AuditRecorder
{
    public const LOG_NAME = 'audit';

    /** Campos que nunca se guardan ni se comparan. */
    private const IGNORED = [
        'password', 'remember_token', 'api_token', 'card_security', 'card_number',
        'created_at', 'updated_at', 'deleted_at', 'ecom_settings_cache',
    ];

    private const MAX_FIELDS = 40;

    private const MAX_LENGTH = 300;

    /** @var array<string, array> Cambios pendientes por registro (clase#id). */
    private array $pending = [];

    /** @var array<string, true> Registros con log manual en esta petición. */
    private array $manual = [];

    private bool $flushing = false;

    public function record(Model $model, string $event): void
    {
        if (! config('activitylog.enabled', true)) {
            return;
        }

        $entry = [
            'event' => $event,
            'subject_type' => $model->getMorphClass(),
            'subject_id' => $model->getKey(),
            'label' => $this->label($model),
            'business_id' => $this->businessId($model),
            'changes' => $this->changes($model, $event),
            'causer' => Auth::guard('web')->user(),
            'customer' => $this->customerName(),
            'context' => $this->context(),
            'at' => Carbon::now(),
        ];

        if ($event === 'updated' && empty($entry['changes'])) {
            return; // Solo cambiaron marcas de tiempo.
        }

        // Solo cuando la transacción de BD se confirma (inmediato si no hay transacción).
        $model->getConnection()->afterCommit(fn () => $this->push($entry));
    }

    /** Marca registros que ya tienen un log manual (activityLog) en esta petición. */
    public function markManual(Activity $activity): void
    {
        if (! $this->flushing && $activity->log_name !== self::LOG_NAME && $activity->subject_type && $activity->subject_id) {
            $key = $activity->subject_type.'#'.$activity->subject_id;
            $activity->getConnection()->afterCommit(function () use ($key) {
                $this->manual[$key] = true;
            });
        }
    }

    public function flush(): void
    {
        if (empty($this->pending)) {
            $this->manual = [];

            return;
        }

        $this->flushing = true;
        $pending = $this->pending;
        $this->pending = [];

        try {
            foreach ($pending as $key => $entry) {
                if (isset($this->manual[$key]) && $entry['event'] !== 'deleted') {
                    continue;
                }
                try {
                    $this->write($entry);
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        } finally {
            $this->manual = [];
            $this->flushing = false;
        }
    }

    private function push(array $entry): void
    {
        $key = $entry['subject_type'].'#'.$entry['subject_id'];

        if (! isset($this->pending[$key])) {
            $this->pending[$key] = $entry;

            return;
        }

        // Varios guardados del mismo registro en la misma petición → una sola línea.
        $current = &$this->pending[$key];
        if ($entry['event'] === 'deleted') {
            $current['event'] = $current['event'] === 'created' ? 'created_deleted' : 'deleted';
            $current['changes'] = $entry['changes'];
        } elseif ($current['event'] === 'created') {
            foreach ($entry['changes']['attributes'] ?? [] as $field => $value) {
                $current['changes']['attributes'][$field] = $value;
            }
        } else {
            foreach ($entry['changes']['attributes'] ?? [] as $field => $value) {
                if (! array_key_exists($field, $current['changes']['old'] ?? [])) {
                    $current['changes']['old'][$field] = $entry['changes']['old'][$field] ?? null;
                }
                $current['changes']['attributes'][$field] = $value;
            }
        }
        $current['label'] = $entry['label'] ?: $current['label'];
    }

    private function write(array $entry): void
    {
        if ($entry['event'] === 'created_deleted') {
            return; // Creado y borrado en la misma petición: sin efecto.
        }

        $properties = array_filter([
            'attributes' => $entry['changes']['attributes'] ?? null,
            'old' => $entry['changes']['old'] ?? null,
            'label' => $entry['label'],
            'customer' => $entry['customer'],
        ]) + $entry['context'];

        $logger = activity(self::LOG_NAME)
            ->performedOn($this->subjectStub($entry))
            ->event($entry['event'])
            ->withProperties($properties)
            ->tap(function (Activity $activity) use ($entry) {
                $activity->business_id = $entry['business_id'];
                $activity->created_at = $entry['at']->copy()
                    ->setTimezone($this->businessTimezone($entry['business_id']))
                    ->format('Y-m-d H:i:s');
                $activity->updated_at = $activity->created_at;
            });

        $entry['causer'] ? $logger->causedBy($entry['causer']) : $logger->causedByAnonymous();

        $logger->log($entry['event']);
    }

    /** Sujeto mínimo (sirve también para registros ya borrados). */
    private function subjectStub(array $entry): Model
    {
        $class = \Illuminate\Database\Eloquent\Relations\Relation::getMorphedModel($entry['subject_type']) ?? $entry['subject_type'];
        $stub = new $class;
        $stub->setAttribute($stub->getKeyName(), $entry['subject_id']);
        $stub->exists = true;

        return $stub;
    }

    private function changes(Model $model, string $event): array
    {
        if ($event === 'updated') {
            $new = [];
            $old = [];
            foreach ($model->getChanges() as $field => $value) {
                if ($this->ignored($field)) {
                    continue;
                }
                $new[$field] = $this->clean($value);
                $old[$field] = $this->clean($model->getOriginal($field));
            }

            return $new ? ['attributes' => $new, 'old' => $old] : [];
        }

        // created / deleted: foto de los campos con valor.
        $snapshot = [];
        foreach ($model->getAttributes() as $field => $value) {
            if ($this->ignored($field) || $value === null || $value === '') {
                continue;
            }
            $snapshot[$field] = $this->clean($value);
            if (count($snapshot) >= self::MAX_FIELDS) {
                break;
            }
        }

        return $event === 'deleted' ? ['old' => $snapshot] : ['attributes' => $snapshot];
    }

    private function ignored(string $field): bool
    {
        return in_array($field, self::IGNORED, true)
            || Str::contains($field, ['secret', 'token', 'password']);
    }

    private function clean($value)
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }
        if (is_array($value) || is_object($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        if (is_string($value) && mb_strlen($value) > self::MAX_LENGTH) {
            return mb_substr($value, 0, self::MAX_LENGTH).'…';
        }

        return $value;
    }

    private function label(Model $model): ?string
    {
        foreach (['invoice_no', 'ref_no', 'order_number', 'name', 'username', 'sub_sku', 'sku', 'transaction_no', 'actual_name', 'contact_id'] as $field) {
            $value = $model->getAttribute($field);
            if (is_scalar($value) && $value !== '') {
                return Str::limit((string) $value, 120, '');
            }
        }

        return null;
    }

    private function businessId(Model $model): ?int
    {
        $id = $model->getAttribute('business_id');
        if ($id) {
            return (int) $id;
        }
        if ($model instanceof \App\Models\Business) {
            return (int) $model->getKey();
        }
        if (session()->has('user.business_id')) {
            return (int) session('user.business_id');
        }
        if (session()->has('business.id')) {
            return (int) session('business.id');
        }

        return null;
    }

    private function businessTimezone(?int $businessId): string
    {
        static $cache = [];
        if (! $businessId) {
            return config('app.timezone');
        }

        return $cache[$businessId] ??= (\App\Models\Business::whereKey($businessId)->value('time_zone') ?: config('app.timezone'));
    }

    private function customerName(): ?string
    {
        try {
            $customer = Auth::guard('customer')->user();
        } catch (\Throwable $e) {
            return null;
        }

        return $customer ? 'Cliente web: '.($customer->name ?? ('#'.$customer->getKey())) : null;
    }

    private function context(): array
    {
        if (app()->runningInConsole()) {
            return ['source' => 'console'];
        }

        $request = request();

        return array_filter([
            'ip' => $request->ip(),
            'url' => Str::limit($request->method().' '.$request->path(), 200, ''),
            'user_agent' => Str::limit((string) $request->userAgent(), 200, ''),
        ]);
    }
}
