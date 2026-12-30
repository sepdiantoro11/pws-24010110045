<?php

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

class AuditObserver
{
    /** @var list<string> */
    private const EXCLUDED = [
        'id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    public function created(Model $model): void
    {
        $changes = [];

        foreach ($this->filteredAttributes($model) as $column => $value) {
            $changes[$column] = [
                'old' => null,
                'new' => $value,
            ];
        }

        $this->writeLog($model, 'created', $changes);
    }

    public function updated(Model $model): void
    {
        $changes = [];

        foreach (Arr::except($model->getChanges(), self::EXCLUDED) as $column => $newValue) {
            $changes[$column] = [
                'old' => $model->getOriginal($column),
                'new' => $newValue,
            ];
        }

        if ($changes === []) {
            return;
        }

        $this->writeLog($model, 'updated', $changes);
    }

    public function deleted(Model $model): void
    {
        $changes = [];

        foreach ($this->filteredAttributes($model) as $column => $value) {
            $changes[$column] = [
                'old' => $value,
                'new' => null,
            ];
        }

        $this->writeLog($model, 'deleted', $changes);
    }

    public function restored(Model $model): void
    {
        $changes = [];

        foreach ($this->filteredAttributes($model) as $column => $value) {
            $changes[$column] = [
                'old' => null,
                'new' => $value,
            ];
        }

        $this->writeLog($model, 'restored', $changes);
    }

    /**
     * @return array<string, mixed>
     */
    private function filteredAttributes(Model $model): array
    {
        return Arr::except($model->getAttributes(), self::EXCLUDED);
    }

    /**
     * @param  array<string, array{old: mixed, new: mixed}>  $changes
     */
    private function writeLog(Model $model, string $action, array $changes): void
    {
        $entity = strtolower(class_basename($model));

        Log::channel('audit')->info("{$entity}.{$action}", [
            'user_id' => rescue(fn () => auth('api')->id(), null, false),
            'id' => $model->getKey(),
            'changes' => $changes,
        ]);
    }
}
