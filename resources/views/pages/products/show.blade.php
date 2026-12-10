<x-layouts.app>
    @if ($isPreview)
        <div class="bg-amber-50 text-amber-800">
            <div class="container-page flex items-center gap-2 py-2.5 text-sm font-medium">
                <x-lucide-eye class="size-4" /> Draft preview — this product is not published and is only visible to administrators.
                <a href="{{ route('admin.products.edit', $product) }}" class="ml-auto font-semibold underline">Edit product</a>
            </div>
        </div>
    @endif

    <section class="bg-white">
        <div class="container-page pt-8"><x-breadcrumbs /></div>
        <div class="container-page grid gap-10 py-10 lg:grid-cols-2 lg:gap-16 lg:py-14">
            @php
                $gallery = $product->galleryImages();
            @endphp
            <div class="lg:sticky lg:top-28 lg:self-start" x-data="{ active: 0, count: {{ count($gallery) }} }"
                 @keydown.arrow-right.prevent="active = (active + 1) % count" @keydown.arrow-left.prevent="active = (active - 1 + count) % count">
                <div class="relative overflow-hidden rounded-3xl bg-gradient-to-b from-slate-50 to-slate-100 ring-1 ring-slate-200/70">
                    <div class="pointer-events-none absolute inset-x-12 bottom-10 top-20 rounded-full bg-electric-500/10 blur-3xl"></div>
                    @foreach ($gallery as $i => $photo)
                        <img src="{{ $photo['url'] }}" alt="{{ $photo['alt'] }}" width="1200" height="900"
                             @if ($i === 0) fetchpriority="high" @else loading="lazy" x-cloak @endif
                             x-show="active === {{ $i }}"
                             class="relative aspect-[4/3] w-full object-contain {{ $i === 0 ? 'p-8 sm:p-12' : 'p-4 sm:p-6' }}">
                    @endforeach

                    @if (count($gallery) > 1)
                        <button type="button" @click="active = (active - 1 + count) % count" aria-label="Previous photo"
                                class="absolute left-3 top-1/2 grid size-10 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-navy-900 shadow ring-1 ring-slate-200 transition hover:bg-white">
                            <x-lucide-chevron-left class="size-5" />
                        </button>
                        <button type="button" @click="active = (active + 1) % count" aria-label="Next photo"
                                class="absolute right-3 top-1/2 grid size-10 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-navy-900 shadow ring-1 ring-slate-200 transition hover:bg-white">
                            <x-lucide-chevron-right class="size-5" />
                        </button>
                    @endif
                </div>

                @if (count($gallery) > 1)
                    <div class="mt-4 grid grid-cols-5 gap-3" role="tablist" aria-label="Product photos">
                        @foreach ($gallery as $i => $photo)
                            <button type="button" role="tab" @click="active = {{ $i }}" :aria-selected="active === {{ $i }}"
                                    class="overflow-hidden rounded-xl bg-white ring-1 transition"
                                    :class="active === {{ $i }} ? 'ring-2 ring-electric-500' : 'ring-slate-200 hover:ring-slate-300'">
                                <img src="{{ $photo['thumbnail'] }}" alt="{{ $photo['alt'] }}" loading="lazy" width="160" height="160" class="aspect-square w-full object-contain p-1">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                <a href="{{ $product->category->url() }}" class="inline-flex items-center gap-2 rounded-full bg-electric-50 px-3 py-1 text-xs font-semibold text-electric-700 ring-1 ring-electric-100 transition hover:bg-electric-100">
                    @svg('lucide-'.$product->category->iconName(), 'size-3.5') {{ $product->category->name }}
                </a>
                <h1 class="mt-4 text-3xl font-extrabold text-navy-900 text-balance sm:text-4xl">{{ $product->name }}</h1>
                <p class="mt-3 flex items-center gap-2 text-sm text-slate-500">
                    Model Number <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono font-semibold text-navy-900">{{ $product->model_number }}</span>
                </p>
                @if ($product->short_description)
                    <p class="mt-6 text-lg leading-relaxed text-muted">{{ $product->short_description }}</p>
                @endif

                @if ($product->cardSpecs(4)->isNotEmpty())
                    <div class="mt-8 grid grid-cols-2 gap-3">
                        @foreach ($product->cardSpecs(4) as $spec)
                            <div class="rounded-2xl bg-surface p-4 ring-1 ring-slate-200/70">
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">{{ $spec->label }}</p>
                                <p class="mt-1 text-sm font-semibold text-navy-900">{{ $spec->value }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('contact', ['product' => $product->slug]) }}" class="btn btn-primary">
                        <x-lucide-headset class="size-4" /> Contact Support
                    </a>
                    <a href="{{ route('warranty.show') }}" class="btn btn-secondary">
                        <x-lucide-shield-check class="size-4" /> Verify Warranty
                    </a>
                </div>

                <div class="mt-8 flex items-start gap-4 rounded-2xl border border-emerald-100 bg-emerald-50/60 p-5">
                    <x-lucide-shield-check class="mt-0.5 size-6 shrink-0 text-emerald-600" />
                    <div>
                        <p class="font-semibold text-navy-900">{{ $product->warrantyDurationLabel() }} standard warranty</p>
                        <p class="mt-1 text-sm text-muted">Coverage is linked to each unit’s serial number and can be verified online.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-14 lg:py-20">
        <div class="container-page grid gap-8 lg:grid-cols-3">
            <div class="space-y-8 lg:col-span-2">
                {{-- Specifications --}}
                <div class="card overflow-hidden" id="specifications">
                    <div class="border-b border-slate-100 px-6 py-5 sm:px-8">
                        <h2 class="text-xl font-bold text-navy-900">Full Specifications</h2>
                    </div>
                    @if ($product->specifications->isEmpty())
                        <x-empty-state icon="list" title="Specifications coming soon" description="Detailed specifications for this model will be published shortly." />
                    @else
                        <dl class="divide-y divide-slate-100">
                            @foreach ($product->specifications as $spec)
                                <div class="grid gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-6 sm:px-8 {{ $loop->odd ? 'bg-slate-50/50' : '' }}">
                                    <dt class="text-sm font-medium text-slate-500">{{ $spec->label }}</dt>
                                    <dd class="text-sm font-semibold text-navy-900 sm:col-span-2">{{ $spec->value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                </div>

                {{-- Description --}}
                @if ($product->description)
                    <div class="card p-6 sm:p-8">
                        <h2 class="text-xl font-bold text-navy-900">Product Overview</h2>
                        <div class="prose-hw mt-4 text-[15px] leading-relaxed text-muted">
                            @foreach (preg_split('/\R{2,}/', trim($product->description)) as $paragraph)
                                <p>{!! nl2br(e($paragraph)) !!}</p>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <aside class="space-y-8">
                @if (! empty($product->features))
                    <div class="card p-6 sm:p-8">
                        <h2 class="text-lg font-bold text-navy-900">Key Features</h2>
                        <ul class="mt-5 space-y-4">
                            @foreach ($product->features as $feature)
                                <li class="flex gap-3 text-sm text-slate-700">
                                    <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-electric-50 text-electric-600"><x-lucide-check class="size-3.5" /></span>
                                    {{ $feature }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="rounded-2xl bg-navy-900 p-6 text-white sm:p-8">
                    <x-lucide-shield-check class="size-7 text-electric-400" />
                    <h2 class="mt-4 text-lg font-bold">Warranty Information</h2>
                    <p class="mt-1 text-sm text-electric-200">Standard duration: {{ $product->warrantyDurationLabel() }}</p>
                    @if ($product->warranty_info)
                        <div class="mt-4 space-y-2 text-sm leading-relaxed text-white/70">
                            @foreach (preg_split('/\R+/', trim($product->warranty_info)) as $line)
                                <p>{{ $line }}</p>
                            @endforeach
                        </div>
                    @endif
                    <a href="{{ route('warranty.show') }}" class="btn btn-primary mt-6 w-full">Check by Serial Number</a>
                </div>
            </aside>
        </div>
    </section>

    @if ($related->isNotEmpty())
        <section class="bg-white py-16 lg:py-20" aria-labelledby="related-title">
            <div class="container-page">
                <x-section-header align="left" eyebrow="More {{ $product->category->name }}" title="Related products" id="related-title" />
                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($related as $item)
                        <x-product-card :product="$item" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-layouts.app>
