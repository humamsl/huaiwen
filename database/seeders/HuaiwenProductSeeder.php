<?php

namespace Database\Seeders;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SerialNumber;
use App\Models\SpecificationAttribute;
use App\Services\ImageService;
use App\Services\ProductService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * Huaiwen PC products, written in the same format as the label on the product box.
 *
 *   php artisan db:seed --class=HuaiwenProductSeeder --force
 *
 * To add a product: copy one block in labels() and fill it in from the box label.
 * Optional keys (for products sold in several configurations): operating_system, motherboard,
 * ports, power_supply, dimensions, weight, included, highlight, short_description, description,
 * features, meta_title, meta_description. Anything left out is generated from the label fields.
 * Product photos (optional) in database/seeders/images/:
 *   main photo     {MODEL}.jpg|png|webp     e.g. MA008.jpg
 *   gallery photos {MODEL}-2.jpg … -9.jpg   e.g. MA008-2.jpg, MA008-3.jpg
 *
 * Safe to run more than once: products are matched on model number and updated.
 * A product that already has a main photo / gallery (e.g. uploaded in Admin) keeps it.
 */
class HuaiwenProductSeeder extends Seeder
{
    /** Model numbers created by an earlier version of this seeder and no longer sold – removed on run. */
    public const LEGACY_MODELS = ['HW-AIO-C24'];

    public string $imageDirectory;

    public function __construct()
    {
        $this->imageDirectory = database_path('seeders/images');
    }

