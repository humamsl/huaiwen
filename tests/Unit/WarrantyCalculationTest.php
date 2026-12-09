<?php

namespace Tests\Unit;

use App\Enums\WarrantyStatus;
use App\Models\WarrantyRecord;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WarrantyCalculationTest extends TestCase
{
    private function record(string $start, int $months): WarrantyRecord
    {
        return new WarrantyRecord([
            'start_date' => $start,
            'duration_months' => $months,
            'end_date' => WarrantyRecord::calculateEndDate($start, $months),
        ]);
    }

    public function test_end_date_is_start_plus_duration(): void
    {
        $this->assertSame('2028-01-01', WarrantyRecord::calculateEndDate('2026-01-01', 24)->toDateString());
        $this->assertSame('2027-06-15', WarrantyRecord::calculateEndDate('2026-06-15', 12)->toDateString());
    }

    public function test_end_date_does_not_overflow_short_months(): void
    {
        $this->assertSame('2026-02-28', WarrantyRecord::calculateEndDate('2026-01-31', 1)->toDateString());
        $this->assertSame('2028-02-29', WarrantyRecord::calculateEndDate('2027-02-28', 12)->addDay()->toDateString());
    }

    #[DataProvider('statusCases')]
    public function test_status_is_derived_from_dates(string $today, WarrantyStatus $expected): void
    {
        $record = $this->record('2026-01-01', 24); // ends 2028-01-01

        $this->assertSame($expected, $record->status(CarbonImmutable::parse($today)));
    }

    public static function statusCases(): array
    {
        return [
            'day before start → pending' => ['2025-12-31', WarrantyStatus::Pending],
            'start day → active' => ['2026-01-01', WarrantyStatus::Active],
            'middle → active' => ['2026-12-09', WarrantyStatus::Active],
            'end day (inclusive) → active' => ['2028-01-01', WarrantyStatus::Active],
            'day after end → expired' => ['2028-01-02', WarrantyStatus::Expired],
        ];
    }

    public function test_remaining_days(): void
    {
        $record = $this->record('2026-01-01', 24);

        $this->assertSame(388, $record->remainingDays(CarbonImmutable::parse('2026-12-09')));
        $this->assertSame(0, $record->remainingDays(CarbonImmutable::parse('2028-01-01')));
        $this->assertSame(0, $record->remainingDays(CarbonImmutable::parse('2029-01-01')));
        // Pending warranty: full length remains
        $this->assertSame(730, $record->remainingDays(CarbonImmutable::parse('2025-06-01')));
    }

    public function test_progress_percent(): void
    {
        $record = $this->record('2026-01-01', 24);

        $this->assertSame(0, $record->progressPercent(CarbonImmutable::parse('2025-01-01')));
        $this->assertSame(100, $record->progressPercent(CarbonImmutable::parse('2030-01-01')));
        $this->assertSame(50, $record->progressPercent(CarbonImmutable::parse('2027-01-01')));
    }
}
