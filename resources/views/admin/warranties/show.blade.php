<x-layouts.admin :title="'Warranty '.$serial->serial_number">
    <x-admin.page-header :title="'Warranty · '.$serial->serial_number" :back="route('admin.warranties.index')">
        <x-slot:actions>
            @can('serials.manage')<a href="{{ route('admin.serial-numbers.edit', $serial) }}" class="btn btn-sm btn-primary"><x-lucide-pencil class="size-4" /> Edit warranty</a>@endcan
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-admin.card>
                <div class="flex flex-col gap-6 sm:flex-row sm:items-center">
                    <span class="flex size-16 shrink-0 items-center justify-center rounded-2xl {{ explode(' ', $status->badgeClasses())[0] }} {{ explode(' ', $status->badgeClasses())[1] }}">@svg('lucide-'.$status->icon(), 'size-8')</span>
                    <div class="flex-1">
                        <x-warranty-badge :status="$status" size="lg" />
                        <p class="mt-2 text-sm text-slate-500">{{ $status->description() }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs text-slate-500">Remaining</p>
                        <p class="font-display text-3xl font-bold text-navy-900">{{ $warranty->remainingLabel() }}</p>
                    </div>
                </div>
                <div class="mt-6">
                    <div class="flex justify-between text-xs text-slate-500"><span>{{ $warranty->start_date->format('d M Y') }}</span><span>{{ $warranty->end_date->format('d M Y') }}</span></div>
                    <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full {{ $status->dotClasses() }}" style="width: {{ $warranty->progressPercent() }}%"></div></div>
                </div>
                <dl class="mt-6 grid gap-5 border-t border-slate-100 pt-6 text-sm sm:grid-cols-4">
                    <div><dt class="text-slate-500">Start</dt><dd class="mt-1 font-semibold">{{ $warranty->start_date->format('d F Y') }}</dd></div>
                    <div><dt class="text-slate-500">End</dt><dd class="mt-1 font-semibold">{{ $warranty->end_date->format('d F Y') }}</dd></div>
                    <div><dt class="text-slate-500">Duration</dt><dd class="mt-1 font-semibold">{{ $warranty->durationLabel() }}</dd></div>
                    <div><dt class="text-slate-500">Coverage</dt><dd class="mt-1 font-semibold">{{ $warranty->coverage ?: '—' }}</dd></div>
                </dl>
            </x-admin.card>

            <x-admin.card title="Product Specifications" :padding="false">
                <div class="flex items-center gap-4 border-b border-slate-100 px-6 py-4">
                    <img src="{{ $serial->product->thumbnailUrl() }}" alt="" class="h-14 w-20 rounded-lg bg-slate-50 object-contain p-1 ring-1 ring-slate-200">
                    <div><p class="font-semibold text-navy-900">{{ $serial->product->name }}</p><p class="font-mono text-xs text-slate-500">{{ $serial->product->model_number }} · {{ $serial->product->category->name }}</p></div>
                </div>
                <dl class="divide-y divide-slate-100">
                    @forelse ($serial->product->specifications as $spec)
                        <div class="grid grid-cols-3 gap-4 px-6 py-2.5 text-sm"><dt class="text-slate-500">{{ $spec->label }}</dt><dd class="col-span-2 font-medium">{{ $spec->value }}</dd></div>
                    @empty
                        <p class="px-6 py-4 text-sm text-slate-500">No specifications.</p>
                    @endforelse
                </dl>
            </x-admin.card>
        </div>
        <x-admin.card title="Internal Information" class="self-start">
            <dl class="space-y-4 text-sm">
                <div><dt class="text-slate-500">Customer Name</dt><dd class="mt-1 font-semibold">{{ $serial->customer_name ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Purchase Date</dt><dd class="mt-1 font-semibold">{{ $serial->purchase_date?->format('d F Y') ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Notes</dt><dd class="mt-1 whitespace-pre-line">{{ $serial->notes ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Registered</dt><dd class="mt-1">{{ $serial->created_at->format('d M Y H:i') }}{{ $serial->creator ? ' · '.$serial->creator->name : '' }}</dd></div>
            </dl>
        </x-admin.card>
    </div>
</x-layouts.admin>
