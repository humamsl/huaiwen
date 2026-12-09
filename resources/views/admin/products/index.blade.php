<x-layouts.admin title="Product Management">
    <x-admin.page-header title="Products" description="Manage the Huaiwen PC product catalog, specifications and publication status.">
        <x-slot:actions>
            @can('data.export')<a href="{{ route('admin.import-export.export-products') }}" class="btn btn-sm btn-secondary"><x-lucide-download class="size-4" /> Export</a>@endcan
            <a href="{{ route('admin.products.create') }}" class="btn btn-sm btn-primary"><x-lucide-plus class="size-4" /> Add Product</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="card overflow-hidden">
        <form method="GET" class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <x-lucide-search class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search name or model number…" class="form-input pl-10" aria-label="Search products">
            </div>
            <select name="category" class="form-input pr-10 sm:w-48" aria-label="Filter by category">
                <option value="">All categories</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(($filters['category'] ?? '') == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
            <select name="status" class="form-input pr-10 sm:w-40" aria-label="Filter by status">
                <option value="">All statuses</option>
                <option value="published" @selected(($filters['status'] ?? '') === 'published')>Published</option>
                <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>Draft</option>
            </select>
            <button class="btn btn-dark py-2.5">Filter</button>
            @if (array_filter($filters))<a href="{{ route('admin.products.index') }}" class="btn btn-ghost py-2.5">Reset</a>@endif
        </form>

        @if ($products->isEmpty())
            <x-empty-state icon="package" title="No products found" description="{{ array_filter($filters) ? 'Try adjusting your filters.' : 'Start by adding your first product.' }}">
                <a href="{{ route('admin.products.create') }}" class="btn btn-primary btn-sm"><x-lucide-plus class="size-4" /> Add Product</a>
            </x-empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="table-hw">
                    <thead><tr><th>Product</th><th>Category</th><th>Status</th><th class="text-right">SNs</th><th>Updated</th><th class="text-right">Actions</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($products as $product)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $product->thumbnailUrl() }}" alt="" class="size-12 shrink-0 rounded-lg bg-slate-50 object-contain p-1 ring-1 ring-slate-200" loading="lazy" width="48" height="48">
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.products.show', $product) }}" class="line-clamp-1 font-semibold text-navy-900 hover:text-electric-600">{{ $product->name }}</a>
                                            <p class="font-mono text-xs text-slate-500">{{ $product->model_number }}</p>
                                        </div>
                                        @if ($product->is_featured)<x-lucide-star class="size-4 shrink-0 fill-amber-400 text-amber-400" title="Featured" />@endif
                                    </div>
                                </td>
                                <td class="whitespace-nowrap">{{ $product->category->name }}</td>
                                <td>
                                    <span class="badge {{ $product->isPublished() ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-slate-100 text-slate-600 ring-slate-500/20' }}">{{ $product->status->label() }}</span>
                                </td>
                                <td class="text-right font-semibold">{{ number_format($product->serial_numbers_count) }}</td>
                                <td class="whitespace-nowrap text-slate-500">{{ $product->updated_at->format('d M Y') }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ $product->url() }}" target="_blank" class="inline-flex size-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-navy-900" title="View on website" aria-label="View on website"><x-lucide-external-link class="size-4" /></a>
                                        <a href="{{ route('admin.products.edit', $product) }}" class="inline-flex size-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-electric-600" title="Edit" aria-label="Edit"><x-lucide-pencil class="size-4" /></a>
                                        <x-admin.delete-button :action="route('admin.products.destroy', $product)" title="Delete {{ $product->name }}?" message="The product, its specifications and image will be permanently removed. Products with registered serial numbers cannot be deleted." />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($products->hasPages())<div class="border-t border-slate-100 p-4">{{ $products->links() }}</div>@endif
        @endif
    </div>
</x-layouts.admin>
