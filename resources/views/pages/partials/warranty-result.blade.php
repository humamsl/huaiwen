@php
    $status = $result['status'];
@endphp
@if (! $result['found'])
    <div class="card overflow-hidden" role="status">
        <div class="flex flex-col items-center px-6 py-12 text-center sm:px-12">
            <span class="flex size-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-500 ring-1 ring-slate-200">
                <x-lucide-shield-alert class="size-8" />
            </span>
            <x-warranty-badge :status="$status" class="mt-6" />
            <h2 class="mt-4 text-2xl font-bold text-navy-900">Serial Number Not Found</h2>
            <p class="mt-3 max-w-md text-sm leading-relaxed text-muted">
                We could not find a product registered with serial number
                <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono font-semibold text-navy-900">{{ $result['serial'] }}</span>.
            </p>
            <ul class="mt-6 w-full max-w-md space-y-2 rounded-2xl bg-surface p-5 text-left text-sm text-slate-600">
                <li class="flex gap-2.5"><x-lucide-check class="mt-0.5 size-4 shrink-0 text-electric-500" /> Double-check similar characters such as 0 (zero) and O, or 1 and I.</li>
                <li class="flex gap-2.5"><x-lucide-check class="mt-0.5 size-4 shrink-0 text-electric-500" /> Make sure you entered the full serial number from the product label.</li>
                <li class="flex gap-2.5"><x-lucide-check class="mt-0.5 size-4 shrink-0 text-electric-500" /> Newly purchased units may take a short time to be registered.</li>
            </ul>
            <a href="{{ route('contact') }}" class="btn btn-secondary mt-6"><x-lucide-headset class="size-4" /> Contact Support</a>
        </div>
    </div>
