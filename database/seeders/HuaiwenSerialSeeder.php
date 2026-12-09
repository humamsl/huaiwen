<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\SerialNumber;
use App\Models\WarrantyRecord;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * SAMPLE serial numbers for the Huaiwen catalog (HuaiwenProductSeeder), to try the
 * Warranty Check page. They are NOT real customer units – delete them in
 * Admin → Serial Numbers (search "HWS") before going live, or skip this seeder.
 *
 *   php artisan db:seed --class=HuaiwenSerialSeeder --force
 */
class HuaiwenSerialSeeder extends Seeder
{
    public const NOTE = 'SAMPLE – contoh data untuk uji Warranty Check, hapus sebelum go-live.';

    public function run(): void
    {
        $products = Product::pluck('id', 'model_number');
        if ($products->isEmpty() || ! $products->has('HW-AIO-C24')) {
            $this->call(HuaiwenProductSeeder::class);
            $products = Product::pluck('id', 'model_number');
        }

        $today = CarbonImmutable::today();

        // [serial, model, warranty start, months] – mix of Active / Expired / Pending
        $serials = [
            ['HWS-AC24-2026-0001', 'HW-AIO-C24', $today->subMonths(3), 12],                  // active
            ['HWS-AC24-2025-0002', 'HW-AIO-C24', $today->subMonths(14), 12],                 // expired
            ['HWS-AI5-2026-0001', 'HW-AIO-I5', $today->subMonths(6), 12],                    // active
            ['HWS-AI5-2026-0002', 'HW-AIO-I5', $today->subMonths(11)->subDays(20), 12],     // active – expiring soon
            ['HWS-APRO-2026-0001', 'HW-AIO-PRO', $today->subMonths(2), 24],                  // active
            ['HWS-APRO-2027-0002', 'HW-AIO-PRO', $today->addDays(10), 24],                   // pending
            ['HWS-AUPS-2026-0001', 'HW-AIO-UPS', $today->subMonths(1), 12],                  // active
            ['HWS-MINI-2026-0001', 'HW-MINI-PC', $today->subMonths(9), 36],                  // active
            ['HWS-MINI-2022-0002', 'HW-MINI-PC', $today->subYears(4), 36],                   // expired
            ['HWS-X99-2026-0001', 'HW-GMG-X99', $today->subMonths(4), 36],                   // active
            ['HWS-X99-2027-0002', 'HW-GMG-X99', $today->addMonth(), 36],                     // pending
        ];

        foreach ($serials as [$sn, $model, $start, $months]) {
            $serial = SerialNumber::updateOrCreate(['serial_number' => $sn], [
                'product_id' => $products[$model],
                'customer_name' => null,
                'purchase_date' => $start->isFuture() ? $today : $start,
                'notes' => self::NOTE,
            ]);

            WarrantyRecord::updateOrCreate(['serial_number_id' => $serial->id], [
                'start_date' => $start,
                'duration_months' => $months,
                'end_date' => WarrantyRecord::calculateEndDate($start, $months),
                'coverage' => 'Standard Warranty – Parts & Labour',
            ]);
        }

        $this->command?->info(count($serials).' sample serial numbers seeded (prefix HWS-).');
    }
}
