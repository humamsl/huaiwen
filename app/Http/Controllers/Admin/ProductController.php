<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SpecificationAttribute;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;

class ProductController extends Controller
{
    public function __construct(protected ProductService $service) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:draft,published'],
        ]);

        $products = Product::query()
            ->with('category')
            ->withCount('serialNumbers')
            ->search($filters['q'] ?? null)
            ->when($filters['category'] ?? null, fn ($q, $c) => $q->where('category_id', $c))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        $categories = ProductCategory::ordered()->get(['id', 'name']);

        return view('admin.products.index', compact('products', 'categories', 'filters'));
    }

    public function create(): View
    {
        $product = new Product([
            'status' => ProductStatus::Draft,
            'default_warranty_months' => 24,
            'warranty_info' => "Standard warranty covers manufacturing defects in parts and workmanship under normal use.\nWarranty is valid with a registered serial number. Physical damage, liquid damage and unauthorised repairs are not covered.",
        ]);

        $defaults = SpecificationAttribute::ordered()->where('is_default', true)->get()
            ->map(fn ($a) => ['label' => $a->name, 'value' => '', 'is_highlight' => false, 'placeholder' => $a->placeholder]);

        return $this->form($product, $defaults->all());
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        try {
            $product = $this->service->save(new Product, $request->validated(), $request->file('image'), false, (array) $request->file('gallery', []));
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['image' => $e->getMessage()]);
        }

        return redirect()->route('admin.products.show', $product)->with('success', 'Product created successfully.');
    }

    public function show(Product $product): View
    {
        $product->load(['category', 'specifications', 'images'])->loadCount('serialNumbers');
        $serials = $product->serialNumbers()->with('warranty')->latest()->take(10)->get();

        return view('admin.products.show', compact('product', 'serials'));
    }

    public function edit(Product $product): View
    {
        $product->load(['specifications', 'images']);
        $specs = $product->specifications->map(fn ($s) => [
            'label' => $s->label, 'value' => $s->value, 'is_highlight' => $s->is_highlight, 'placeholder' => '',
        ]);

        return $this->form($product, $specs->all());
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        try {
            $this->service->save($product, $request->validated(), $request->file('image'), $request->boolean('remove_image'),
                (array) $request->file('gallery', []), array_map('intval', (array) $request->input('remove_gallery', [])));
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['image' => $e->getMessage()]);
        }

        return redirect()->route('admin.products.show', $product)->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $response = Gate::inspect('delete', $product);
        if ($response->denied()) {
            return back()->with('error', $response->message() ?: 'This product cannot be deleted.');
        }

        $this->service->delete($product);

        return redirect()->route('admin.products.index')->with('success', 'Product deleted.');
    }

    protected function form(Product $product, array $specs): View
    {
        $specs = old('specs', $specs);

        return view('admin.products.form', [
            'product' => $product,
            'categories' => ProductCategory::ordered()->get(['id', 'name']),
            'attributes' => SpecificationAttribute::ordered()->get(['name', 'placeholder']),
            'specs' => array_values($specs),
            'features' => array_values(old('features', $product->features ?? [])),
        ]);
    }
}
