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
 * Product photos (optional) in database/seeders/images/:
 *   main photo     {MODEL}.jpg|png|webp     e.g. MA008.jpg
 *   gallery photos {MODEL}-2.jpg … -9.jpg   e.g. MA008-2.jpg, MA008-3.jpg
 *
 * Safe to run more than once: products are matched on model number and updated.
 * A product that already has a main photo / gallery (e.g. uploaded in Admin) keeps it.
 */
class HuaiwenProductSeeder extends Seeder
{
    /** Model numbers created by the earlier version of this seeder – removed on run. */
    public const LEGACY_MODELS = ['HW-AIO-C24', 'HW-AIO-I5', 'HW-AIO-PRO', 'HW-AIO-UPS', 'HW-MINI-PC', 'HW-GMG-X99'];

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

            // ── Produk berikutnya: salin blok di atas lalu isi dari labelnya ─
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

            $product = Product::updateOrCreate(['model_number' => $label['model_number']], [
                'category_id' => $categories[$label['category']],
                'name' => $label['name'],
                'slug' => str($label['name'])->slug()->toString(),
                'short_description' => "Huaiwen {$type} with {$summary}.",
                'description' => "The {$label['name']} is a {$type} from Huaiwen PC powered by an {$label['cpu']} with {$label['memory']} memory and {$label['storage']} storage".($isAio ? ", built into a {$label['display_screen']} screen" : '').".\n\n"
                    ."It comes with a {$label['wifi']}, {$label['lan']} LAN and {$label['audio']}".($label['keyboard_mouse'] === 'Yes' ? ', and includes a keyboard and mouse' : '').'. '
                    .'Every unit carries a serial number on its box label that can be used to verify the warranty online.',
                'features' => array_values(array_filter([
                    "{$label['cpu']} processor",
                    "{$label['memory']} memory and {$label['storage']} storage",
                    $isAio ? "{$label['display_screen']} display" : null,
                    "{$label['wifi']} and {$label['lan']} LAN",
                    $label['keyboard_mouse'] === 'Yes' ? 'Keyboard and mouse included' : null,
                    "{$months}-month warranty, verifiable by serial number",
                ])),
                'image_alt' => "{$label['name']} – {$categoryNames[$label['category']]}",
                'warranty_info' => "{$months}-month Huaiwen warranty covering manufacturing defects in parts and workmanship under normal use. Physical damage caused by misuse is not covered. The warranty is linked to the serial number printed on the box label and can be verified on the Warranty Check page.",
                'default_warranty_months' => $months,
                'status' => ProductStatus::Published,
                'is_featured' => (bool) ($label['featured'] ?? false),
                'sort_order' => $i + 1,
                'meta_title' => "{$label['name']} – {$label['cpu']}, {$label['memory']}, {$label['storage']}",
                'meta_description' => "Huaiwen {$label['model_number']} {$type}: {$summary}, {$label['wifi']}, {$label['lan']} LAN. Check specifications and verify warranty by serial number.",
            ]);

            if (! $product->published_at) {
                $product->forceFill(['published_at' => now()])->save();
            }

            $specs = array_filter([
                'Processor' => $label['cpu'],
                'Memory (RAM)' => $label['memory'],
                'Storage' => $label['storage'],
                'Graphics' => $label['graphics'],
                'Display' => $isAio ? $label['display_screen'] : null,
                'Connectivity' => "{$label['wifi']}, {$label['lan']} LAN",
                'Audio' => $label['audio'],
                'Included Accessories' => $label['keyboard_mouse'] === 'Yes' ? 'Keyboard and mouse' : null,
                'Color' => $label['product_color'],
                'Made In' => $label['made_in'],
                'EAN / Barcode' => $label['ean'] ?? null,
            ]);

            $product->specifications()->delete();
            $order = 0;
            foreach ($specs as $name => $value) {
                $product->specifications()->create([
                    'specification_attribute_id' => $attributes[$name] ?? null,
                    'label' => $name,
                    'value' => $value,
                    'is_highlight' => in_array($name, ['Processor', 'Memory (RAM)', 'Storage', 'Display'], true),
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
