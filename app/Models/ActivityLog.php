<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'action', 'subject_type', 'subject_id', 'description', 'properties', 'ip_address', 'user_agent',
    ];

    protected function casts(): array
    {
        return ['properties' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public static function record(string $action, string $description, ?Model $subject = null, ?array $properties = null): self
    {
        $request = request();

        return static::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => str($description)->limit(490)->toString(),
            'properties' => $properties,
            'ip_address' => $request?->ip(),
            'user_agent' => str((string) $request?->userAgent())->limit(490)->toString() ?: null,
        ]);
    }

    public function actionColor(): string
    {
        return match ($this->action) {
            'created', 'imported' => 'bg-emerald-50 text-emerald-700',
            'updated', 'settings' => 'bg-blue-50 text-blue-700',
            'deleted' => 'bg-rose-50 text-rose-700',
            'login', 'logout' => 'bg-slate-100 text-slate-700',
            'login_failed' => 'bg-amber-50 text-amber-700',
            'exported' => 'bg-indigo-50 text-indigo-700',
            default => 'bg-slate-100 text-slate-700',
        };
    }
}
