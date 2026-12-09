<?php

namespace App\Models;

use App\Enums\WarrantyStatus;
use App\Models\Concerns\LogsActivity;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Warranty status is NEVER stored — it is always derived from the dates
 * compared with "today" (application timezone).
 */
class WarrantyRecord extends Model
{
    use LogsActivity;

    protected $fillable = ['serial_number_id', 'start_date', 'duration_months', 'end_date', 'coverage'];

    protected function casts(): array
    {
        return [
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'duration_months' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // End date is always derived from start date + duration.
        static::saving(function (self $record) {
            if ($record->start_date && $record->duration_months) {
                $record->end_date = static::calculateEndDate($record->start_date, (int) $record->duration_months);
            }
        });
    }

    public static function calculateEndDate(CarbonInterface|string $start, int $months): CarbonImmutable
    {
        return CarbonImmutable::parse($start)->startOfDay()->addMonthsNoOverflow($months);
    }

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::today();
    }

    public function serialNumber(): BelongsTo
    {
        return $this->belongsTo(SerialNumber::class);
    }

    public function status(?CarbonInterface $today = null): WarrantyStatus
    {
        $today = CarbonImmutable::parse($today ?? static::today())->startOfDay();

        return match (true) {
            $today->lt($this->start_date) => WarrantyStatus::Pending,
            $today->gt($this->end_date) => WarrantyStatus::Expired,
            default => WarrantyStatus::Active,
        };
    }

    /** Remaining days of coverage (0 when expired, full length when pending). */
    public function remainingDays(?CarbonInterface $today = null): int
    {
        $today = CarbonImmutable::parse($today ?? static::today())->startOfDay();

        return match ($this->status($today)) {
            WarrantyStatus::Expired => 0,
            WarrantyStatus::Pending => (int) $this->start_date->diffInDays($this->end_date),
            default => (int) $today->diffInDays($this->end_date),
        };
    }

    public function daysUntilStart(?CarbonInterface $today = null): int
    {
        $today = CarbonImmutable::parse($today ?? static::today())->startOfDay();

        return max(0, (int) $today->diffInDays($this->start_date, false));
    }

    /** Percentage (0–100) of the warranty period already consumed. */
    public function progressPercent(?CarbonInterface $today = null): int
    {
        $today = CarbonImmutable::parse($today ?? static::today())->startOfDay();
        $total = max(1, $this->start_date->diffInDays($this->end_date));

        return match ($this->status($today)) {
            WarrantyStatus::Pending => 0,
            WarrantyStatus::Expired => 100,
            default => (int) min(100, round($this->start_date->diffInDays($today) / $total * 100)),
        };
    }

    public function durationLabel(): string
    {
        return Product::formatMonths($this->duration_months);
    }

    public function remainingLabel(?CarbonInterface $today = null): string
    {
        $days = $this->remainingDays($today);

        return match ($this->status($today)) {
            WarrantyStatus::Expired => 'Warranty ended',
            default => number_format($days).' '.str('Day')->plural($days),
        };
    }

    // ------------------------------------------------- Date-based status scopes

    public function scopeActive(Builder $query): Builder
    {
        $today = static::today()->toDateString();

        return $query->whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today);
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereDate('end_date', '<', static::today()->toDateString());
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->whereDate('start_date', '>', static::today()->toDateString());
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return match ($status) {
            WarrantyStatus::Active->value => $query->active(),
            WarrantyStatus::Expired->value => $query->expired(),
            WarrantyStatus::Pending->value => $query->pending(),
            default => $query,
        };
    }

    public function activityName(): string
    {
        return 'warranty #'.$this->serial_number_id;
    }
}
