<x-layouts.admin title="Product Categories">
    <x-admin.page-header title="Product Categories" description="Categories group products on the website and create SEO-friendly category pages.">
        <x-slot:actions><a href="{{ route('admin.categories.create') }}" class="btn btn-sm btn-primary"><x-lucide-plus class="size-4" /> Add Category</a></x-slot:actions>
    </x-admin.page-header>

    <div class="card overflow-hidden">
        @if ($categories->isEmpty())
            <x-empty-state icon="folder-tree" title="No categories yet" description="Create categories such as Desktop PC and All-in-One PC.">
                <a href="{{ route('admin.categories.create') }}" class="btn btn-primary btn-sm">Add Category</a>
            </x-empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="table-hw">
                    <thead><tr><th>Category</th><th>URL</th><th class="text-right">Products</th><th>Status</th><th class="text-right">Order</th><th class="text-right">Actions</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($categories as $category)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span class="flex size-10 items-center justify-center rounded-xl bg-electric-50 text-electric-600">@svg('lucide-'.$category->iconName(), 'size-5')</span>
                                        <div><p class="font-semibold text-navy-900">{{ $category->name }}</p><p class="line-clamp-1 text-xs text-slate-500">{{ $category->tagline }}</p></div>
                                    </div>
                                </td>
                                <td><a href="{{ $category->url() }}" target="_blank" class="font-mono text-xs text-electric-600 hover:underline">/products/category/{{ $category->slug }}</a></td>
                                <td class="text-right"><span class="font-semibold">{{ $category->products_count }}</span> <span class="text-xs text-slate-400">({{ $category->published_count }} live)</span></td>
                                <td><span class="badge {{ $category->is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-slate-100 text-slate-600 ring-slate-500/20' }}">{{ $category->is_active ? 'Active' : 'Hidden' }}</span></td>
                                <td class="text-right">{{ $category->sort_order }}</td>
                                <td>
                                    <div class="flex justify-end gap-1">
                                        <a href="{{ route('admin.categories.edit', $category) }}" class="inline-flex size-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-electric-600" aria-label="Edit"><x-lucide-pencil class="size-4" /></a>
                                        <x-admin.delete-button :action="route('admin.categories.destroy', $category)" title="Delete {{ $category->name }}?" message="Categories that still contain products cannot be deleted." />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.admin>
