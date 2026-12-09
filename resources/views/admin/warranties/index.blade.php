<x-layouts.admin title="Warranty Management">
    <x-admin.page-header title="Warranty Management" description="All warranty records. Status is always calculated from the warranty dates compared with today.">
        <x-slot:actions>
            @can('data.export')<a href="{{ route('admin.import-export.export-serials', array_filter(['status' => $filters['status'] ?? null, 'product' => $filters['product'] ?? null])) }}" class="btn btn-sm btn-secondary"><x-lucide-download class="size-4" /> Export</a>@endcan
        </x-slot:actions>
    </x-admin.page-header>

    @php
        $tabs = ['' => ['All', $counts['all'], 'bg-slate-100 text-slate-600'], 'active' => ['Active', $counts['active'], 'bg-emerald-100 text-emerald-700'], 'pending' => ['Pending', $counts['pending'], 'bg-amber-100 text-amber-700'], 'expired' => ['Expired', $counts['expired'], 'bg-rose-100 text-rose-700']];
        $current = $filters['status'] ?? '';
    @endphp
    <div class="mb-4 flex gap-2 overflow-x-auto pb-1">
        @foreach ($tabs as $key => [$label, $count, $pill])
            <a href="{{ route('admin.warranties.index', array_filter(array_merge($filters, ['status' => $key ?: null, 'page' => null]))) }}"
               class="inline-flex shrink-0 items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition {{ $current === $key ? 'bg-navy-900 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">
                {{ $label }} <span class="rounded-md px-1.5 text-xs {{ $current === $key ? 'bg-white/15 text-white' : $pill }}">{{ number_format($count) }}</span>
            </a>
        @endforeach
    </div>

    <div class="card overflow-hidden">
        <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 md:grid-cols-2 xl:grid-cols-6">
            @if ($current)<input type="hidden" name="status" value="{{ $current }}">@endif
            <div class="relative xl:col-span-2">
                <x-lucide-search class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search serial number…" class="form-input pl-10" aria-label="Search serial number">
            </div>
            <select name="product" class="form-input pr-10" aria-label="Filter by product">
                <option value="">All products</option>
                @foreach ($products as $p)<option value="{{ $p->id }}" @selected(($filters['product'] ?? '') == $p->id)>{{ $p->model_number }}</option>@endforeach
            </select>
            <select name="date_field" class="form-input pr-10" aria-label="Date field">
                <option value="end_date" @selected(($filters['date_field'] ?? 'end_date') === 'end_date')>End date</option>
                <option value="start_date" @selected(($filters['date_field'] ?? '') === 'start_date')>Start date</option>
            </select>
            <div class="flex items-center gap-2 xl:col-span-2">
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-input" aria-label="From date">
                <span class="text-slate-400">–</span>
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-input" aria-label="To date">
            </div>
            <div class="flex gap-2 md:col-span-2 xl:col-span-6">
                <button class="btn btn-dark py-2.5"><x-lucide-filter class="size-4" /> Apply filters</button>
                @if (array_filter(\Illuminate\Support\Arr::except($filters, 'date_field')))<a href="{{ route('admin.warranties.index') }}" class="btn btn-ghost py-2.5">Reset</a>@endif
            </div>
        </form>

        @if ($records->isEmpty())
            <x-empty-state icon="shield" title="No warranty records found" description="Try adjusting your filters, or register serial numbers first." />
        @else
            <div class="overflow-x-auto">
                <table class="table-hw">
                    <thead><tr><th>Serial Number</th><th>Product</th><th>Start</th><th>End</th><th>Duration</th><th>Status</th><th class="text-right">Remaining</th><th></th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($records as $record)
                            @php($status = $record->status())
                            <tr>
                                <td class="font-mono font-semibold text-navy-900">{{ $record->serialNumber->serial_number }}</td>
                                <td><p class="line-clamp-1">{{ $record->serialNumber->product->name }}</p><p class="font-mono text-xs text-slate-500">{{ $record->serialNumber->product->model_number }}</p></td>
                                <td class="whitespace-nowrap">{{ $record->start_date->format('d M Y') }}</td>
                                <td class="whitespace-nowrap">{{ $record->end_date->format('d M Y') }}</td>
                                <td class="whitespace-nowrap">{{ $record->durationLabel() }}</td>
                                <td><x-warranty-badge :status="$status" /></td>
                                <td class="whitespace-nowrap text-right">{{ $record->remainingLabel() }}</td>
                                <td class="text-right"><a href="{{ route('admin.warranties.show', $record->serialNumber) }}" class="btn btn-sm btn-ghost">Details</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($records->hasPages())<div class="border-t border-slate-100 p-4">{{ $records->links() }}</div>@endif
        @endif
    </div>
</x-layouts.admin>
