<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use HasFactory, LogsActivity;

    public const SORT_OPTIONS = [
        'featured' => 'Featured',
        'newest' => 'Newest',
        'name_asc' => 'Name (A–Z)',
        'name_desc' => 'Name (Z–A)',
        'model' => 'Model Number',
    ];

    protected $fillable = [
        'category_id', 'name', 'slug', 'model_number', 'short_description', 'description', 'features',
        'image_path', 'thumbnail_path', 'image_alt', 'warranty_info', 'default_warranty_months',
        'status', 'is_featured', 'sort_order', 'published_at', 'meta_title', 'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'status' => ProductStatus::class,
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
            'default_warranty_months' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    // ---------------------------------------------------------------- Relations

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function specifications(): HasMany
    {
        return $this->hasMany(ProductSpecification::class)->orderBy('sort_order')->orderBy('id');
    }

    public function highlightSpecifications(): HasMany
    {
        return $this->specifications()->where('is_highlight', true);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function serialNumbers(): HasMany
    {
        return $this->hasMany(SerialNumber::class);
    }

    // ------------------------------------------------------------------- Scopes

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Published->value);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';

        return $query->where(fn (Builder $q) => $q
            ->where('name', 'like', $like)
            ->orWhere('model_number', 'like', $like)
            ->orWhere('short_description', 'like', $like));
    }

    public function scopeSorted(Builder $query, ?string $sort): Builder
    {
        return match ($sort) {
            'newest' => $query->latest('published_at')->latest('id'),
            'name_asc' => $query->orderBy('name'),
            'name_desc' => $query->orderByDesc('name'),
            'model' => $query->orderBy('model_number'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('name'),
        };
    }

    // ------------------------------------------------------------------ Helpers

    public function isPublished(): bool
    {
        return $this->status === ProductStatus::Published;
    }

    public function url(): string
    {
        return route('products.show', $this);
    }

    public function imageUrl(): string
    {
        return $this->image_path
            ? Storage::disk('public')->url($this->image_path)
            : asset($this->placeholderImage());
    }

    public function thumbnailUrl(): string
    {
        return $this->thumbnail_path
            ? Storage::disk('public')->url($this->thumbnail_path)
            : $this->imageUrl();
    }

    /**
     * Main photo followed by gallery photos, for the product page.
     *
     * @return list<array{url: string, thumbnail: string, alt: string}>
     */
    public function galleryImages(): array
    {
        $main = [['url' => $this->imageUrl(), 'thumbnail' => $this->thumbnailUrl(), 'alt' => $this->imageAltText()]];
        $images = $this->relationLoaded('images') ? $this->images : $this->images()->get();

        return array_merge($main, $images->values()->map(fn (ProductImage $image, int $i) => [
            'url' => $image->url(),
            'thumbnail' => $image->thumbnailUrl(),
            'alt' => $image->alt ?: $this->imageAltText().' – photo '.($i + 2),
        ])->all());
    }

    public function placeholderImage(): string
    {
        $slug = (string) $this->category?->slug;

        return str_contains($slug, 'all-in-one') || str_contains($slug, 'aio')
            ? 'images/placeholders/aio.svg'
            : 'images/placeholders/desktop.svg';
    }

    public function imageAltText(): string
    {
        return $this->image_alt ?: "{$this->name} ({$this->model_number}) – Huaiwen PC";
    }

    /** Up to $limit short specs for product cards. */
    public function cardSpecs(int $limit = 3)
    {
        $specs = $this->relationLoaded('specifications') ? $this->specifications : $this->specifications()->get();
        $highlight = $specs->where('is_highlight', true);

        return ($highlight->isNotEmpty() ? $highlight : $specs)->take($limit);
    }

    public function warrantyDurationLabel(): string
    {
        return self::formatMonths($this->default_warranty_months);
    }

    public static function formatMonths(int $months): string
    {
        if ($months > 0 && $months % 12 === 0) {
            $years = intdiv($months, 12);

            return $years.' '.str('Year')->plural($years);
        }

        return $months.' '.str('Month')->plural($months);
    }

    public function activityName(): string
    {
        return "{$this->name} ({$this->model_number})";
    }
}