    /**
     * One entry per box label.
     *
     * @return list<array<string, mixed>>
     */
    public function labels(): array
    {
        return [
            // ── Contoh dari label kemasan ─────────────────────────────────────
            // Model Number: MA008 · Serial No: MA008260731022 · Made in China
            [
                'model_number' => 'MA008',
                'ean' => '6975318851092',
                'category' => 'all-in-one-pc',           // all-in-one-pc | desktop-pc
                'name' => 'Huaiwen All-in-One PC 23.8" MA008',
                'product_color' => 'White',
                'display_screen' => '23.8 inch',
                'cpu' => 'Intel Core i7-6600U',
                'memory' => '16GB DDR3',
                'storage' => '512GB SSD',
                'graphics' => 'Integrated Graphics',
                'keyboard_mouse' => 'Yes',
                'wifi' => 'Built-In Wi-Fi Module',
                'lan' => '1 Gigabit',
                'audio' => 'Built-In Multimedia Speakers',
                'made_in' => 'China',
                'warranty_months' => 12,
                'featured' => true,
            ],

            // ── Produk dari listing toko HUAIWEN PC Store (Tokopedia) ─────────
            // Dijual dalam beberapa konfigurasi. Model number HW-… sementara:
            // ganti dengan Model Number dari label kemasan bila sudah tersedia.
            [
                'model_number' => 'HW-AIO-I5',
                'category' => 'all-in-one-pc',
                'name' => 'Huaiwen All-in-One PC Core i5',
                'product_color' => 'White',
                'display_screen' => '19" / 22" / 24" / 27" IPS Full HD 1920×1080 (16:9)',
                'cpu' => 'Intel Core i3-3240 / i5-4590 / i5-6500 / i5-8400 / i7-4790 / i7-6600 / i7-8550 (by configuration)',
                'memory' => '8GB / 16GB',
                'storage' => 'M.2 SSD 128GB / 256GB / 512GB / 1TB',
                'graphics' => 'Intel HD / UHD Graphics (integrated)',
                'operating_system' => 'Windows 10',
                'wifi' => 'Dual-band Wi-Fi, Bluetooth',
                'lan' => 'Gigabit',
                'ports' => '4× USB 2.0, 2× external USB 2.0, HDMI, VGA, audio in/out, DC in',
                'power_supply' => 'External adapter, input 220–240V, output 19V 5A',
                'audio' => 'Stereo speakers',
                'dimensions' => 'Package 540 × 135 × 440 mm',
                'weight' => '5–6 kg',
                'included' => 'Keyboard & mouse, webcam, USB expansion dock',
                'warranty_months' => 12,
                'featured' => false,
                'short_description' => 'IPS Full HD all-in-one PC with Intel Core i5/i7, up to 16GB RAM and 1TB M.2 SSD, dual-band Wi-Fi and Bluetooth.',
                'description' => "The Huaiwen All-in-One PC Core i5 is a practical choice for offices, schools and homes that want a powerful computer without the cable clutter of a tower and separate monitor.\n\nConfigurations range from Intel Core i3 up to 8th-generation Intel Core i5 / i7 processors, paired with up to 16GB RAM and a fast M.2 SSD of up to 1TB. The IPS Full HD screen is available in 19, 22, 24 and 27 inches.\n\nDual-band Wi-Fi, Bluetooth and built-in stereo speakers come standard, and every unit includes a keyboard, mouse, webcam and USB expansion dock.",
                'features' => [
                    'IPS Full HD 1920×1080 screen, 19" to 27"',
                    'Intel Core i3 / i5 / i7 up to 8th generation',
                    'Up to 16GB RAM and 1TB M.2 SSD',
                    'Dual-band Wi-Fi and Bluetooth',
                    'Bonus keyboard, mouse, webcam and USB expansion dock',
                ],
                'meta_title' => 'Huaiwen All-in-One PC Core i5 – IPS Full HD AIO Computer',
                'meta_description' => 'Huaiwen All-in-One PC with Intel Core i5/i7, up to 16GB RAM, 1TB M.2 SSD, IPS Full HD 19–27 inch screen, dual-band Wi-Fi and Bluetooth.',
            ],
            [
                'model_number' => 'HW-AIO-PRO',
                'category' => 'all-in-one-pc',
                'name' => 'Huaiwen All-in-One PC Pro',
                'product_color' => 'White',
                'display_screen' => '19" / 22" / 24" / 27" IPS Full HD 1920×1080, narrow bezel',
                'cpu' => 'Intel Core i3-2100 / i5-3320 / i5-3470 / i5-4590 / i5-6500 / i7-5600 / i7-6700 (by configuration)',
                'memory' => '4GB / 8GB / 16GB',
                'storage' => 'M.2 SSD 128GB / 256GB / 512GB / 1TB',
                'graphics' => 'Intel HD Graphics (integrated)',
                'operating_system' => 'Windows 10',
                'wifi' => '5GHz Wi-Fi, Bluetooth',
                'lan' => 'Gigabit',
                'ports' => '4× USB 2.0, 2× external USB 2.0, HDMI, VGA, audio in/out, DC in',
                'power_supply' => 'External adapter, input 220–240V, output 19V 5A',
                'audio' => 'Stereo speakers',
                'weight' => '5–6 kg',
                'included' => 'RGB keyboard & mouse, webcam, USB expansion dock, adapter, power cable, stand',
                'warranty_months' => 24,
                'featured' => true,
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
                'meta_title' => 'Huaiwen All-in-One PC Pro – Large Screen AIO, 2-Year Warranty',
                'meta_description' => 'Huaiwen All-in-One PC Pro: narrow-bezel IPS Full HD up to 27 inch, Intel Core i5/i7, 16GB RAM, M.2 SSD up to 1TB, 5GHz Wi-Fi and 2-year warranty.',
            ],
            [
                'model_number' => 'HW-AIO-UPS',
                'category' => 'all-in-one-pc',
                'name' => 'Huaiwen All-in-One PC Full Set with UPS',
                'product_color' => 'White',
                'display_screen' => '19" / 22" / 24" / 27" Full HD 1920×1080',
                'cpu' => 'Intel Core i5-3320 / i5-4300 / i5-4500 / i7-5600 / i7-6600 / i7-8550 (by configuration)',
                'memory' => '8GB / 16GB',
                'storage' => 'SSD 256GB / 512GB / 1TB',
                'graphics' => 'Intel HD / UHD Graphics (integrated)',
                'operating_system' => 'Windows 11',
                'wifi' => '5GHz Wi-Fi, Bluetooth',
                'lan' => 'Gigabit',
                'ports' => '4× USB 2.0, 2× external USB 2.0, HDMI, VGA, audio in/out, DC in',
                'power_supply' => 'External adapter 19V 5A + UPS backup unit',
                'audio' => 'Stereo speakers',
                'weight' => '5–6 kg (PC)',
                'included' => 'UPS, keyboard & mouse, webcam, USB expansion dock',
                'warranty_months' => 12,
                'featured' => false,
                'short_description' => 'Complete all-in-one PC package with UPS backup power, Intel Core i5/i7, 16GB RAM and up to 1TB storage.',
                'description' => "The Huaiwen All-in-One PC Full Set is a complete package for homes, gaming, entertainment and offices – including a UPS so your work is protected during power interruptions.\n\nChoose from 19-inch to 27-inch models with Intel Core i5 or i7 processors, 16GB RAM and SSD storage from 256GB to 1TB. A clean, space-saving design makes it a neat and powerful alternative to a traditional desktop.\n\nWindows 11 is pre-installed, and the package includes a keyboard, mouse, webcam and USB expansion dock.",
                'features' => [
                    'UPS backup power included in the set',
                    '19" to 27" Full HD display options',
                    'Intel Core i5 / i7 with 16GB RAM',
                    'SSD storage 256GB to 1TB',
                    'Windows 11 pre-installed',
                ],
                'meta_title' => 'Huaiwen All-in-One PC Full Set with UPS',
                'meta_description' => 'Huaiwen All-in-One PC full set with UPS backup: Intel Core i5/i7, 16GB RAM, SSD up to 1TB, 19–27 inch Full HD screen and Windows 11.',
            ],
            [
                'model_number' => 'HW-MINI-PC',
                'category' => 'desktop-pc',
                'name' => 'Huaiwen Mini Desktop PC',
                'product_color' => 'Black',
                'display_screen' => 'PC only, or full set with 19" / 22" / 24" / 27" monitor',
                'cpu' => 'Intel Core i3-4170 / i3-6100 / i5-3320 / i5-4200 (by configuration)',
                'memory' => '4GB / 8GB / 16GB',
                'storage' => 'SSD 128GB / 256GB / 512GB',
                'graphics' => 'Intel HD Graphics (integrated)',
                'operating_system' => 'Windows 10 + Office',
                'ports' => 'DC in, HDMI, VGA, 4× USB, LAN (RJ45), audio',
                'dimensions' => 'Approx. 200 × 190 × 60 mm',
                'included' => 'Keyboard & mouse',
                'highlight' => ['Processor', 'Memory (RAM)', 'Storage', 'Operating System'],
                'warranty_months' => 36,
                'featured' => true,
                'short_description' => 'Compact mini desktop computer for office, business and graphic design – available as PC only or full set with monitor.',
                'description' => "The Huaiwen Mini Desktop PC delivers dependable desktop performance in a compact chassis that fits on any desk.\n\nIt is available with Intel Core i3 or i5 processors, up to 16GB RAM and SSD storage up to 512GB – a solid choice for office work, business applications and light graphic design. Order it as a PC only, or as a full set with a 19\" to 27\" monitor.\n\nEvery unit is brand new, comes with Windows 10 and Office installed, a free keyboard and mouse, double-layer protective packaging and a 3-year warranty with lifetime technical consultation.",
                'features' => [
                    'Compact, space-saving mini chassis (approx. 200 × 190 × 60 mm)',
                    'Intel Core i3 / i5 configurations',
                    'Up to 16GB RAM and 512GB SSD',
                    'Windows 10 + Office installed',
                    'Free keyboard and mouse',
                    '3-year warranty with lifetime technical consultation',
                ],
                'meta_title' => 'Huaiwen Mini Desktop PC – Compact Office Computer',
                'meta_description' => 'Huaiwen Mini Desktop PC: compact desktop with Intel Core i3/i5, up to 16GB RAM and 512GB SSD, Windows 10 + Office, free keyboard & mouse and 3-year warranty.',
            ],
            [
                'model_number' => 'HW-GMG-X99',
                'category' => 'desktop-pc',
                'name' => 'Huaiwen Gaming Desktop PC X99',
                'product_color' => 'White',
                'display_screen' => 'PC only, or full set with 19" / 22" / 24" / 27" monitor',
                'cpu' => 'Intel Xeon E5-2650 (8C/16T) / E5-2673 v3 (12C/24T) / E5-2680 v3 (12C/24T) (by configuration)',
                'motherboard' => 'Intel X79 / X99 chipset',
                'memory' => '16GB / 32GB DDR3 or DDR4',
                'storage' => 'SSD 256GB / 512GB / 1TB',
                'graphics' => 'NVIDIA GT 610 2GB / GT 730 4GB / GTX 750 Ti 4GB / RTX 3050 Ti 8GB, AMD Radeon R7 350 4GB / RX 580 8GB (by configuration)',
                'operating_system' => 'Windows 10 Pro',
                'wifi' => 'Wi-Fi and Bluetooth',
                'power_supply' => '450W / 550W 80 PLUS',
                'included' => 'RGB keyboard & mouse',
                'highlight' => ['Processor', 'Memory (RAM)', 'Storage', 'Graphics'],
                'warranty_months' => 36,
                'featured' => true,
                'short_description' => 'Multi-core gaming and workstation desktop with Intel Xeon up to 12 cores / 24 threads, 32GB RAM and NVIDIA RTX graphics options.',
                'description' => "The Huaiwen Gaming Desktop PC X99 is a high-performance desktop for gaming, design, rendering and demanding office workloads.\n\nIt is built on Intel X79 / X99 platforms with Intel Xeon processors of up to 12 cores and 24 threads, up to 32GB RAM, SSD storage up to 1TB and a range of graphics options from NVIDIA GT series up to the NVIDIA RTX 3050 Ti 8GB or AMD Radeon RX 580 8GB. An 80 PLUS certified power supply keeps the system stable.\n\nAvailable as PC only or as a full set with a 19\" to 27\" monitor. Windows 10 Pro is installed by default, Wi-Fi and Bluetooth are built in, and each unit ships with an RGB keyboard and mouse in double-layer foam and carton packaging with a 3-year warranty on components.",
                'features' => [
                    'Intel Xeon up to 12 cores / 24 threads',
                    'Up to 32GB RAM and 1TB SSD',
                    'Graphics options up to NVIDIA RTX 3050 Ti 8GB / AMD RX 580 8GB',
                    '80 PLUS certified power supply',
                    'Windows 10 Pro installed, Wi-Fi and Bluetooth built in',
                    'Free RGB keyboard and mouse',
                    '3-year warranty on components',
                ],
                'meta_title' => 'Huaiwen Gaming Desktop PC X99 – Xeon Multi-Core Gaming PC',
                'meta_description' => 'Huaiwen Gaming Desktop PC X99: Intel Xeon up to 12 cores, 32GB RAM, SSD up to 1TB, graphics up to NVIDIA RTX 3050 Ti 8GB, Windows 10 Pro and 3-year warranty.',
            ],
            // ── Produk berikutnya: salin blok MA008 lalu isi dari labelnya ─
        ];
    }

