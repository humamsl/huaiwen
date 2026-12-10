<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductGalleryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seedBase();
        $this->actingAs($this->superAdmin());
    }

    private function payload(Product $product, array $extra = []): array
    {
        return array_merge([
            'name' => $product->name,
            'slug' => $product->slug,
            'model_number' => $product->model_number,
            'category_id' => $product->category_id,
            'default_warranty_months' => 12,
            'status' => 'published',
        ], $extra);
    }

    public function test_admin_can_upload_and_remove_gallery_photos(): void
    {
        $product = $this->product(['slug' => 'gallery-pc']);

        $this->put('/admin/products/gallery-pc', $this->payload($product, [
            'gallery' => [UploadedFile::fake()->image('a.jpg', 800, 600), UploadedFile::fake()->image('b.png', 600, 600)],
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $photos = $product->images()->get();
        $this->assertCount(2, $photos);
        $this->assertSame([1, 2], $photos->pluck('sort_order')->all());
        Storage::disk('public')->assertExists([$photos[0]->path, $photos[0]->thumbnail_path, $photos[1]->path]);
        $this->assertStringEndsWith('.webp', $photos[0]->path);

        $this->get('/admin/products/gallery-pc/edit')->assertOk()->assertSee('Photo Gallery')->assertSee('remove_gallery[]', false);

        $removedPath = $photos[0]->path;
        $this->put('/admin/products/gallery-pc', $this->payload($product, ['remove_gallery' => [$photos[0]->id]]))->assertSessionHasNoErrors();

        $this->assertSame([$photos[1]->id], $product->images()->pluck('id')->all());
        Storage::disk('public')->assertMissing($removedPath);
    }

    public function test_gallery_is_limited_and_validated(): void
    {
        $product = $this->product(['slug' => 'gallery-pc']);
        for ($i = 0; $i < 8; $i++) {
            $product->images()->create(['path' => "products/x{$i}.webp", 'sort_order' => $i]);
        }

        $this->put('/admin/products/gallery-pc', $this->payload($product, ['gallery' => [UploadedFile::fake()->image('c.jpg', 800, 600)]]))
            ->assertSessionHasErrors('gallery');
        $this->put('/admin/products/gallery-pc', $this->payload($product, [
            'remove_gallery' => [$product->images()->value('id')],
            'gallery' => [UploadedFile::fake()->create('evil.php', 5, 'application/x-php')],
        ]))->assertSessionHasErrors('gallery.0');
        $this->assertSame(8, $product->images()->count());
    }

    public function test_removing_another_products_photo_is_ignored(): void
    {
        $product = $this->product(['slug' => 'gallery-pc']);
        $other = $this->product();
        $foreign = $other->images()->create(['path' => 'products/foreign.webp', 'sort_order' => 1]);

        $this->put('/admin/products/gallery-pc', $this->payload($product, ['remove_gallery' => [$foreign->id]]))->assertSessionHasNoErrors();
        $this->assertModelExists($foreign);
    }

    public function test_public_page_shows_gallery_and_schema_lists_all_photos(): void
    {
        $product = $this->product(['slug' => 'gallery-pc', 'name' => 'Gallery PC']);
        $product->images()->create(['path' => 'products/g1.webp', 'thumbnail_path' => 'products/g1-thumb.webp', 'sort_order' => 1]);

        $html = $this->get('/products/gallery-pc')->assertOk()
            ->assertSee('aria-label="Product photos"', false)
            ->assertSee('Next photo')
            ->assertSee(Storage::disk('public')->url('products/g1-thumb.webp'))
            ->getContent();

        preg_match('#<script type="application/ld\+json">(\{"@context":"https://schema.org","@type":"Product".*?)</script>#s', $html, $m);
        $schema = json_decode($m[1], true);
        $this->assertCount(2, $schema['image']);
    }

    public function test_deleting_product_removes_gallery_files(): void
    {
        $product = $this->product(['slug' => 'gallery-pc']);
        $this->put('/admin/products/gallery-pc', $this->payload($product, ['gallery' => [UploadedFile::fake()->image('a.jpg', 800, 600)]]));
        $path = $product->images()->value('path');

        $this->delete('/admin/products/gallery-pc')->assertRedirect();
        Storage::disk('public')->assertMissing($path);
        $this->assertSame(0, ProductImage::count());
    }
}
