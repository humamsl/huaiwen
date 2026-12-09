<x-layouts.admin title="Product Specifications">
    <x-admin.page-header title="Product Specifications" description="Reusable specification attributes. Defaults are pre-filled on new products; any product can also use custom rows.">
        <x-slot:actions><a href="{{ route('admin.specifications.create') }}" class="btn btn-sm btn-primary"><x-lucide-plus class="size-4" /> Add Attribute</a></x-slot:actions>
    </x-admin.page-header>

    <div class="card overflow-hidden">
        @if ($attributes->isEmpty())
            <x-empty-state icon="list-tree" title="No specification attributes" description="Add attributes like Processor, RAM or Storage.">
                <a href="{{ route('admin.specifications.create') }}" class="btn btn-primary btn-sm">Add Attribute</a>
            </x-empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="table-hw">
                    <thead><tr><th>Attribute</th><th>Group</th><th>Placeholder</th><th>Default</th><th class="text-right">Used by</th><th class="text-right">Order</th><th class="text-right">Actions</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($attributes as $attribute)
                            <tr>
                                <td class="font-semibold text-navy-900">{{ $attribute->name }}</td>
                                <td>{{ $attribute->group ?? '—' }}</td>
                                <td class="text-slate-500">{{ $attribute->placeholder ?? '—' }}</td>
                                <td>@if ($attribute->is_default)<x-lucide-check class="size-4 text-emerald-600" />@else<span class="text-slate-300">—</span>@endif</td>
                                <td class="text-right">{{ $attribute->specifications_count }} {{ str('product')->plural($attribute->specifications_count) }}</td>
                                <td class="text-right">{{ $attribute->sort_order }}</td>
                                <td>
                                    <div class="flex justify-end gap-1">
                                        <a href="{{ route('admin.specifications.edit', $attribute) }}" class="inline-flex size-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-electric-600" aria-label="Edit"><x-lucide-pencil class="size-4" /></a>
                                        <x-admin.delete-button :action="route('admin.specifications.destroy', $attribute)" title="Delete {{ $attribute->name }}?" message="Existing product specification values are kept; only the reusable attribute is removed." />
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
