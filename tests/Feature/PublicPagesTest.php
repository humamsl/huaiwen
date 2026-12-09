<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\SerialNumber;
use App\Models\WarrantyRecord;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
        $this->seed(DemoDataSeeder::class);
    }

    public function test_main_pages_render(): void
    {
        $this->get('/')->assertOk()->assertSee('Powering Your Digital Future')->assertSee('Explore Products')
            ->assertSee('Check Warranty')->assertSee('Verify Your Product Warranty')->assertSee('Why choose Huaiwen PC');
        $this->get('/products')->assertOk()->assertSee('Huaiwen PC Products');
        $this->get('/about-us')->assertOk()->assertSee('Our Vision')->assertSee('Our Mission');
        $this->get('/contact-us')->assertOk()->assertSee('Email Support');
    }

    public function test_catalog_filters_search_sort_and_pagination(): void
    {
        $this->get('/products/category/all-in-one-pc')->assertOk()
            ->assertSee('Lumina A24')->assertDontSee('Vertex D3');

        $this->get('/products?q=HW-AIO-002')->assertOk()->assertSee('Lumina A27 Pro')->assertDontSee('Lumina A22');

        $names = $this->get('/products?sort=name_desc')->assertOk()->viewData('products')->pluck('name')->all();
        $sorted = $names;
        rsort($sorted);
        $this->assertSame($sorted, $names);

        Product::factory()->count(12)->create(['category_id' => Product::first()->category_id]);
        $this->get('/products')->assertSee('?page=2', false);
        $this->get('/products?page=2')->assertOk()->assertSee('<link rel="canonical" href="'.url('/products').'?page=2">', false);
        $this->get('/products?sort=invalid')->assertSessionHasErrors('sort');
    }

    public function test_product_detail_shows_specs_features_and_warranty(): void
    {
        $product = Product::firstWhere('model_number', 'HW-PC-001');

        $this->get($product->url())->assertOk()
            ->assertSee('HW-PC-001')
            ->assertSee('Full Specifications')
            ->assertSee('Intel Core i5-12400')
            ->assertSee('Key Features')
            ->assertSee('Warranty Information')
            ->assertSee('Contact Support');
    }

    public function test_demo_data_meets_requirements(): void
    {
        $this->assertSame(3, Product::whereHas('category', fn ($q) => $q->where('slug', 'desktop-pc'))->count());
        $this->assertSame(3, Product::whereHas('category', fn ($q) => $q->where('slug', 'all-in-one-pc'))->count());
        $this->assertGreaterThanOrEqual(10, SerialNumber::count());
        $this->assertGreaterThan(0, WarrantyRecord::active()->count());
        $this->assertGreaterThan(0, WarrantyRecord::expired()->count());
        $this->assertGreaterThan(0, WarrantyRecord::pending()->count());
        $this->assertTrue(Product::all()->every(fn ($p) => str_contains($p->name, '(Demo)')));
    }
}
