<x-layouts.admin :title="$product->name">
    <x-admin.page-header :title="$product->name" :back="route('admin.products.index')" description="Model {{ $product->model_number }} · {{ $product->category->name }}">
        <x-slot:actions>
            <a href="{{ $product->url() }}" target="_blank" class="btn btn-sm btn-secondary"><x-lucide-external-link class="size-4" /> {{ $product->isPublished() ? 'View on website' : 'Preview' }}</a>
            <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-primary"><x-lucide-pencil class="size-4" /> Edit</a>
            <x-admin.delete-button :action="route('admin.products.destroy', $product)" label="Delete" title="Delete {{ $product->name }}?" message="This permanently removes the product, its specifications and image. Products with registered serial numbers cannot be deleted." />
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-admin.card>
                <div class="grid gap-6 md:grid-cols-5">
                    <div class="md:col-span-2">
                        <img src="{{ $product->imageUrl() }}" alt="{{ $product->imageAltText() }}" class="aspect-[4/3] w-full rounded-xl bg-slate-50 object-contain p-4 ring-1 ring-slate-200">
                        @if ($product->images->isNotEmpty())
                            <div class="mt-3 grid grid-cols-4 gap-2">
                                @foreach ($product->images as $photo)
                                    <img src="{{ $photo->thumbnailUrl() }}" alt="Gallery photo {{ $loop->iteration }}" class="aspect-square w-full rounded-lg bg-slate-50 object-contain ring-1 ring-slate-200">
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <dl class="grid grid-cols-2 gap-4 text-sm md:col-span-3">
                        <div><dt class="text-slate-500">Status</dt><dd class="mt-1"><span class="badge {{ $product->isPublished() ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-slate-100 text-slate-600 ring-slate-500/20' }}">{{ $product->status->label() }}</span></dd></div>
                        <div><dt class="text-slate-500">Featured</dt><dd class="mt-1 font-semibold">{{ $product->is_featured ? 'Yes' : 'No' }}</dd></div>
                        <div><dt class="text-slate-500">Model Number</dt><dd class="mt-1 font-mono font-semibold">{{ $product->model_number }}</dd></div>
                        <div><dt class="text-slate-500">Category</dt><dd class="mt-1 font-semibold">{{ $product->category->name }}</dd></div>
                        <div><dt class="text-slate-500">Default Warranty</dt><dd class="mt-1 font-semibold">{{ $product->warrantyDurationLabel() }}</dd></div>
                        <div><dt class="text-slate-500">Registered SNs</dt><dd class="mt-1 font-semibold">{{ number_format($product->serial_numbers_count) }}</dd></div>
                        <div class="col-span-2"><dt class="text-slate-500">Short Description</dt><dd class="mt-1">{{ $product->short_description ?: '—' }}</dd></div>
                        <div class="col-span-2"><dt class="text-slate-500">URL</dt><dd class="mt-1 break-all text-electric-600">{{ $product->url() }}</dd></div>
                    </dl>
                </div>
            </x-admin.card>

            <x-admin.card title="Specifications" :padding="false">
                @if ($product->specifications->isEmpty())
                    <x-empty-state icon="list" title="No specifications" description="Edit the product to add specifications." />
                @else
                    <dl class="divide-y divide-slate-100">
                        @foreach ($product->specifications as $spec)
                            <div class="grid grid-cols-3 gap-4 px-6 py-3 text-sm">
                                <dt class="text-slate-500">{{ $spec->label }} @if ($spec->is_highlight)<x-lucide-star class="inline size-3 fill-amber-400 text-amber-400" />@endif</dt>
                                <dd class="col-span-2 font-medium text-navy-900">{{ $spec->value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </x-admin.card>
        </div>

        <div class="space-y-6">
            <x-admin.card title="Key Features">
                @forelse ($product->features ?? [] as $feature)
                    <p class="flex gap-2 py-1 text-sm"><x-lucide-check class="mt-0.5 size-4 shrink-0 text-electric-500" /> {{ $feature }}</p>
                @empty
                    <p class="text-sm text-slate-500">No features listed.</p>
                @endforelse
            </x-admin.card>

            <x-admin.card title="Latest Serial Numbers" :padding="false">
                <x-slot:actions>
                    @can('serials.manage')<a href="{{ route('admin.serial-numbers.create', ['product' => $product->id]) }}" class="btn btn-sm btn-secondary"><x-lucide-plus class="size-4" /> Add SN</a>@endcan
                </x-slot:actions>
                @if ($serials->isEmpty())
                    <x-empty-state icon="scan-barcode" title="No serial numbers" class="!py-8" />
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($serials as $serial)
                            <li class="flex items-center justify-between gap-3 px-6 py-3 text-sm">
                                @can('serials.manage')
                                    <a href="{{ route('admin.serial-numbers.show', $serial) }}" class="font-mono font-semibold text-navy-900 hover:text-electric-600">{{ $serial->serial_number }}</a>
                                @else
                                    <span class="font-mono font-semibold">{{ $serial->serial_number }}</span>
                                @endcan
                                <x-warranty-badge :status="$serial->warrantyStatus()" />
                            </li>
                        @endforeach
                    </ul>
                    @can('serials.manage')
                        <a href="{{ route('admin.serial-numbers.index', ['product' => $product->id]) }}" class="block border-t border-slate-100 px-6 py-3 text-center text-sm font-semibold text-electric-600 hover:bg-slate-50">View all {{ $product->serial_numbers_count }} serial numbers</a>
                    @endcan
                @endif
            </x-admin.card>
        </div>
    </div>
</x-layouts.admin>
