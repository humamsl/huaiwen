<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\SerialNumber;
use Database\Seeders\HuaiwenProductSeeder;
use Database\Seeders\HuaiwenSerialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HuaiwenSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_seeder_follows_box_label_and_is_idempotent(): void
    {
        Storage::fake('public');

        $this->seed(HuaiwenProductSeeder::class);
        $this->seed(HuaiwenProductSeeder::class);

        $this->assertSame(6, Product::count());
        $product = Product::firstWhere('model_number', 'MA008');
        $this->assertTrue($product->isPublished());
        $this->assertSame('all-in-one-pc', $product->category->slug);
        $this->assertSame(12, $product->default_warranty_months);
        $this->assertNotNull($product->image_path, 'MA008.jpg in database/seeders/images should be attached');
        Storage::disk('public')->assertExists([$product->image_path, $product->thumbnail_path]);
        $this->assertSame(2, $product->images()->count(), 'MA008-2 and MA008-3 should be attached as gallery photos');

        $specs = $product->specifications()->pluck('value', 'label');
        $this->assertSame('Intel Core i7-6600U', $specs['Processor']);
        $this->assertSame('16GB DDR3', $specs['Memory (RAM)']);
        $this->assertSame('512GB SSD', $specs['Storage']);
        $this->assertSame('23.8 inch', $specs['Display']);
        $this->assertSame('White', $specs['Color']);
        $this->assertSame('6975318851092', $specs['EAN / Barcode']);

        $this->get($product->url())->assertOk()->assertSee('MA008')->assertSee('Built-In Wi-Fi Module');
    }

    public function test_store_listing_products_are_seeded_with_photos_and_specs(): void
    {
        Storage::fake('public');

        $this->seed(HuaiwenProductSeeder::class);

        $expected = [
            'HW-AIO-I5' => ['all-in-one-pc', 12, 2],
            'HW-AIO-PRO' => ['all-in-one-pc', 24, 2],
            'HW-AIO-UPS' => ['all-in-one-pc', 12, 0],
            'HW-MINI-PC' => ['desktop-pc', 36, 2],
            'HW-GMG-X99' => ['desktop-pc', 36, 2],
        ];

        foreach ($expected as $model => [$category, $months, $gallery]) {
            $product = Product::firstWhere('model_number', $model);
            $this->assertNotNull($product, "{$model} should be seeded");
            $this->assertTrue($product->isPublished());
            $this->assertSame($category, $product->category->slug);
            $this->assertSame($months, $product->default_warranty_months);
            $this->assertNotNull($product->image_path, "{$model}.jpg should be attached");
            $this->assertSame($gallery, $product->images()->count(), "{$model} gallery photos");
            $this->get($product->url())->assertOk()->assertSee($product->name);
        }

        $x99 = Product::firstWhere('model_number', 'HW-GMG-X99')->specifications()->get()->keyBy('label');
        $this->assertSame('Intel X79 / X99 chipset', $x99['Motherboard']->value);
        $this->assertTrue($x99['Graphics']->is_highlight);
        $this->assertSame('Wi-Fi and Bluetooth', $x99['Connectivity']->value);

        $this->get('/products')->assertOk()
            ->assertSee('Huaiwen All-in-One PC 23.8&quot; MA008', false)
            ->assertSee('Huaiwen Gaming Desktop PC X99');
    }

    public function test_serial_seeder_registers_label_serial_and_warranty(): void
    {
        Storage::fake('public');
        $this->travelTo('2026-12-10');
        $this->seed(HuaiwenSerialSeeder::class);

        $serial = SerialNumber::with('warranty', 'product')->firstWhere('serial_number', 'MA008260731022');
        $this->assertNotNull($serial);
        $this->assertSame('MA008', $serial->product->model_number);
        $this->assertSame('2026-07-31', $serial->warranty->start_date->toDateString());
        $this->assertSame('2027-07-31', $serial->warranty->end_date->toDateString());

        $this->post('/warranty-check', ['serial_number' => 'ma008260731022'])
            ->assertOk()->assertSee('Product Verification Successful')->assertSee('ACTIVE')
            ->assertSee('Intel Core i7-6600U')->assertDontSee('Manufactured Date');
    }

    public function test_legacy_sample_data_is_removed_but_products_with_real_serials_are_kept(): void
    {
        Storage::fake('public');
        $old = $this->product(['model_number' => 'HW-AIO-C24']);
        $this->serial('HWS-AC24-2026-0001', '2026-01-01', 12, ['product_id' => $old->id, 'notes' => 'SAMPLE – contoh data']);

        $this->seed(HuaiwenProductSeeder::class);

        $this->assertModelMissing($old);
        $this->assertDatabaseMissing('serial_numbers', ['serial_number' => 'HWS-AC24-2026-0001']);

        $kept = $this->product(['model_number' => 'HW-AIO-C24']);
        $this->serial('REAL0001', '2026-01-01', 12, ['product_id' => $kept->id]);

        $this->seed(HuaiwenProductSeeder::class);

        $this->assertModelExists($kept);
        $this->assertDatabaseHas('serial_numbers', ['serial_number' => 'REAL0001']);
    }

    public function test_product_photo_is_picked_up_from_images_folder(): void
    {
        Storage::fake('public');
        $dir = sys_get_temp_dir().'/hw-seed-'.uniqid();
        mkdir($dir);
        imagejpeg(imagecreatetruecolor(800, 600), $dir.'/MA008.jpg');

        $seeder = new HuaiwenProductSeeder;
        $seeder->imageDirectory = $dir;
        $this->app->call([$seeder, 'run']);

        $product = Product::firstWhere('model_number', 'MA008');
        $this->assertStringEndsWith('.webp', $product->image_path);
        Storage::disk('public')->assertExists([$product->image_path, $product->thumbnail_path]);
    }
}
