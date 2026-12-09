<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\SpecificationAttribute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seedBase();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Huaiwen Test Tower',
            'model_number' => 'hw-test-001',
            'category_id' => $this->desktopCategory()->id,
            'short_description' => 'A test product',
            'description' => 'Long description',
            'features' => ['Fast', '', 'Quiet'],
            'default_warranty_months' => 24,
            'status' => 'published',
            'is_featured' => '1',
            'specs' => [
                ['label' => 'Processor', 'value' => 'Intel Core i5', 'is_highlight' => '1'],
                ['label' => 'Custom Spec', 'value' => 'Custom value', 'is_highlight' => '0'],
                ['label' => '', 'value' => ''],
            ],
        ], $overrides);
    }

    public function test_admin_can_create_product_with_dynamic_specs_and_image(): void
    {
        $this->actingAs($this->superAdmin());

        $response = $this->post('/admin/products', $this->payload([
            'image' => UploadedFile::fake()->image('tower.jpg', 1200, 900),
        ]));

        $product = Product::firstWhere('model_number', 'HW-TEST-001');
        $this->assertNotNull($product, 'Product was not created');
        $response->assertRedirect(route('admin.products.show', $product));

        $this->assertSame('huaiwen-test-tower', $product->slug);
        $this->assertSame(['Fast', 'Quiet'], $product->features);
        $this->assertTrue($product->is_featured);
        $this->assertNotNull($product->published_at);

        $specs = $product->specifications()->get();
        $this->assertCount(2, $specs);
        $this->assertSame('Processor', $specs[0]->label);
        $this->assertTrue($specs[0]->is_highlight);
        $this->assertSame(SpecificationAttribute::where('name', 'Processor')->value('id'), $specs[0]->specification_attribute_id);
        $this->assertNull($specs[1]->specification_attribute_id);

        // Image re-encoded as WebP with thumbnail
        $this->assertStringEndsWith('.webp', $product->image_path);
        Storage::disk('public')->assertExists([$product->image_path, $product->thumbnail_path]);

        $this->get($product->url())->assertOk()->assertSee('Huaiwen Test Tower')->assertSee('Custom value');
    }

    public function test_model_number_must_be_unique_and_required_fields_validated(): void
    {
        $this->actingAs($this->superAdmin());
        $this->product(['model_number' => 'HW-TEST-001']);

        $this->post('/admin/products', $this->payload())->assertSessionHasErrors('model_number');
        $this->post('/admin/products', $this->payload(['name' => '', 'category_id' => 999, 'status' => 'bogus', 'model_number' => 'X-1']))
            ->assertSessionHasErrors(['name', 'category_id', 'status']);
    }

    public function test_upload_rejects_non_image_files(): void
    {
        $this->actingAs($this->superAdmin());

        $this->post('/admin/products', $this->payload(['image' => UploadedFile::fake()->create('evil.php', 10, 'application/x-php')]))
            ->assertSessionHasErrors('image');
        $this->post('/admin/products', $this->payload(['image' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')]))
            ->assertSessionHasErrors('image');
        $this->post('/admin/products', $this->payload(['image' => UploadedFile::fake()->image('tiny.png', 50, 50)]))
            ->assertSessionHasErrors('image');

        $this->assertSame(0, Product::count());
    }

    public function test_admin_can_edit_product_and_replace_specs(): void
    {
        $this->actingAs($this->superAdmin());
        $this->post('/admin/products', $this->payload());
        $product = Product::firstWhere('model_number', 'HW-TEST-001');

        $this->put("/admin/products/{$product->slug}", $this->payload([
            'name' => 'Renamed Tower',
            'slug' => 'renamed-tower',
            'status' => 'draft',
            'specs' => [['label' => 'RAM', 'value' => '32GB']],
        ]))->assertRedirect();

        $product->refresh();
        $this->assertSame('Renamed Tower', $product->name);
        $this->assertSame('renamed-tower', $product->slug);
        $this->assertFalse($product->isPublished());
        $this->assertSame(['RAM'], $product->specifications()->pluck('label')->all());
        $this->assertDatabaseHas('activity_logs', ['action' => 'updated', 'subject_id' => $product->id]);

        // Drafts are hidden from the public
        $this->post('/admin/logout');
        $this->get('/products/renamed-tower')->assertNotFound();
    }

    public function test_admin_can_delete_product_and_its_image(): void
    {
        $this->actingAs($this->superAdmin());
        $this->post('/admin/products', $this->payload(['image' => UploadedFile::fake()->image('a.png', 800, 600)]));
        $product = Product::firstWhere('model_number', 'HW-TEST-001');
        $path = $product->image_path;

        $this->delete("/admin/products/{$product->slug}")->assertRedirect(route('admin.products.index'));

        $this->assertModelMissing($product);
        $this->assertDatabaseCount('product_specifications', 0);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_product_with_serial_numbers_cannot_be_deleted(): void
    {
        $this->actingAs($this->superAdmin());
        $product = $this->product();
        $this->serial('HWDEL0001', '2026-01-01', 24, ['product_id' => $product->id]);

        $this->delete("/admin/products/{$product->slug}")->assertSessionHas('error');
        $this->assertModelExists($product);
    }

    public function test_roles_without_permission_cannot_manage_products(): void
    {
        $this->actingAs($this->userWithRole('warranty-staff'));

        $this->get('/admin/products')->assertForbidden();
        $this->post('/admin/products', $this->payload())->assertForbidden();
        $this->get('/admin/serial-numbers')->assertOk();
    }

    public function test_category_crud_and_protection(): void
    {
        $this->actingAs($this->superAdmin());

        $this->post('/admin/categories', ['name' => 'Gaming PC', 'is_active' => '1'])->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('product_categories', ['slug' => 'gaming-pc']);

        $this->put('/admin/categories/gaming-pc', ['name' => 'Gaming PC Pro', 'slug' => 'gaming-pc-pro', 'is_active' => '0'])->assertRedirect();
        $this->assertDatabaseHas('product_categories', ['slug' => 'gaming-pc-pro', 'is_active' => false]);
        $this->get('/products/category/gaming-pc-pro')->assertNotFound();

        $this->product(); // in desktop-pc
        $this->delete('/admin/categories/desktop-pc')->assertSessionHas('error');
        $this->delete('/admin/categories/gaming-pc-pro')->assertSessionHas('success');
    }

    public function test_specification_attribute_crud(): void
    {
        $this->actingAs($this->superAdmin());

        $this->post('/admin/specifications', ['name' => 'Chassis', 'group' => 'Physical', 'is_default' => '1'])->assertRedirect();
        $attr = SpecificationAttribute::firstWhere('name', 'Chassis');
        $this->post('/admin/specifications', ['name' => 'Chassis'])->assertSessionHasErrors('name');
        $this->put("/admin/specifications/{$attr->id}", ['name' => 'Chassis Type'])->assertRedirect();
        $this->delete("/admin/specifications/{$attr->id}")->assertRedirect();
        $this->assertModelMissing($attr);
    }
}
