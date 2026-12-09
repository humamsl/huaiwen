<x-layouts.admin title="Serial Number Management">
    <x-admin.page-header title="Serial Numbers" description="Each serial number identifies one unit and is linked to exactly one product and one warranty record.">
        <x-slot:actions>
            @can('data.import')<a href="{{ route('admin.import-export.index') }}" class="btn btn-sm btn-secondary"><x-lucide-upload class="size-4" /> Import</a>@endcan
            @can('data.export')<a href="{{ route('admin.import-export.export-serials', array_filter(['status' => $filters['status'] ?? null, 'product' => $filters['product'] ?? null])) }}" class="btn btn-sm btn-secondary"><x-lucide-download class="size-4" /> Export</a>@endcan
            <a href="{{ route('admin.serial-numbers.create') }}" class="btn btn-sm btn-primary"><x-lucide-plus class="size-4" /> Add Serial Number</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="card overflow-hidden">
        <form method="GET" class="flex flex-col gap-3 border-b border-slate-100 p-4 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <x-lucide-search class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search SN, customer, product or model…" class="form-input pl-10" aria-label="Search serial numbers">
            </div>
            <select name="product" class="form-input pr-10 lg:w-56" aria-label="Filter by product">
                <option value="">All products</option>
                @foreach ($products as $p)<option value="{{ $p->id }}" @selected(($filters['product'] ?? '') == $p->id)>{{ $p->model_number }} — {{ str($p->name)->limit(28) }}</option>@endforeach
            </select>
            <select name="status" class="form-input pr-10 lg:w-40" aria-label="Filter by warranty status">
                <option value="">All statuses</option>
                @foreach (\App\Enums\WarrantyStatus::recordStatuses() as $s)<option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->label() }}</option>@endforeach
            </select>
            <button class="btn btn-dark py-2.5">Filter</button>
            @if (array_filter($filters))<a href="{{ route('admin.serial-numbers.index') }}" class="btn btn-ghost py-2.5">Reset</a>@endif
        </form>

        @if ($serials->isEmpty())
            <x-empty-state icon="scan-barcode" title="No serial numbers found" description="{{ array_filter($filters) ? 'Try adjusting your filters.' : 'Register a serial number manually or import them from Excel/CSV.' }}">
                <a href="{{ route('admin.serial-numbers.create') }}" class="btn btn-primary btn-sm"><x-lucide-plus class="size-4" /> Add Serial Number</a>
            </x-empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="table-hw">
                    <thead><tr><th>Serial Number</th><th>Product</th><th>Warranty Start</th><th>Warranty End</th><th>Status</th><th class="text-right">Remaining</th><th class="text-right">Actions</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($serials as $serial)
                            @php($status = $serial->warrantyStatus())
                            <tr>
                                <td><a href="{{ route('admin.serial-numbers.show', $serial) }}" class="font-mono font-semibold text-navy-900 hover:text-electric-600">{{ $serial->serial_number }}</a></td>
                                <td><p class="line-clamp-1 font-medium">{{ $serial->product->name }}</p><p class="font-mono text-xs text-slate-500">{{ $serial->product->model_number }}</p></td>
                                <td class="whitespace-nowrap">{{ $serial->warranty?->start_date->format('d M Y') ?? '—' }}</td>
                                <td class="whitespace-nowrap">{{ $serial->warranty?->end_date->format('d M Y') ?? '—' }}</td>
                                <td><x-warranty-badge :status="$status" /></td>
                                <td class="whitespace-nowrap text-right">{{ $serial->warranty ? $serial->warranty->remainingLabel() : '—' }}</td>
                                <td>
                                    <div class="flex justify-end gap-1">
                                        <a href="{{ route('admin.serial-numbers.edit', $serial) }}" class="inline-flex size-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-electric-600" aria-label="Edit"><x-lucide-pencil class="size-4" /></a>
                                        <x-admin.delete-button :action="route('admin.serial-numbers.destroy', $serial)" title="Delete {{ $serial->serial_number }}?" message="The serial number and its warranty record will be permanently removed. Customers will no longer be able to verify this unit." />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($serials->hasPages())<div class="border-t border-slate-100 p-4">{{ $serials->links() }}</div>@endif
        @endif
    </div>
</x-layouts.admin>
