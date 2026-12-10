<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        return $this->listing($request);
    }

    public function category(Request $request, ProductCategory $category): View
    {
        abort_unless($category->is_active, 404);

        return $this->listing($request, $category);
    }

    protected function listing(Request $request, ?ProductCategory $category = null): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'in:'.implode(',', array_keys(Product::SORT_OPTIONS))],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $products = Product::query()
            ->published()
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->search($filters['q'] ?? null)
            ->with(['category', 'specifications'])
            ->sorted($filters['sort'] ?? null)
            ->paginate((int) config('huaiwen.products_per_page', 12))
            ->withQueryString();

        $categories = ProductCategory::query()->active()->ordered()
            ->withCount(['products as published_count' => fn ($q) => $q->published()])
            ->get();

        $canonical = $category ? $category->url() : route('products.index');
        if ($products->currentPage() > 1) {
            $canonical .= '?page='.$products->currentPage();
        }

        if ($category) {
            seo()->title($category->meta_title ?: "{$category->name} – Huaiwen {$category->name} Products", raw: false)
                ->description($category->meta_description ?: $category->description)
                ->breadcrumbs(['Products' => route('products.index'), $category->name => $category->url()]);
        } else {
            seo()->title('Products – Desktop PC & All-in-One PC Catalog')
                ->description('Browse the full Huaiwen PC product catalog: desktop computers, all-in-one PCs and accessories with detailed specifications and warranty information.')
                ->breadcrumbs(['Products' => route('products.index')]);
        }
        seo()->canonical($canonical);

        // Filtered/search result pages should not compete with the canonical catalog.
        if (! empty($filters['q']) || ! empty($filters['sort'])) {
            seo()->robots('noindex, follow');
        }

        return view('pages.products.index', [
            'products' => $products,
            'categories' => $categories,
            'currentCategory' => $category,
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, Product $product): View
    {
        $isPreview = ! $product->isPublished();
        abort_if($isPreview && ! $request->user()?->can('products.manage'), 404);

        $product->load(['category', 'specifications', 'images']);

        $related = Product::query()->published()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->with(['category', 'specifications'])
            ->sorted('featured')
            ->take(3)
            ->get();

        seo()->title($product->meta_title ?: "{$product->name} ({$product->model_number})")
            ->description($product->meta_description ?: ($product->short_description ?: $product->description))
            ->canonical($product->url())
            ->image($product->imageUrl(), $product->imageAltText())
            ->type('product')
            ->breadcrumbs([
                'Products' => route('products.index'),
                $product->category->name => $product->category->url(),
                $product->name => $product->url(),
            ])
            ->addSchema($this->productSchema($product));

        if ($isPreview) {
            seo()->noindex();
        }

        return view('pages.products.show', compact('product', 'related', 'isPreview'));
    }

    /** Product structured data — only facts visible on the page (no price, rating or reviews). */
    protected function productSchema(Product $product): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'image' => array_column($product->galleryImages(), 'url'),
            'description' => $product->short_description ?: str(strip_tags((string) $product->description))->limit(300)->toString(),
            'sku' => $product->model_number,
            'mpn' => $product->model_number,
            'model' => $product->model_number,
            'category' => $product->category->name,
            'url' => $product->url(),
            'brand' => ['@type' => 'Brand', 'name' => setting('company_name', 'Huaiwen PC')],
            'manufacturer' => ['@id' => url('/').'#organization'],
            'additionalProperty' => $product->specifications->map(fn ($s) => [
                '@type' => 'PropertyValue', 'name' => $s->label, 'value' => $s->value,
            ])->values()->all() ?: null,
        ]);
    }
}
