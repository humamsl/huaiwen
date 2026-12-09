<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Automatically records create / update / delete events of a model
 * performed by an authenticated administrator.
 */
trait LogsActivity
{
    /** Attributes never written to the activity log. */
    protected static array $activityHidden = ['password', 'remember_token', 'updated_at', 'created_at'];

    public static function bootLogsActivity(): void
    {
        static::created(fn (Model $model) => static::writeActivity($model, 'created'));
        static::updated(fn (Model $model) => static::writeActivity($model, 'updated'));
        static::deleted(fn (Model $model) => static::writeActivity($model, 'deleted'));
    }

    protected static function writeActivity(Model $model, string $event): void
    {
        if (! auth()->check()) {
            return;
        }

        $properties = match ($event) {
            'updated' => collect($model->getChanges())->except(static::$activityHidden)
                ->map(fn ($new, $key) => ['old' => $model->getOriginal($key), 'new' => $new])->all(),
            default => null,
        };

        if ($event === 'updated' && empty($properties)) {
            return;
        }

        ActivityLog::record(
            action: $event,
            description: sprintf('%s %s "%s"', ucfirst($event), $model->activityLabel(), $model->activityName()),
            subject: $model,
            properties: $properties ?: null,
        );
    }

    public function activityLabel(): string
    {
        return str(class_basename($this))->snake(' ')->toString();
    }

    public function activityName(): string
    {
        return (string) ($this->name ?? $this->getKey());
    }
}
