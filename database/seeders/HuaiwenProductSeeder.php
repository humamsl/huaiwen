<?php

namespace Database\Seeders;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Setting;
use App\Models\SpecificationAttribute;
use App\Services\ImageService;
use App\Services\SettingService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * Official Huaiwen PC product catalog (based on the HUAIWEN PC Store listings).
 *
 * Safe to run in production and safe to run more than once (updateOrCreate on model number).
 *   php artisan db:seed --class=HuaiwenProductSeeder --force
 *
 * Product photos: place files named after the model number in database/seeders/images/
 * (e.g. HW-AIO-C24.jpg, .png or .webp). They are converted to WebP + thumbnail on seeding.
 * A product that already has an image (e.g. uploaded in the admin panel) is never overwritten.
 */
class HuaiwenProductSeeder extends Seeder
{
    public string $imageDirectory;

    public function __construct()
    {
        $this->imageDirectory = database_path('seeders/images');
    }

    public function run(ImageService $images, SettingService $settings): void
    {
        $this->call(CatalogSeeder::class);

        $categories = ProductCategory::pluck('id', 'slug');
        $attributes = SpecificationAttribute::pluck('id', 'name');

        foreach ($this->products() as $i => $data) {
            $product = Product::updateOrCreate(['model_number' => $data['model_number']], [
                'category_id' => $categories[$data['category']],
                'name' => $data['name'],
                'slug' => $data['slug'],
                'short_description' => $data['short_description'],
                'description' => $data['description'],
                'features' => $data['features'],
                'image_alt' => $data['name'],
                'warranty_info' => $data['warranty_info'],
                'default_warranty_months' => $data['warranty_months'],
                'status' => ProductStatus::Published,
                'is_featured' => $data['featured'],
                'sort_order' => $i + 1,
                'meta_title' => $data['meta_title'],
                'meta_description' => $data['meta_description'],
            ]);

            if (! $product->published_at) {
                $product->forceFill(['published_at' => now()])->save();
            }

            $product->specifications()->delete();
            $order = 0;
            foreach ($data['specs'] as $label => $value) {
                $product->specifications()->create([
                    'specification_attribute_id' => $attributes[$label] ?? null,
                    'label' => $label,
                    'value' => $value,
                    'is_highlight' => in_array($label, $data['highlight'], true),
                    'sort_order' => ++$order,
                ]);
            }

            $this->attachImage($product, $images);
        }

        // Contact details from the official store – only filled in when not configured yet.
        if (! Setting::where('key', 'address')->exists()) {
            Setting::create(['key' => 'address', 'value' => 'Jakarta Barat, DKI Jakarta, Indonesia', 'group' => 'contact']);
            $settings->flush();
        }

        $this->command?->info('Huaiwen catalog seeded: '.count($this->products()).' products.');
    }

    protected function attachImage(Product $product, ImageService $images): void
    {
        if ($product->image_path) {
            return;
        }

        foreach (['webp', 'jpg', 'jpeg', 'png'] as $ext) {
            $path = $this->imageDirectory.DIRECTORY_SEPARATOR.$product->model_number.'.'.$ext;
            if (is_file($path)) {
                $stored = $images->storeProductImage(new UploadedFile($path, basename($path), null, null, true));
                $product->forceFill(['image_path' => $stored['image'], 'thumbnail_path' => $stored['thumbnail']])->save();
                $this->command?->line("  image attached: {$product->model_number}");

                return;
            }
        }

        $this->command?->warn("  no image for {$product->model_number} (placeholder shown) – add database/seeders/images/{$product->model_number}.jpg");
    }