    public function run(ImageService $images, ProductService $productService): void
    {
        $this->call(CatalogSeeder::class);
        $this->removeLegacyProducts($productService);

        $categories = ProductCategory::pluck('id', 'slug');
        $categoryNames = ProductCategory::pluck('name', 'slug');
        $attributes = SpecificationAttribute::pluck('id', 'name');

        foreach ($this->labels() as $i => $label) {
            $isAio = $label['category'] === 'all-in-one-pc';
            $type = $isAio ? 'all-in-one PC' : 'desktop PC';
            $summary = trim("{$label['cpu']}, {$label['memory']}, {$label['storage']}".($isAio ? ", {$label['display_screen']} display" : ''));
            $months = (int) $label['warranty_months'];
            $connectivity = implode(', ', array_filter([$label['wifi'] ?? null, isset($label['lan']) ? "{$label['lan']} LAN" : null]));
            $accessories = $label['included'] ?? (($label['keyboard_mouse'] ?? null) === 'Yes' ? 'Keyboard and mouse' : null);

            $product = Product::updateOrCreate(['model_number' => $label['model_number']], [
                'category_id' => $categories[$label['category']],
                'name' => $label['name'],
                'slug' => str($label['name'])->slug()->toString(),
                'short_description' => $label['short_description'] ?? "Huaiwen {$type} with {$summary}.",
                'description' => $label['description'] ?? "The {$label['name']} is a {$type} from Huaiwen PC powered by an {$label['cpu']} with {$label['memory']} memory and {$label['storage']} storage".($isAio ? ", built into a {$label['display_screen']} screen" : '').".\n\n"
                    ."It comes with a {$connectivity}".(isset($label['audio']) ? " and {$label['audio']}" : '').($accessories ? ', and includes a '.strtolower($accessories) : '').'. '
                    .'Every unit carries a serial number on its box label that can be used to verify the warranty online.',
                'features' => $label['features'] ?? array_values(array_filter([
                    "{$label['cpu']} processor",
                    "{$label['memory']} memory and {$label['storage']} storage",
                    $isAio ? "{$label['display_screen']} display" : null,
                    $connectivity ?: null,
                    $accessories ? "{$accessories} included" : null,
                    "{$months}-month warranty, verifiable by serial number",
                ])),
                'image_alt' => "{$label['name']} – {$categoryNames[$label['category']]}",
                'warranty_info' => "{$months}-month Huaiwen warranty covering manufacturing defects in parts and workmanship under normal use. Physical damage caused by misuse is not covered. The warranty is linked to the serial number printed on the box label and can be verified on the Warranty Check page.",
                'default_warranty_months' => $months,
                'status' => ProductStatus::Published,
                'is_featured' => (bool) ($label['featured'] ?? false),
                'sort_order' => $i + 1,
                'meta_title' => $label['meta_title'] ?? "{$label['name']} – {$label['cpu']}, {$label['memory']}, {$label['storage']}",
                'meta_description' => $label['meta_description'] ?? "Huaiwen {$label['model_number']} {$type}: {$summary}, {$connectivity}. Check specifications and verify warranty by serial number.",
            ]);

            if (! $product->published_at) {
                $product->forceFill(['published_at' => now()])->save();
            }

            $specs = array_filter([
                'Processor' => $label['cpu'],
                'Motherboard' => $label['motherboard'] ?? null,
                'Memory (RAM)' => $label['memory'],
                'Storage' => $label['storage'],
                'Graphics' => $label['graphics'] ?? null,
                'Display' => $label['display_screen'] ?? null,
                'Operating System' => $label['operating_system'] ?? null,
                'Connectivity' => $connectivity ?: null,
                'Ports' => $label['ports'] ?? null,
                'Power Supply' => $label['power_supply'] ?? null,
                'Audio' => $label['audio'] ?? null,
                'Included Accessories' => $accessories,
                'Color' => $label['product_color'] ?? null,
                'Dimensions' => $label['dimensions'] ?? null,
                'Weight' => $label['weight'] ?? null,
                'Made In' => $label['made_in'] ?? null,
                'EAN / Barcode' => $label['ean'] ?? null,
            ]);
            $highlight = $label['highlight'] ?? ['Processor', 'Memory (RAM)', 'Storage', 'Display'];

            $product->specifications()->delete();
            $order = 0;
            foreach ($specs as $name => $value) {
                $product->specifications()->create([
                    'specification_attribute_id' => $attributes[$name] ?? null,
                    'label' => $name,
                    'value' => $value,
                    'is_highlight' => in_array($name, $highlight, true),
                    'sort_order' => ++$order,
                ]);
            }

            $this->attachImage($product, $images);
            $this->attachGallery($product, $images);
        }

        $this->command?->info('Huaiwen products seeded: '.count($this->labels()).'.');
    }

