<?php

namespace Database\Seeders;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SerialNumber;
use App\Models\SpecificationAttribute;
use App\Models\WarrantyRecord;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * DUMMY / DEMO DATA for testing only. Product names are suffixed with "(Demo)"
 * and descriptions state clearly that they are not official product information.
 */
class DemoDataSeeder extends Seeder
{
    public const NOTICE = 'Demo data for testing purposes only – not official Huaiwen PC product information.';

    public function run(): void
    {
        $desktop = ProductCategory::where('slug', 'desktop-pc')->firstOrFail();
        $aio = ProductCategory::where('slug', 'all-in-one-pc')->firstOrFail();
        $attributes = SpecificationAttribute::pluck('id', 'name');

        $products = [
            [$desktop, 'Huaiwen Desktop PC Vertex D3 (Demo)', 'HW-PC-001', true, 24,
                'Compact business desktop for everyday office productivity.',
                ['Processor' => 'Intel Core i5-12400 (6 cores, up to 4.4 GHz)', 'Memory (RAM)' => '16GB DDR4 3200MHz', 'Storage' => '512GB NVMe SSD',
                    'Graphics' => 'Intel UHD Graphics 730', 'Operating System' => 'Windows 11 Pro', 'Connectivity' => 'Gigabit LAN, Wi-Fi 6, Bluetooth 5.2',
                    'Power Supply' => '300W 80+ Bronze', 'Ports' => '4× USB 3.2, 4× USB 2.0, HDMI, DisplayPort, VGA'],
                ['Tool-less chassis for quick upgrades', 'Quiet thermal design for office environments', 'TPM 2.0 for business-grade security']],
            [$desktop, 'Huaiwen Desktop PC Vertex D5 Pro (Demo)', 'HW-PC-002', true, 36,
                'Performance tower for multitasking, analytics and content creation.',
                ['Processor' => 'Intel Core i7-13700 (16 cores, up to 5.2 GHz)', 'Memory (RAM)' => '32GB DDR5 4800MHz', 'Storage' => '1TB NVMe SSD + 2TB HDD',
                    'Graphics' => 'NVIDIA GeForce RTX 4060 8GB', 'Operating System' => 'Windows 11 Pro', 'Connectivity' => '2.5G LAN, Wi-Fi 6E, Bluetooth 5.3',
                    'Power Supply' => '650W 80+ Gold', 'Ports' => '6× USB 3.2, 1× USB-C, HDMI, 3× DisplayPort'],
                ['Dedicated graphics for creative workloads', 'Dual-storage configuration', 'High-airflow front panel with dust filter']],
            [$desktop, 'Huaiwen Desktop PC Nexa Mini M2 (Demo)', 'HW-PC-003', false, 24,
                'Ultra-compact mini desktop that mounts behind a monitor.',
                ['Processor' => 'Intel Core i3-1215U', 'Memory (RAM)' => '8GB DDR4 3200MHz', 'Storage' => '256GB NVMe SSD',
                    'Graphics' => 'Intel UHD Graphics', 'Operating System' => 'Windows 11 Home', 'Connectivity' => 'Gigabit LAN, Wi-Fi 6, Bluetooth 5.2',
                    'Power Supply' => '65W external adapter', 'Dimensions' => '130 × 130 × 48 mm'],
                ['VESA-mountable 1-litre chassis', 'Energy-efficient processor', 'Ideal for kiosks and front desks']],
            [$aio, 'Huaiwen All-in-One PC Lumina A24 (Demo)', 'HW-AIO-001', true, 24,
                '23.8-inch all-in-one PC with slim bezels for modern workspaces.',
                ['Processor' => 'Intel Core i5-1235U', 'Memory (RAM)' => '16GB DDR4 3200MHz', 'Storage' => '512GB NVMe SSD',
                    'Graphics' => 'Intel Iris Xe Graphics', 'Display' => '23.8" FHD IPS (1920×1080), anti-glare', 'Operating System' => 'Windows 11 Pro',
                    'Connectivity' => 'Wi-Fi 6, Bluetooth 5.2, Gigabit LAN', 'Power Supply' => '90W adapter', 'Camera' => '5MP webcam with privacy shutter'],
                ['Three-side borderless display', 'Pop-up privacy camera', 'Wireless keyboard and mouse included']],
            [$aio, 'Huaiwen All-in-One PC Lumina A27 Pro (Demo)', 'HW-AIO-002', true, 36,
                '27-inch QHD all-in-one PC for creative and executive use.',
                ['Processor' => 'Intel Core i7-1360P', 'Memory (RAM)' => '32GB DDR5', 'Storage' => '1TB NVMe SSD',
                    'Graphics' => 'Intel Iris Xe Graphics', 'Display' => '27" QHD IPS (2560×1440), 99% sRGB', 'Operating System' => 'Windows 11 Pro',
                    'Connectivity' => 'Wi-Fi 6E, Bluetooth 5.3, 2.5G LAN', 'Power Supply' => '120W adapter', 'Audio' => '2× 5W stereo speakers'],
                ['Colour-accurate QHD panel', 'Height-adjustable stand', 'USB-C with display input']],
            [$aio, 'Huaiwen All-in-One PC Lumina A22 (Demo)', 'HW-AIO-003', false, 12,
                '21.5-inch all-in-one PC for classrooms and front offices.',
                ['Processor' => 'Intel Core i3-1215U', 'Memory (RAM)' => '8GB DDR4', 'Storage' => '256GB NVMe SSD',
                    'Graphics' => 'Intel UHD Graphics', 'Display' => '21.5" FHD (1920×1080)', 'Operating System' => 'Windows 11 Home',
                    'Connectivity' => 'Wi-Fi 5, Bluetooth 5.0, Gigabit LAN', 'Power Supply' => '65W adapter'],
                ['Space-saving footprint', 'Easy-clean surfaces', 'Energy-efficient operation']],
        ];

        $models = [];
        foreach ($products as $i => [$category, $name, $model, $featured, $months, $short, $specs, $features]) {
            $product = Product::updateOrCreate(['model_number' => $model], [
                'category_id' => $category->id,
                'name' => $name,
                'slug' => str($name)->replace('(Demo)', '')->slug()->toString(),
                'short_description' => $short,
                'description' => $short."\n\n".'Designed by Huaiwen PC for dependable day-to-day performance, this system is validated for stability and backed by a warranty that can be verified online using its serial number.'."\n\n".self::NOTICE,
                'features' => $features,
                'image_alt' => str($name)->replace(' (Demo)', '')->toString().' – '.$category->name,
                'warranty_info' => "{$months}-month standard warranty covering manufacturing defects in parts and workmanship under normal use. Warranty is linked to the unit serial number and can be verified on the Warranty Check page.",
                'default_warranty_months' => $months,
                'status' => ProductStatus::Published,
                'is_featured' => $featured,
                'sort_order' => $i + 1,
                'published_at' => now()->subDays(30 - $i),
            ]);

            $product->specifications()->delete();
            $order = 0;
            foreach ($specs as $label => $value) {
                $product->specifications()->create([
                    'specification_attribute_id' => $attributes[$label] ?? null,
                    'label' => $label,
                    'value' => $value,
                    'is_highlight' => in_array($label, ['Processor', 'Memory (RAM)', 'Storage', 'Display'], true) && $order < 4,
                    'sort_order' => ++$order,
                ]);
            }
            $models[$model] = $product;
        }

        $today = CarbonImmutable::today();
        // [serial, model, start date, months]  – mix of Active / Expired / Pending
        $serials = [
            ['HWPC20260001', 'HW-PC-001', CarbonImmutable::parse('2026-01-01'), 24], // example from brief
            ['HWPC20260002', 'HW-PC-001', $today->subMonths(8), 24],                // active
            ['HWPC20260003', 'HW-PC-002', $today->subMonths(2), 36],                // active
            ['HWPC20240004', 'HW-PC-002', $today->subMonths(40), 36],               // expired
            ['HWPC20260005', 'HW-PC-003', $today->addDays(14), 24],                 // pending
            ['HWAIO20260001', 'HW-AIO-001', $today->subMonths(5), 24],              // active
            ['HWAIO20260002', 'HW-AIO-001', $today->subMonths(23)->subDays(10), 24], // active – expiring soon
            ['HWAIO20230003', 'HW-AIO-002', $today->subYears(4), 36],               // expired
            ['HWAIO20260004', 'HW-AIO-002', $today->addMonth(), 36],                // pending
            ['HWAIO20250005', 'HW-AIO-003', $today->subMonths(14), 12],             // expired
            ['HWAIO20260006', 'HW-AIO-003', $today->subMonths(1), 12],              // active
            ['HWPC20250007', 'HW-PC-001', $today->subMonths(11), 24],               // active
        ];

        foreach ($serials as $i => [$sn, $model, $start, $months]) {
            $serial = SerialNumber::updateOrCreate(['serial_number' => $sn], [
                'product_id' => $models[$model]->id,
                'customer_name' => 'Demo Customer '.($i + 1),
                'purchase_date' => $start->isFuture() ? $today->subDays(3) : $start,
                'notes' => 'DUMMY DATA – generated by DemoDataSeeder.',
            ]);

            WarrantyRecord::updateOrCreate(['serial_number_id' => $serial->id], [
                'start_date' => $start,
                'duration_months' => $months,
                'end_date' => WarrantyRecord::calculateEndDate($start, $months),
                'coverage' => 'Standard Warranty – Parts & Labour',
            ]);
        }

        $this->command?->info('Demo data seeded: '.count($models).' products, '.count($serials).' serial numbers.');
    }
}