@else
    @php
        $product = $result['product'];
        $warranty = $result['warranty'];
        $headerTone = match ($status) {
            \App\Enums\WarrantyStatus::Active => 'from-emerald-500 to-emerald-600',
            \App\Enums\WarrantyStatus::Pending => 'from-amber-500 to-amber-600',
            default => 'from-rose-500 to-rose-600',
        };
    @endphp
    <article class="card overflow-hidden" role="status">
        <header class="flex flex-col gap-4 bg-gradient-to-r {{ $headerTone }} px-6 py-6 text-white sm:flex-row sm:items-center sm:justify-between sm:px-8">
            <div class="flex items-center gap-4">
                <span class="flex size-12 items-center justify-center rounded-2xl bg-white/20">@svg('lucide-'.$status->icon(), 'size-6')</span>
                <div>
                    <h2 class="text-lg font-bold">Product Verification Successful</h2>
                    <p class="text-sm text-white/85">{{ $status->description() }}</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-2 self-start rounded-full bg-white px-4 py-1.5 text-sm font-bold tracking-wide {{ explode(' ', $status->badgeClasses())[1] }} sm:self-center">
                <span class="size-2 rounded-full {{ $status->dotClasses() }}"></span> {{ strtoupper($status->label()) }}
            </span>
        </header>

        <div class="grid gap-8 p-6 sm:p-8 md:grid-cols-5">
            <div class="md:col-span-2">
                <div class="overflow-hidden rounded-2xl bg-gradient-to-b from-slate-50 to-slate-100 ring-1 ring-slate-200/70">
                    <img src="{{ $product->thumbnailUrl() }}" alt="{{ $product->imageAltText() }}" class="aspect-[4/3] w-full object-contain p-5" width="640" height="480">
                </div>
                <h3 class="mt-5 text-xs font-semibold uppercase tracking-wider text-slate-400">Product Information</h3>
                <dl class="mt-3 space-y-3 text-sm">
                    <div><dt class="text-slate-500">Product Name</dt><dd class="font-semibold text-navy-900">{{ $product->name }}</dd></div>
                    <div><dt class="text-slate-500">Product Category</dt><dd class="font-semibold text-navy-900">{{ $product->category->name }}</dd></div>
                    <div><dt class="text-slate-500">Model Number</dt><dd class="font-mono font-semibold text-navy-900">{{ $product->model_number }}</dd></div>
                    <div><dt class="text-slate-500">Serial Number</dt><dd class="font-mono font-semibold text-navy-900">{{ $result['serial'] }}</dd></div>
                </dl>
            </div>

            <div class="space-y-6 md:col-span-3">
                <section class="rounded-2xl bg-surface p-5 ring-1 ring-slate-200/70">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">Warranty Information</h3>
                    <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-4 text-sm">
                        <div><dt class="text-slate-500">Warranty Status</dt><dd class="mt-1"><x-warranty-badge :status="$status" /></dd></div>
                        <div><dt class="text-slate-500">Warranty Duration</dt><dd class="mt-1 font-semibold text-navy-900">{{ $warranty->durationLabel() }}</dd></div>
                        <div><dt class="text-slate-500">Warranty Start</dt><dd class="mt-1 font-semibold text-navy-900">{{ $warranty->start_date->format('d F Y') }}</dd></div>
                        <div><dt class="text-slate-500">Warranty End</dt><dd class="mt-1 font-semibold text-navy-900">{{ $warranty->end_date->format('d F Y') }}</dd></div>
                        <div class="col-span-2">
                            <dt class="text-slate-500">Remaining Warranty</dt>
                            <dd class="mt-1 font-display text-2xl font-bold {{ $status === \App\Enums\WarrantyStatus::Expired ? 'text-rose-600' : 'text-navy-900' }}">
                                {{ $warranty->remainingLabel() }}
                            </dd>
                            @if ($status === \App\Enums\WarrantyStatus::Pending)
                                <p class="mt-1 text-xs text-amber-700">Coverage begins in {{ $warranty->daysUntilStart() }} {{ str('day')->plural($warranty->daysUntilStart()) }}.</p>
                            @endif
                        </div>
                    </dl>
                    <div class="mt-5">
                        <div class="flex justify-between text-[11px] font-medium text-slate-400"><span>Start</span><span>{{ $warranty->progressPercent() }}% elapsed</span><span>End</span></div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-valuenow="{{ $warranty->progressPercent() }}" aria-valuemin="0" aria-valuemax="100" aria-label="Warranty period elapsed">
                            <div class="h-full rounded-full {{ $status->dotClasses() }}" style="width: {{ $warranty->progressPercent() }}%"></div>
                        </div>
                    </div>
                    @if ($warranty->coverage)
                        <p class="mt-4 flex items-center gap-2 text-xs text-slate-500"><x-lucide-file-check class="size-3.5" /> Coverage: {{ $warranty->coverage }}</p>
                    @endif
                </section>

                @if ($product->specifications->isNotEmpty())
                    <section>
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">Product Specifications</h3>
                        <dl class="mt-3 divide-y divide-slate-100 rounded-2xl ring-1 ring-slate-200/70">
                            @foreach ($product->specifications as $spec)
                                <div class="grid grid-cols-5 gap-3 px-4 py-2.5 text-sm">
                                    <dt class="col-span-2 text-slate-500">{{ $spec->label }}</dt>
                                    <dd class="col-span-3 font-medium text-navy-900">{{ $spec->value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endif

                <div class="flex flex-wrap gap-3">
                    @if ($result['productVisible'])
                        <a href="{{ $product->url() }}" class="btn btn-secondary btn-sm"><x-lucide-external-link class="size-4" /> View product page</a>
                    @endif
                    <a href="{{ route('contact') }}" class="btn btn-ghost btn-sm"><x-lucide-headset class="size-4" /> Need help? Contact support</a>
                </div>
            </div>
        </div>
        <footer class="border-t border-slate-100 bg-slate-50/60 px-6 py-3 text-xs text-slate-500 sm:px-8">
            Verified on {{ now()->format('d F Y, H:i') }} ({{ config('app.timezone') }}). Warranty status is calculated automatically from the registered warranty dates.
        </footer>
    </article>
@endif
