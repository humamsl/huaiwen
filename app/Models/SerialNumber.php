<?php

namespace App\Models;

use App\Enums\WarrantyStatus;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SerialNumber extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = ['serial_number', 'product_id', 'customer_name', 'purchase_date', 'notes', 'created_by'];

    /** Internal / private fields that must never be exposed publicly. */
    protected $hidden = ['customer_name', 'notes', 'created_by', 'purchase_date'];

    protected function casts(): array
    {
        return ['purchase_date' => 'date'];
    }

    /** Normalise a serial number: trim, remove inner whitespace, uppercase. */
    public static function normalize(?string $value): string
    {
        return strtoupper(preg_replace('/\s+/', '', trim((string) $value)));
    }

    protected function setSerialNumberAttribute(?string $value): void
    {
        $this->attributes['serial_number'] = static::normalize($value);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function warranty(): HasOne
    {
        return $this->hasOne(WarrantyRecord::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function warrantyStatus(): WarrantyStatus
    {
        return $this->warranty?->status() ?? WarrantyStatus::Invalid;
    }

    /** Exact (normalised) lookup — never partial, so other SNs cannot be enumerated. */
    public function scopeExact(Builder $query, string $serial): Builder
    {
        return $query->where('serial_number', static::normalize($serial));
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';

        return $query->where(fn (Builder $q) => $q
            ->where('serial_number', 'like', $like)
            ->orWhere('customer_name', 'like', $like)
            ->orWhereHas('product', fn (Builder $p) => $p->where('name', 'like', $like)->orWhere('model_number', 'like', $like)));
    }

    public function scopeWithWarrantyStatus(Builder $query, ?string $status): Builder
    {
        return match ($status) {
            WarrantyStatus::Active->value => $query->whereHas('warranty', fn ($w) => $w->active()),
            WarrantyStatus::Expired->value => $query->whereHas('warranty', fn ($w) => $w->expired()),
            WarrantyStatus::Pending->value => $query->whereHas('warranty', fn ($w) => $w->pending()),
            default => $query,
        };
    }

    public function activityName(): string
    {
        return $this->serial_number;
    }
}
