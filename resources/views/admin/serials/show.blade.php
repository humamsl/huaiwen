@php($status = $serial->warrantyStatus())
<x-layouts.admin :title="'SN '.$serial->serial_number">
    <x-admin.page-header :title="$serial->serial_number" :back="route('admin.serial-numbers.index')" description="Registered {{ $serial->created_at->format('d M Y H:i') }}{{ $serial->creator ? ' by '.$serial->creator->name : '' }}">
        <x-slot:actions>
            <a href="{{ route('admin.serial-numbers.edit', $serial) }}" class="btn btn-sm btn-primary"><x-lucide-pencil class="size-4" /> Edit</a>
            <x-admin.delete-button :action="route('admin.serial-numbers.destroy', $serial)" label="Delete" title="Delete {{ $serial->serial_number }}?" message="The serial number and its warranty record will be permanently removed." />
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-admin.card title="Warranty">
                <x-slot:actions><x-warranty-badge :status="$status" size="lg" /></x-slot:actions>
                @if ($serial->warranty)
                    @php($w = $serial->warranty)
                    <dl class="grid gap-5 text-sm sm:grid-cols-3">
                        <div><dt class="text-slate-500">Start Date</dt><dd class="mt-1 font-semibold">{{ $w->start_date->format('d F Y') }}</dd></div>
                        <div><dt class="text-slate-500">End Date</dt><dd class="mt-1 font-semibold">{{ $w->end_date->format('d F Y') }}</dd></div>
                        <div><dt class="text-slate-500">Duration</dt><dd class="mt-1 font-semibold">{{ $w->durationLabel() }}</dd></div>
                        <div><dt class="text-slate-500">Remaining</dt><dd class="mt-1 font-display text-xl font-bold text-navy-900">{{ $w->remainingLabel() }}</dd></div>
                        <div class="sm:col-span-2"><dt class="text-slate-500">Coverage</dt><dd class="mt-1 font-semibold">{{ $w->coverage ?: '—' }}</dd></div>
                    </dl>
                    <div class="mt-6 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full {{ $status->dotClasses() }}" style="width: {{ $w->progressPercent() }}%"></div></div>
                    <p class="mt-1.5 text-xs text-slate-500">{{ $w->progressPercent() }}% of warranty period elapsed</p>
                @else
                    <p class="text-sm text-slate-500">No warranty record. Edit this serial number to add warranty dates.</p>
                @endif
            </x-admin.card>

            <x-admin.card title="Product">
                <div class="flex flex-col gap-5 sm:flex-row">
                    <img src="{{ $serial->product->thumbnailUrl() }}" alt="" class="h-28 w-40 shrink-0 rounded-xl bg-slate-50 object-contain p-2 ring-1 ring-slate-200">
                    <dl class="grid flex-1 grid-cols-2 gap-4 text-sm">
                        <div class="col-span-2"><dt class="text-slate-500">Product</dt><dd class="mt-1 font-semibold">
                            @can('products.manage')<a href="{{ route('admin.products.show', $serial->product) }}" class="hover:text-electric-600">{{ $serial->product->name }}</a>@else{{ $serial->product->name }}@endcan
                        </dd></div>
                        <div><dt class="text-slate-500">Model Number</dt><dd class="mt-1 font-mono font-semibold">{{ $serial->product->model_number }}</dd></div>
                        <div><dt class="text-slate-500">Category</dt><dd class="mt-1 font-semibold">{{ $serial->product->category->name }}</dd></div>
                    </dl>
                </div>
            </x-admin.card>
        </div>

        <div class="space-y-6">
            <x-admin.card title="Internal Information">
                <x-slot:actions><span class="inline-flex items-center gap-1 text-xs text-slate-400"><x-lucide-lock class="size-3" /> Private</span></x-slot:actions>
                <dl class="space-y-4 text-sm">
                    <div><dt class="text-slate-500">Customer Name</dt><dd class="mt-1 font-semibold">{{ $serial->customer_name ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Purchase Date</dt><dd class="mt-1 font-semibold">{{ $serial->purchase_date?->format('d F Y') ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Notes</dt><dd class="mt-1 whitespace-pre-line">{{ $serial->notes ?: '—' }}</dd></div>
                </dl>
            </x-admin.card>
            <x-admin.card title="Public Verification">
                <p class="text-sm text-slate-500">Customers can verify this unit on the public Warranty Check page. Internal information is never shown publicly.</p>
                <a href="{{ route('warranty.show', ['sn' => $serial->serial_number]) }}" target="_blank" class="btn btn-sm btn-secondary mt-4"><x-lucide-external-link class="size-4" /> Open Warranty Check</a>
            </x-admin.card>
        </div>
    </div>
</x-layouts.admin>
