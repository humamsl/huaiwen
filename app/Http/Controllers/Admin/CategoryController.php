<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\ProductCategory;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(protected ProductService $products) {}

    public function index(): View
    {
        $categories = ProductCategory::query()->ordered()
            ->withCount(['products', 'products as published_count' => fn ($q) => $q->published()])
            ->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new ProductCategory(['is_active' => true, 'icon' => 'monitor'])]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        ProductCategory::create($request->validated());
        $this->products->flushPublicCaches();

        return redirect()->route('admin.categories.index')->with('success', 'Category created.');
    }

    public function edit(ProductCategory $category): View
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(CategoryRequest $request, ProductCategory $category): RedirectResponse
    {
        $category->update($request->validated());
        $this->products->flushPublicCaches();

        return redirect()->route('admin.categories.index')->with('success', 'Category updated.');
    }

    public function destroy(ProductCategory $category): RedirectResponse
    {
        $response = Gate::inspect('delete', $category);
        if ($response->denied()) {
            return back()->with('error', $response->message() ?: 'This category cannot be deleted.');
        }

        $category->delete();
        $this->products->flushPublicCaches();

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted.');
    }
}
