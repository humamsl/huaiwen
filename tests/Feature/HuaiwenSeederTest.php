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

        $this->assertSame(1, Product::count());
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

    public function test_serial_seeder_registers_label_serial_and_warranty(): void
    {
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
        $old = $this->product(['model_number' => 'HW-AIO-C24']);
        $kept = $this->product(['model_number' => 'HW-AIO-PRO']);
        $this->serial('HWS-AC24-2026-0001', '2026-01-01', 12, ['product_id' => $old->id, 'notes' => 'SAMPLE – contoh data']);
        $this->serial('REAL0001', '2026-01-01', 12, ['product_id' => $kept->id]);

        $this->seed(HuaiwenProductSeeder::class);

        $this->assertModelMissing($old);
        $this->assertModelExists($kept);
        $this->assertDatabaseMissing('serial_numbers', ['serial_number' => 'HWS-AC24-2026-0001']);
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
