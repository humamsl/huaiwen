<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\SerialNumber;
use App\Models\WarrantyRecord;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use InvalidArgumentException;

/**
 * Huaiwen serial numbers, written in the same format as the box label.
 *
 *   php artisan db:seed --class=HuaiwenSerialSeeder --force
 *
 * To add a unit: copy one line in units() and fill it in from the box label.
 * For many units at once use Admin → Import / Export (Excel/CSV) instead.
 *
 * Safe to run more than once: serials are matched on serial number and updated.
 */
class HuaiwenSerialSeeder extends Seeder
{
    /**
     * One entry per unit (box label).
     * Serial format on the label: MODEL + YYMMDD + sequence, e.g. MA008 · 260731 · 022.
     *
     * @return list<array{serial_number: string, model_number: string, manufactured_date: string, warranty_start: string, warranty_months: int}>
     */
    public function units(): array
    {
        return [
            // ── Contoh dari label kemasan ───────────────────────────────────
            // Serial No: MA008260731022 · Model Number: MA008 · Manufactured Date: July 2026
            [
                'serial_number' => 'MA008260731022',
                'model_number' => 'MA008',
                'manufactured_date' => 'July 2026',
                'warranty_start' => '2026-07-31',   // sesuaikan dengan tanggal pembelian / aktivasi garansi
                'warranty_months' => 12,
            ],

            // ── Unit berikutnya: salin blok di atas lalu isi dari labelnya ──
        ];
    }

    public function run(): void
    {
        $products = Product::pluck('id', 'model_number');
        $missing = collect($this->units())->pluck('model_number')->unique()->diff($products->keys());
        if ($missing->isNotEmpty()) {
            $this->call(HuaiwenProductSeeder::class);
            $products = Product::pluck('id', 'model_number');
        }

        foreach ($this->units() as $unit) {
            $productId = $products[$unit['model_number']]
                ?? throw new InvalidArgumentException("Model {$unit['model_number']} not found – add it to HuaiwenProductSeeder first.");
            $start = CarbonImmutable::parse($unit['warranty_start']);

            $serial = SerialNumber::updateOrCreate(['serial_number' => SerialNumber::normalize($unit['serial_number'])], [
                'product_id' => $productId,
                'notes' => "Manufactured Date: {$unit['manufactured_date']}",
            ]);

            WarrantyRecord::updateOrCreate(['serial_number_id' => $serial->id], [
                'start_date' => $start,
                'duration_months' => $unit['warranty_months'],
                'end_date' => WarrantyRecord::calculateEndDate($start, $unit['warranty_months']),
                'coverage' => 'Standard Warranty – Parts & Labour',
            ]);
        }

        $this->command?->info(count($this->units()).' serial number(s) seeded.');
    }
}
