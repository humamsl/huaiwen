<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductCategory extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'name', 'slug', 'tagline', 'description', 'icon', 'sort_order', 'is_active', 'meta_title', 'meta_description',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id');
    }

    public function publishedProducts(): HasMany
    {
        return $this->products()->published();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function url(): string
    {
        return route('products.category', $this);
    }

    public function iconName(): string
    {
        return $this->icon ?: 'monitor';
    }

    /** Illustration shown for this category (and its products without a photo). */
    public function placeholderImage(): string
    {
        $slug = (string) $this->slug;

        return match (true) {
            str_contains($slug, 'all-in-one'), str_contains($slug, 'aio') => 'images/placeholders/aio.svg',
            str_contains($slug, 'accessor') => 'images/placeholders/accessories.svg',
            default => 'images/placeholders/desktop.svg',
        };
    }
}
