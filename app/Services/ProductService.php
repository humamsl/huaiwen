<?php

namespace App\Services;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\SpecificationAttribute;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductService
{
    public function __construct(protected ImageService $images) {}

    /**
     * @param  list<UploadedFile>  $gallery  new gallery photos to append
     * @param  list<int>  $removeGallery  ids of gallery photos to remove
     */
    public function save(Product $product, array $data, ?UploadedFile $image = null, bool $removeImage = false, array $gallery = [], array $removeGallery = []): Product
    {
        $newImage = $image ? $this->images->storeProductImage($image) : null;
        $oldPaths = [$product->image_path, $product->thumbnail_path];
        $newGallery = [];
        $removedGalleryPaths = [];

        try {
            foreach ($gallery as $file) {
                $newGallery[] = $this->images->storeProductImage($file);
            }

            DB::transaction(function () use ($product, $data, $newImage, $removeImage, $newGallery, $removeGallery, &$removedGalleryPaths) {
                $status = ProductStatus::from($data['status']);

                $product->fill([
                    'category_id' => $data['category_id'],
                    'name' => $data['name'],
                    'slug' => $this->uniqueSlug($data['slug'] ?: $data['name'], $product->id),
                    'model_number' => strtoupper(trim($data['model_number'])),
                    'short_description' => $data['short_description'] ?? null,
                    'description' => $data['description'] ?? null,
                    'features' => array_values(array_filter(array_map('trim', $data['features'] ?? []))),
                    'image_alt' => $data['image_alt'] ?? null,
                    'warranty_info' => $data['warranty_info'] ?? null,
                    'default_warranty_months' => (int) $data['default_warranty_months'],
                    'status' => $status,
                    'is_featured' => (bool) ($data['is_featured'] ?? false),
                    'sort_order' => (int) ($data['sort_order'] ?? 0),
                    'meta_title' => $data['meta_title'] ?? null,
                    'meta_description' => $data['meta_description'] ?? null,
                ]);

                if ($status === ProductStatus::Published && ! $product->published_at) {
                    $product->published_at = now();
                }

                if ($newImage) {
                    $product->image_path = $newImage['image'];
                    $product->thumbnail_path = $newImage['thumbnail'];
                } elseif ($removeImage) {
                    $product->image_path = null;
                    $product->thumbnail_path = null;
                }

                $product->save();
                $this->syncSpecifications($product, $data['specs'] ?? []);
                $removedGalleryPaths = $this->syncGallery($product, $newGallery, $removeGallery);
            });
        } catch (\Throwable $e) {
            if ($newImage) {
                $this->images->delete($newImage['image'], $newImage['thumbnail']);
            }
            foreach ($newGallery as $stored) {
                $this->images->delete($stored['image'], $stored['thumbnail']);
            }
            throw $e;
        }

        if ($newImage || $removeImage) {
            $this->images->delete(...$oldPaths);
        }
        if ($removedGalleryPaths) {
            $this->images->delete(...$removedGalleryPaths);
        }

        $this->flushPublicCaches();

        return $product;
    }

    /**
     * Append new gallery photos and remove the selected ones.
     *
     * @return list<string|null> storage paths of removed photos (deleted after commit)
     */
    protected function syncGallery(Product $product, array $newGallery, array $removeIds): array
    {
        $removed = $product->images()->whereKey($removeIds)->get();
        if ($removed->isNotEmpty()) {
            $product->images()->whereKey($removed->modelKeys())->delete();
        }

        $order = (int) $product->images()->max('sort_order');
        foreach ($newGallery as $stored) {
            $product->images()->create(['path' => $stored['image'], 'thumbnail_path' => $stored['thumbnail'], 'sort_order' => ++$order]);
        }

        return $removed->flatMap(fn ($i) => [$i->path, $i->thumbnail_path])->all();
    }

    public function delete(Product $product): void
    {
        $paths = [$product->image_path, $product->thumbnail_path,
            ...$product->images()->get()->flatMap(fn ($i) => [$i->path, $i->thumbnail_path])->all()];
        $product->delete();
        $this->images->delete(...$paths);
        $this->flushPublicCaches();
    }

    /** Replace the product's specification rows with the submitted (ordered) rows. */
    protected function syncSpecifications(Product $product, array $rows): void
    {
        $attributes = SpecificationAttribute::query()->pluck('id', 'name')
            ->mapWithKeys(fn ($id, $name) => [mb_strtolower($name) => $id]);

        $product->specifications()->delete();

        $order = 0;
        foreach ($rows as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            $value = trim((string) ($row['value'] ?? ''));
            if ($label === '' || $value === '') {
                continue;
            }

            $product->specifications()->create([
                'specification_attribute_id' => $attributes[mb_strtolower($label)] ?? null,
                'label' => $label,
                'value' => $value,
                'is_highlight' => ! empty($row['is_highlight']),
                'sort_order' => ++$order,
            ]);
        }
    }

    public function uniqueSlug(string $value, ?int $ignoreId = null): string
    {
        $base = Str::slug($value) ?: 'product';
        $slug = $base;
        $i = 2;
        while (Product::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function flushPublicCaches(): void
    {
        Cache::forget('sitemap.xml');
        Cache::forget('home.featured');
        Cache::forget('nav.categories');
    }
}
