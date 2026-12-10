<x-layouts.app>
    @include('partials.page-hero', [
        'eyebrow' => $currentCategory ? 'Huaiwen '.$currentCategory->name : 'Product Catalog',
        'title' => $currentCategory ? $currentCategory->name : 'Huaiwen PC Products',
        'subtitle' => $currentCategory?->description ?? 'Desktop computers, all-in-one PCs and accessories engineered for performance, reliability and productivity.',
    ])

    <section class="py-12 lg:py-16">
        <div class="container-page">
            {{-- Toolbar --}}
            <div class="card flex flex-col gap-4 p-4 lg:flex-row lg:items-center lg:justify-between">
                <nav aria-label="Product categories" class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 lg:pb-0">
                    <a href="{{ route('products.index', array_filter(['q' => $filters['q'] ?? null, 'sort' => $filters['sort'] ?? null])) }}"
                       class="shrink-0 rounded-xl px-4 py-2 text-sm font-semibold transition {{ ! $currentCategory ? 'bg-navy-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                        All Products
                    </a>
                    @foreach ($categories as $category)
                        <a href="{{ $category->url().(($q = http_build_query(array_filter(['q' => $filters['q'] ?? null, 'sort' => $filters['sort'] ?? null]))) ? '?'.$q : '') }}"
                           class="inline-flex shrink-0 items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition {{ $currentCategory?->is($category) ? 'bg-navy-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                            @svg('lucide-'.$category->iconName(), 'size-4')
                            {{ $category->name }}
                            <span class="rounded-md px-1.5 text-xs {{ $currentCategory?->is($category) ? 'bg-white/15' : 'bg-slate-100 text-slate-500' }}">{{ $category->published_count }}</span>
                        </a>
                    @endforeach
                </nav>

                <form method="GET" action="{{ $currentCategory ? $currentCategory->url() : route('products.index') }}" class="flex flex-col gap-2 sm:flex-row" x-data @change="if ($event.target.name === 'sort') $el.requestSubmit()">
                    <div class="relative">
                        <label for="catalog-q" class="sr-only">Search by product name or model</label>
                        <x-lucide-search class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                        <input id="catalog-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Search name or model…" class="form-input pl-10 sm:w-64">
                    </div>
                    <label for="catalog-sort" class="sr-only">Sort products</label>
                    <select id="catalog-sort" name="sort" class="form-input pr-10 sm:w-48">
                        @foreach (\App\Models\Product::SORT_OPTIONS as $value => $label)
                            <option value="{{ $value === 'featured' ? '' : $value }}" @selected(($filters['sort'] ?? '') === ($value === 'featured' ? '' : $value))>Sort: {{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-dark py-2.5">Apply</button>
                </form>
            </div>

            @if (! empty($filters['q']))
                <div class="mt-6 flex flex-wrap items-center gap-2 text-sm text-slate-600">
                    <span>{{ $products->total() }} {{ str('result')->plural($products->total()) }} for</span>
                    <span class="rounded-lg bg-white px-2.5 py-1 font-semibold text-navy-900 ring-1 ring-slate-200">“{{ $filters['q'] }}”</span>
                    <a href="{{ $currentCategory ? $currentCategory->url() : route('products.index') }}" class="inline-flex items-center gap-1 font-medium text-electric-600 hover:underline"><x-lucide-x class="size-3.5" /> Clear search</a>
                </div>
            @endif

            <h2 class="sr-only">{{ $currentCategory ? $currentCategory->name.' models' : 'All products' }}</h2>

            @if ($products->isEmpty())
                <x-empty-state class="card mt-8" icon="search-x" title="No products found"
                               description="{{ ! empty($filters['q']) ? 'We could not find products matching your search. Try a different name or model number.' : 'There are no products in this category yet. Please check back soon.' }}">
                    <a href="{{ route('products.index') }}" class="btn btn-secondary">View all products</a>
                </x-empty-state>
            @else
                <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($products as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
                <div class="mt-12">{{ $products->links() }}</div>
            @endif
        </div>
    </section>
</x-layouts.app>