    /** @return list<array<string, mixed>> */
    public function products(): array
    {
        $aioWarranty = fn (int $m) => ($m / 12).'-year official Huaiwen warranty covering manufacturing defects in parts and workmanship under normal use. Units are inspected before shipping; please check the unit on arrival and contact customer service within 24 hours if there is any problem. Physical damage caused by misuse is not covered. The warranty is linked to the unit serial number and can be verified on the Warranty Check page.';
        $desktopWarranty = fn (int $m) => ($m / 12).'-year Huaiwen warranty on components covering manufacturing defects under normal use, plus free technical consultation for Huaiwen customers. Physical damage caused by misuse is not covered. The warranty is linked to the unit serial number and can be verified on the Warranty Check page.';

        return [
            [
                'model_number' => 'HW-AIO-C24',
                'category' => 'all-in-one-pc',
                'name' => 'Huaiwen All-in-One PC Curve',
                'slug' => 'huaiwen-all-in-one-pc-curve',
                'featured' => true,
                'warranty_months' => 12,
                'short_description' => 'Ultra-slim all-in-one PC with Full HD display up to 27 inches and a 24-inch curved option – for home, study, office and entertainment.',
                'description' => "The Huaiwen All-in-One PC Curve combines the computer and a Full HD screen in one ultra-slim body, keeping your desk clean and saving space.\n\nChoose the configuration that fits your needs – from Intel Core i3 for everyday tasks up to Intel Core i7 with 16GB RAM and a 1TB SSD for heavier multitasking. Screen sizes are available from 19 to 27 inches, including a 24-inch curved panel for a more immersive view.\n\nEvery unit ships with Windows 11 pre-installed, a keyboard, mouse, webcam and USB expansion dock, and is packed in a carton with foam protection.",
                'features' => [
                    'Ultra-slim design with Full HD 1920×1080 display',
                    'Screen sizes 19", 22", 24" (curved option) and 27"',
                    'Intel Core i3 / i5 / i7 configurations',
                    'Fast SSD storage up to 1TB',
                    'Bonus keyboard, mouse, webcam and USB expansion dock',
                    'Windows 11 pre-installed',
                ],
                'specs' => [
                    'Processor' => 'Intel Core i3-3120 / i5-3470 / i5-4590 / i5-6300 / i7-4790 / i7-5600 (by configuration)',
                    'Memory (RAM)' => '8GB / 16GB',
                    'Storage' => 'SSD 128GB / 256GB / 512GB / 1TB',
                    'Graphics' => 'Intel HD Graphics (integrated)',
                    'Display' => '19" / 22" / 24" curved / 27" Full HD 1920×1080 (16:9)',
                    'Operating System' => 'Windows 11',
                    'Connectivity' => 'Wi-Fi, Gigabit LAN (RJ45)',
                    'Ports' => '4× USB 2.0, 2× external USB 2.0, HDMI, VGA, audio in/out, DC in',
                    'Power Supply' => 'External adapter, input 100–220V 50/60Hz, output 12V 7A',
                    'Audio' => 'Built-in stereo speakers',
                    'Dimensions' => 'Package 540 × 135 × 440 mm',
                    'Weight' => '5–6 kg',
                    'Included Accessories' => 'Wired keyboard & mouse, webcam, USB expansion dock',
                ],
                'highlight' => ['Processor', 'Memory (RAM)', 'Storage', 'Display'],
                'warranty_info' => $aioWarranty(12),
                'meta_title' => 'Huaiwen All-in-One PC Curve – Slim AIO up to 27 Inch',
                'meta_description' => 'Huaiwen All-in-One PC Curve: ultra-slim Full HD AIO, 19–27 inch with curved option, Intel Core i3/i5/i7, SSD up to 1TB, Windows 11 and 1-year warranty.',
            ],
            [
                'model_number' => 'HW-AIO-I5',
                'category' => 'all-in-one-pc',
                'name' => 'Huaiwen All-in-One PC Core i5',
                'slug' => 'huaiwen-all-in-one-pc-core-i5',
                'featured' => false,
                'warranty_months' => 12,
                'short_description' => 'IPS Full HD all-in-one PC with Intel Core i5/i7, up to 16GB RAM and 1TB M.2 SSD, dual-band Wi-Fi and Bluetooth.',
                'description' => "The Huaiwen All-in-One PC Core i5 is a practical choice for offices, schools and homes that want a powerful computer without the cable clutter of a tower and separate monitor.\n\nConfigurations range from Intel Core i3 up to 8th-generation Intel Core i5 / i7 processors, paired with up to 16GB RAM and a fast M.2 SSD of up to 1TB. The IPS Full HD screen is available in 19, 22, 24 and 27 inches.\n\nDual-band Wi-Fi, Bluetooth and built-in stereo speakers come standard, and every unit includes a keyboard, mouse, webcam and USB expansion dock.",
                'features' => [
                    'IPS Full HD 1920×1080 screen, 19" to 27"',
                    'Intel Core i3 / i5 / i7 up to 8th generation',
                    'Up to 16GB RAM and 1TB M.2 SSD',
                    'Dual-band Wi-Fi and Bluetooth',
                    'Bonus keyboard, mouse, webcam and USB expansion dock',
                ],
                'specs' => [
                    'Processor' => 'Intel Core i3-3240 / i5-4590 / i5-6500 / i5-8400 / i7-4790 / i7-6600 / i7-8550 (by configuration)',
                    'Memory (RAM)' => '8GB / 16GB',
                    'Storage' => 'M.2 SSD 128GB / 256GB / 512GB / 1TB',
                    'Graphics' => 'Intel HD / UHD Graphics (integrated)',
                    'Display' => '19" / 22" / 24" / 27" IPS Full HD 1920×1080 (16:9)',
                    'Operating System' => 'Windows 10',
                    'Connectivity' => 'Dual-band Wi-Fi, Bluetooth, Gigabit LAN (RJ45)',
                    'Ports' => '4× USB 2.0, 2× external USB 2.0, HDMI, VGA, audio in/out, DC in',
                    'Power Supply' => 'External adapter, input 220–240V, output 19V 5A',
                    'Audio' => 'Stereo speakers',
                    'Dimensions' => 'Package 540 × 135 × 440 mm',
                    'Weight' => '5–6 kg',
                    'Included Accessories' => 'Keyboard & mouse, webcam, USB expansion dock',
                ],
                'highlight' => ['Processor', 'Memory (RAM)', 'Storage', 'Display'],
                'warranty_info' => $aioWarranty(12),
                'meta_title' => 'Huaiwen All-in-One PC Core i5 – IPS Full HD AIO Computer',
                'meta_description' => 'Huaiwen All-in-One PC with Intel Core i5/i7, up to 16GB RAM, 1TB M.2 SSD, IPS Full HD 19–27 inch screen, dual-band Wi-Fi and Bluetooth.',
            ],
            [
                'model_number' => 'HW-AIO-PRO',
                'category' => 'all-in-one-pc',
                'name' => 'Huaiwen All-in-One PC Pro',
                'slug' => 'huaiwen-all-in-one-pc-pro',
                'featured' => true,
                'warranty_months' => 24,
                'short_description' => 'Large-screen all-in-one PC with narrow bezels, 16GB RAM, M.2 SSD up to 1TB, 5GHz Wi-Fi and a 2-year warranty.',
                'description' => "The Huaiwen All-in-One PC Pro is built for users who want a large, sharp screen and responsive performance for work, study and entertainment.\n\nIt features a narrow-bezel IPS Full HD display from 19 to 27 inches, configurations up to Intel Core i7 with 16GB RAM, and a fast M.2 SSD of up to 1TB for quick start-up and smooth multitasking.\n\nWith 5GHz Wi-Fi, Bluetooth, stereo speakers and an RGB keyboard and mouse included, it is ready to use out of the box – and covered by a 2-year warranty.",
                'features' => [
                    'Narrow-bezel IPS Full HD display, 19" to 27"',
                    'Up to Intel Core i7 with 16GB RAM',
                    'Fast M.2 SSD up to 1TB',
                    '5GHz Wi-Fi and Bluetooth',
                    'RGB keyboard & mouse, webcam and USB expansion dock included',
                    '2-year warranty',
                ],
                'specs' => [
                    'Processor' => 'Intel Core i3-2100 / i5-3320 / i5-3470 / i5-4590 / i5-6500 / i7-5600 / i7-6700 (by configuration)',
                    'Memory (RAM)' => '4GB / 8GB / 16GB',
                    'Storage' => 'M.2 SSD 128GB / 256GB / 512GB / 1TB',
                    'Graphics' => 'Intel HD Graphics (integrated)',
                    'Display' => '19" / 22" / 24" / 27" IPS Full HD 1920×1080, narrow bezel',
                    'Operating System' => 'Windows 10',
                    'Connectivity' => '5GHz Wi-Fi, Bluetooth, Gigabit LAN (RJ45)',
                    'Ports' => '4× USB 2.0, 2× external USB 2.0, HDMI, VGA, audio in/out, DC in',
                    'Power Supply' => 'External adapter, input 220–240V, output 19V 5A',
                    'Audio' => 'Stereo speakers',
                    'Weight' => '5–6 kg',
                    'Included Accessories' => 'RGB keyboard & mouse, webcam, USB expansion dock, adapter, power cable, stand',
                ],
                'highlight' => ['Processor', 'Memory (RAM)', 'Storage', 'Display'],
                'warranty_info' => $aioWarranty(24),
                'meta_title' => 'Huaiwen All-in-One PC Pro – Large Screen AIO, 2-Year Warranty',
                'meta_description' => 'Huaiwen All-in-One PC Pro: narrow-bezel IPS Full HD up to 27 inch, Intel Core i5/i7, 16GB RAM, M.2 SSD up to 1TB, 5GHz Wi-Fi and 2-year warranty.',
            ],
            [
                'model_number' => 'HW-AIO-UPS',
                'category' => 'all-in-one-pc',
                'name' => 'Huaiwen All-in-One PC Full Set with UPS',
                'slug' => 'huaiwen-all-in-one-pc-full-set-ups',
                'featured' => false,
                'warranty_months' => 12,
                'short_description' => 'Complete all-in-one PC package with UPS backup power, Intel Core i5/i7, 16GB RAM and up to 1TB storage.',
                'description' => "The Huaiwen All-in-One PC Full Set is a complete package for homes, gaming, entertainment and offices – including a UPS so your work is protected during power interruptions.\n\nChoose from 19-inch to 27-inch models with Intel Core i5 or i7 processors, 16GB RAM and SSD storage from 256GB to 1TB. A clean, space-saving design makes it a neat and powerful alternative to a traditional desktop.\n\nWindows 11 is pre-installed, and the package includes a keyboard, mouse, webcam and USB expansion dock.",
                'features' => [
                    'UPS backup power included in the set',
                    '19" to 27" Full HD display options',
                    'Intel Core i5 / i7 with 16GB RAM',
                    'SSD storage 256GB to 1TB',
                    'Windows 11 pre-installed',
                ],
                'specs' => [
                    'Processor' => 'Intel Core i5-3320 / i5-4300 / i7-5600 / i7-6600 / i7-8550 (by configuration)',
                    'Memory (RAM)' => '8GB / 16GB',
                    'Storage' => 'SSD 256GB / 512GB / 1TB',
                    'Graphics' => 'Intel HD / UHD Graphics (integrated)',
                    'Display' => '19" / 22" / 24" / 27" Full HD 1920×1080',
                    'Operating System' => 'Windows 11',
                    'Connectivity' => '5GHz Wi-Fi, Bluetooth, Gigabit LAN (RJ45)',
                    'Ports' => '4× USB 2.0, 2× external USB 2.0, HDMI, VGA, audio in/out, DC in',
                    'Power Supply' => 'External adapter 19V 5A + UPS backup unit',
                    'Audio' => 'Stereo speakers',
                    'Weight' => '5–6 kg (PC)',
                    'Included Accessories' => 'UPS, keyboard & mouse, webcam, USB expansion dock',
                ],
                'highlight' => ['Processor', 'Memory (RAM)', 'Storage', 'Display'],
                'warranty_info' => $aioWarranty(12),
                'meta_title' => 'Huaiwen All-in-One PC Full Set with UPS',
                'meta_description' => 'Huaiwen All-in-One PC full set with UPS backup: Intel Core i5/i7, 16GB RAM, SSD up to 1TB, 19–27 inch Full HD screen and Windows 11.',
            ],
            [
                'model_number' => 'HW-MINI-PC',
                'category' => 'desktop-pc',
                'name' => 'Huaiwen Mini Desktop PC',
                'slug' => 'huaiwen-mini-desktop-pc',
                'featured' => true,
                'warranty_months' => 36,
                'short_description' => 'Compact mini desktop computer for office, business and graphic design – available as PC only or full set with monitor.',
                'description' => "The Huaiwen Mini Desktop PC delivers dependable desktop performance in a compact chassis that fits on any desk.\n\nIt is available with Intel Core i3 or i5 processors, up to 16GB RAM and SSD storage up to 512GB – a solid choice for office work, business applications and light graphic design. Order it as a PC only, or as a full set with a 19\" to 27\" monitor.\n\nEvery unit is brand new, comes with Windows 10 and Office installed, a free keyboard and mouse, double-layer protective packaging and a 3-year warranty with lifetime technical consultation.",
                'features' => [
                    'Compact, space-saving mini chassis',
                    'Intel Core i3 / i5 configurations',
                    'Up to 16GB RAM and 512GB SSD',
                    'Windows 10 + Office installed',
                    'Free keyboard and mouse',
                    '3-year warranty with lifetime technical consultation',
                ],
                'specs' => [
                    'Processor' => 'Intel Core i3-4170 / i3-6100 / i5-3320 / i5-4200 (by configuration)',
                    'Memory (RAM)' => '4GB / 8GB / 16GB',
                    'Storage' => 'SSD 128GB / 256GB / 512GB',
                    'Graphics' => 'Intel HD Graphics (integrated)',
                    'Display' => 'PC only, or full set with 19" / 22" / 24" / 27" monitor',
                    'Operating System' => 'Windows 10 + Office',
                    'Included Accessories' => 'Keyboard & mouse',
                ],
                'highlight' => ['Processor', 'Memory (RAM)', 'Storage', 'Operating System'],
                'warranty_info' => $desktopWarranty(36),
                'meta_title' => 'Huaiwen Mini Desktop PC – Compact Office Computer',
                'meta_description' => 'Huaiwen Mini Desktop PC: compact desktop with Intel Core i3/i5, up to 16GB RAM and 512GB SSD, Windows 10 + Office, free keyboard & mouse and 3-year warranty.',
            ],
            [
                'model_number' => 'HW-GMG-X99',
                'category' => 'desktop-pc',
                'name' => 'Huaiwen Gaming Desktop PC X99',
                'slug' => 'huaiwen-gaming-desktop-pc-x99',
                'featured' => true,
                'warranty_months' => 36,
                'short_description' => 'Multi-core gaming and workstation desktop with Intel Xeon up to 12 cores / 24 threads, 32GB RAM and NVIDIA RTX graphics options.',
                'description' => "The Huaiwen Gaming Desktop PC X99 is a high-performance desktop for gaming, design, rendering and demanding office workloads.\n\nIt is built on Intel X79 / X99 platforms with Intel Xeon processors of up to 12 cores and 24 threads, up to 32GB RAM, SSD storage up to 1TB and a range of graphics options from NVIDIA GT series up to the NVIDIA RTX 3050 Ti 8GB or AMD Radeon RX 580 8GB. An 80 PLUS certified power supply keeps the system stable.\n\nAvailable as PC only or as a full set with a 19\" to 27\" monitor. Windows 10 Pro is installed by default, and each unit is shipped in double-layer foam and carton packaging with a 3-year warranty on components.",
                'features' => [
                    'Intel Xeon up to 12 cores / 24 threads',
                    'Up to 32GB RAM and 1TB SSD',
                    'Graphics options up to NVIDIA RTX 3050 Ti 8GB / AMD RX 580 8GB',
                    '80 PLUS certified power supply',
                    'Windows 10 Pro installed',
                    '3-year warranty on components',
                ],
                'specs' => [
                    'Processor' => 'Intel Xeon E5-2650 (8C/16T) / E5-2673 v3 (12C/24T) / E5-2680 v3 (12C/24T) (by configuration)',
                    'Motherboard' => 'Intel X79 / X99 chipset',
                    'Memory (RAM)' => '16GB / 32GB DDR3 or DDR4',
                    'Storage' => 'SSD 256GB / 512GB / 1TB',
                    'Graphics' => 'NVIDIA GT 610 2GB / GT 730 4GB / GTX 750 Ti 4GB / RTX 3050 Ti 8GB, AMD Radeon R7 350 4GB / RX 580 8GB (by configuration)',
                    'Power Supply' => '450W / 550W 80 PLUS',
                    'Display' => 'PC only, or full set with 19" / 22" / 24" / 27" monitor',
                    'Operating System' => 'Windows 10 Pro',
                ],
                'highlight' => ['Processor', 'Memory (RAM)', 'Storage', 'Graphics'],
                'warranty_info' => $desktopWarranty(36),
                'meta_title' => 'Huaiwen Gaming Desktop PC X99 – Xeon Multi-Core Gaming PC',
                'meta_description' => 'Huaiwen Gaming Desktop PC X99: Intel Xeon up to 12 cores, 32GB RAM, SSD up to 1TB, graphics up to NVIDIA RTX 3050 Ti 8GB, Windows 10 Pro and 3-year warranty.',
            ],
        ];
    }
}