    /** Remove the sample products/serials of the previous seeder version (only if no real serials use them). */
    protected function removeLegacyProducts(ProductService $productService): void
    {
        SerialNumber::where('serial_number', 'like', 'HWS-%')
            ->where('notes', 'like', 'SAMPLE%')
            ->each(fn (SerialNumber $s) => $s->delete());

        Product::whereIn('model_number', self::LEGACY_MODELS)
            ->whereDoesntHave('serialNumbers')
            ->get()
            ->each(fn (Product $p) => $productService->delete($p));
    }

    /** Gallery photos: {MODEL}-2.jpg, {MODEL}-3.jpg … (only when the product has no gallery yet). */
    protected function attachGallery(Product $product, ImageService $images): void
    {
        if ($product->images()->exists()) {
            return;
        }

        $order = 0;
        for ($n = 2; $n <= 9; $n++) {
            foreach (['webp', 'jpg', 'jpeg', 'png'] as $ext) {
                $path = $this->imageDirectory.DIRECTORY_SEPARATOR."{$product->model_number}-{$n}.{$ext}";
                if (is_file($path)) {
                    $stored = $images->storeProductImage(new UploadedFile($path, basename($path), null, null, true));
                    $product->images()->create(['path' => $stored['image'], 'thumbnail_path' => $stored['thumbnail'], 'sort_order' => ++$order]);
                    break;
                }
            }
        }

        if ($order) {
            $this->command?->line("  {$order} gallery photo(s) attached: {$product->model_number}");
        }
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
                $this->command?->line("  photo attached: {$product->model_number}");

                return;
            }
        }

        $this->command?->warn("  no photo for {$product->model_number} – add database/seeders/images/{$product->model_number}.jpg (placeholder shown)");
    }
}
