<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\SerialNumber;
use App\Models\WarrantyRecord;
use Database\Seeders\HuaiwenProductSeeder;
use Database\Seeders\HuaiwenSerialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HuaiwenSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_seeder_creates_published_products_and_is_idempotent(): void
    {
        Storage::fake('public');

        $this->seed(HuaiwenProductSeeder::class);
        $this->seed(HuaiwenProductSeeder::class);

        $this->assertSame(6, Product::count());
        $this->assertSame(4, Product::whereHas('category', fn ($q) => $q->where('slug', 'all-in-one-pc'))->count());
        $this->assertSame(2, Product::whereHas('category', fn ($q) => $q->where('slug', 'desktop-pc'))->count());
        $this->assertTrue(Product::all()->every->isPublished());

        $pro = Product::firstWhere('model_number', 'HW-AIO-PRO');
        $this->assertSame(24, $pro->default_warranty_months);
        $this->assertGreaterThan(5, $pro->specifications()->count());

        $this->get('/products')->assertOk()->assertSee('Huaiwen All-in-One PC Pro')->assertSee('Huaiwen Gaming Desktop PC X99');
        $this->get('/products/huaiwen-gaming-desktop-pc-x99')->assertOk()->assertSee('Intel X79 / X99 chipset');
    }

    public function test_product_images_are_picked_up_from_the_images_folder(): void
    {
        Storage::fake('public');
        $dir = sys_get_temp_dir().'/hw-seed-'.uniqid();
        mkdir($dir);
        $img = imagecreatetruecolor(800, 600);
        imagejpeg($img, $dir.'/HW-AIO-C24.jpg');

        $seeder = new HuaiwenProductSeeder;
        $seeder->imageDirectory = $dir;
        $this->app->call([$seeder, 'run']);

        $product = Product::firstWhere('model_number', 'HW-AIO-C24');
        $this->assertStringEndsWith('.webp', $product->image_path);
        Storage::disk('public')->assertExists([$product->image_path, $product->thumbnail_path]);
        $this->assertNull(Product::firstWhere('model_number', 'HW-AIO-I5')->image_path);
    }

    public function test_sample_serials_have_mixed_statuses_and_no_customer_data(): void
    {
        $this->seed(HuaiwenSerialSeeder::class);

        $this->assertSame(11, SerialNumber::count());
        $this->assertGreaterThan(0, WarrantyRecord::active()->count());
        $this->assertGreaterThan(0, WarrantyRecord::expired()->count());
        $this->assertGreaterThan(0, WarrantyRecord::pending()->count());
        $this->assertSame(0, SerialNumber::whereNotNull('customer_name')->count());

        $this->post('/warranty-check', ['serial_number' => 'hws-x99-2026-0001'])
            ->assertOk()->assertSee('Product Verification Successful')->assertSee('Huaiwen Gaming Desktop PC X99');
    }
}
