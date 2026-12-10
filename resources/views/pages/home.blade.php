<x-layouts.app>
    {{-- ============================== HERO ============================== --}}
    <section class="relative overflow-hidden bg-navy-950 text-white">
        <div class="pointer-events-none absolute inset-0 bg-grid [mask-image:radial-gradient(ellipse_at_center,black_30%,transparent_75%)]"></div>
        <div class="pointer-events-none absolute -right-40 -top-40 size-[640px] rounded-full bg-electric-500/25 blur-[120px]"></div>
        <div class="pointer-events-none absolute -bottom-48 -left-32 size-[420px] rounded-full bg-electric-700/20 blur-[100px]"></div>

        <div class="container-page relative grid items-center gap-12 py-20 lg:grid-cols-2 lg:py-28">
            <div>
                <p class="inline-flex items-center gap-2 rounded-full bg-white/5 px-3.5 py-1.5 text-xs font-semibold uppercase tracking-[0.16em] text-electric-300 ring-1 ring-white/10">
                    <span class="size-1.5 rounded-full bg-electric-400"></span> Official {{ setting('company_name') }} Website
                </p>
                <h1 class="mt-6 text-4xl font-extrabold leading-[1.08] text-balance sm:text-5xl lg:text-6xl">
                    {{ setting('hero_headline', 'Powering Your Digital Future') }}
                </h1>
                <p class="mt-6 max-w-xl text-lg leading-relaxed text-white/70">
                    {{ setting('hero_description') }}
                </p>
                <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('products.index') }}" class="btn btn-primary px-6 py-3.5 text-[15px]">
                        Explore Products <x-lucide-arrow-right class="size-4" />
                    </a>
                    <a href="{{ route('warranty.show') }}" class="btn btn-outline-light px-6 py-3.5 text-[15px]">
                        <x-lucide-shield-check class="size-4" /> Check Warranty
                    </a>
                </div>
                <dl class="mt-12 grid max-w-md grid-cols-3 gap-6 border-t border-white/10 pt-8">
                    <div><dt class="text-xs text-white/50">Product lines</dt><dd class="mt-1 font-display text-2xl font-bold">{{ $categories->count() }}</dd></div>
                    <div><dt class="text-xs text-white/50">Warranty</dt><dd class="mt-1 font-display text-2xl font-bold">Online</dd></div>
                    <div><dt class="text-xs text-white/50">Support</dt><dd class="mt-1 font-display text-2xl font-bold">Pro</dd></div>
                </dl>
            </div>

            <div class="relative mx-auto w-full max-w-xl lg:max-w-none" aria-hidden="true">
                <div class="absolute inset-x-10 bottom-6 top-16 rounded-full bg-electric-500/20 blur-3xl"></div>
                <img src="{{ asset('images/placeholders/aio.svg') }}" alt="" width="480" height="360" fetchpriority="high" class="relative w-[88%] drop-shadow-2xl">
                <img src="{{ asset('images/placeholders/desktop.svg') }}" alt="" width="480" height="360" class="absolute -bottom-4 right-0 w-[52%] drop-shadow-2xl">
                <div class="absolute left-2 top-6 hidden items-center gap-3 rounded-2xl bg-white/95 p-3 pr-5 text-ink shadow-lift ring-1 ring-white sm:flex">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"><x-lucide-shield-check class="size-5" /></span>
                    <span><span class="block text-[11px] font-medium text-slate-500">Warranty Status</span><span class="block text-sm font-bold text-navy-900">Verified &amp; Active</span></span>
                </div>
                <div class="absolute bottom-16 left-6 hidden items-center gap-3 rounded-2xl bg-navy-900/90 p-3 pr-5 shadow-lift ring-1 ring-white/10 backdrop-blur sm:flex">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-electric-500/20 text-electric-300"><x-lucide-cpu class="size-5" /></span>
                    <span><span class="block text-[11px] font-medium text-white/50">Engineered for</span><span class="block text-sm font-bold">Performance</span></span>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================== CATEGORIES ============================== --}}
    <section class="py-20 lg:py-24" aria-labelledby="categories-title">
        <div class="container-page">
            <x-section-header eyebrow="Product Categories" title="Computing solutions for every workspace" subtitle="From powerful desktop towers to elegant all-in-one systems and the accessories that complete them, find the Huaiwen PC that fits the way you work." id="categories-title" />
            <div class="mt-12 grid gap-6 md:grid-cols-2 {{ $categories->count() > 2 ? 'lg:grid-cols-3' : '' }}">
                @foreach ($categories as $category)
                    <a href="{{ $category->url() }}" class="group relative flex min-h-[260px] overflow-hidden rounded-3xl bg-white p-8 ring-1 ring-slate-200/80 shadow-card transition duration-300 ease-out-soft hover:-translate-y-1 hover:shadow-lift sm:p-10">
                        <div class="relative z-10 flex max-w-[60%] flex-col">
                            <span class="flex size-12 items-center justify-center rounded-2xl bg-navy-900 text-white">@svg('lucide-'.$category->iconName(), 'size-6')</span>
                            <h3 class="mt-6 text-2xl font-bold text-navy-900">{{ $category->name }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-muted">{{ $category->tagline }}</p>
                            <span class="mt-auto inline-flex items-center gap-1.5 pt-6 text-sm font-semibold text-electric-600 transition group-hover:gap-2.5">
                                {{ $category->published_count }} {{ str('model')->plural($category->published_count) }} · Explore <x-lucide-arrow-right class="size-4" />
                            </span>
                        </div>
                        <img src="{{ asset($category->placeholderImage()) }}" alt="{{ $category->name }} by Huaiwen PC" loading="lazy" width="480" height="360"
                             class="absolute -right-6 bottom-0 w-[58%] transition duration-500 ease-out-soft group-hover:scale-105 group-hover:-translate-x-2">
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============================== FEATURED ============================== --}}
    <section class="bg-white py-20 lg:py-24" aria-labelledby="featured-title">
        <div class="container-page">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                <x-section-header align="left" eyebrow="Featured Products" title="Built for performance and reliability" id="featured-title" />
                <a href="{{ route('products.index') }}" class="btn btn-secondary shrink-0">View all products <x-lucide-arrow-right class="size-4" /></a>
            </div>
            @if ($featured->isEmpty())
                <x-empty-state class="mt-10 card" icon="package" title="No products published yet" description="Our product catalog is being prepared. Please check back soon." />
            @else
                <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($featured as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- ============================== WHY CHOOSE ============================== --}}
    <section class="py-20 lg:py-24" aria-labelledby="why-title">
        <div class="container-page">
            <x-section-header eyebrow="Why Huaiwen PC" title="Why choose {{ setting('company_name') }}" subtitle="Every system is designed around four commitments that matter to businesses and professionals." id="why-title" />
            @php
                $reasons = [
                    ['cpu', 'Reliable Performance', 'Balanced, validated configurations that stay fast and stable through demanding daily workloads.'],
                    ['badge-check', 'Quality Products', 'Carefully selected components and strict quality control on every unit before it leaves our facility.'],
                    ['headset', 'Professional Support', 'Responsive technical assistance from a team that understands your system and your business.'],
                    ['shield-check', 'Warranty Protection', 'Transparent coverage linked to each serial number, verifiable online at any time.'],
                ];
            @endphp
            <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($reasons as [$icon, $title, $text])
                    <div class="card group p-7 transition duration-300 hover:-translate-y-1 hover:shadow-lift">
                        <span class="flex size-12 items-center justify-center rounded-2xl bg-electric-50 text-electric-600 ring-1 ring-electric-100 transition group-hover:bg-electric-500 group-hover:text-white">
                            @svg('lucide-'.$icon, 'size-6')
                        </span>
                        <h3 class="mt-6 text-lg font-bold text-navy-900">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============================== WARRANTY BANNER ============================== --}}
    <section class="pb-20 lg:pb-24" aria-labelledby="verify-title">
        <div class="container-page">
            <div class="relative overflow-hidden rounded-3xl bg-navy-900 px-6 py-12 sm:px-12 lg:px-16 lg:py-16">
                <div class="pointer-events-none absolute inset-0 bg-grid opacity-60"></div>
                <div class="pointer-events-none absolute -right-24 -top-24 size-96 rounded-full bg-electric-500/30 blur-[90px]"></div>
                <div class="relative grid items-center gap-10 lg:grid-cols-2">
                    <div>
                        <span class="flex size-12 items-center justify-center rounded-2xl bg-electric-500 text-white"><x-lucide-scan-line class="size-6" /></span>
                        <h2 id="verify-title" class="mt-6 text-3xl font-bold text-white sm:text-4xl">Verify Your Product Warranty</h2>
                        <p class="mt-4 max-w-lg text-white/70">Enter the serial number (SN) printed on your device label to view product specifications and warranty status instantly.</p>
                    </div>
                    <form action="{{ route('warranty.check') }}" method="POST" class="rounded-2xl bg-white p-2 shadow-2xl sm:flex sm:items-center sm:gap-2" x-data="{ busy: false }" @submit="busy = true">
                        @csrf
                        <label for="home-sn" class="sr-only">Serial Number</label>
                        <div class="flex flex-1 items-center gap-3 px-3">
                            <x-lucide-hash class="size-5 shrink-0 text-slate-400" />
                            <input id="home-sn" name="serial_number" type="text" required minlength="4" maxlength="64" autocomplete="off" spellcheck="false"
                                   placeholder="e.g. HWPC20260001" class="w-full border-0 bg-transparent py-3.5 font-mono text-base uppercase tracking-wide text-ink placeholder:font-sans placeholder:normal-case placeholder:tracking-normal placeholder:text-slate-400 focus:ring-0">
                        </div>
                        <button type="submit" class="btn btn-primary w-full py-3.5 sm:w-auto" :disabled="busy">
                            <x-lucide-loader-circle class="size-4 animate-spin" x-show="busy" x-cloak />
                            Check Now
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================== ABOUT ============================== --}}
    <section class="bg-white py-20 lg:py-24" aria-labelledby="about-title">
        <div class="container-page grid items-center gap-14 lg:grid-cols-2">
            <div class="relative order-2 lg:order-1">
                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-4">
                        <div class="rounded-3xl bg-navy-900 p-8 text-white">
                            <x-lucide-target class="size-7 text-electric-400" />
                            <h3 class="mt-5 text-lg font-bold">Our Vision</h3>
                            <p class="mt-2 text-sm leading-relaxed text-white/70">{{ setting('vision') }}</p>
                        </div>
                        <div class="rounded-3xl bg-electric-50 p-8 ring-1 ring-electric-100">
                            <x-lucide-award class="size-7 text-electric-600" />
                            <p class="mt-4 font-display text-3xl font-bold text-navy-900">100%</p>
                            <p class="mt-1 text-sm text-muted">Units registered with a unique serial number</p>
                        </div>
                    </div>
                    <div class="mt-10 space-y-4">
                        <div class="rounded-3xl bg-surface p-8 ring-1 ring-slate-200/70">
                            <x-lucide-rocket class="size-7 text-electric-600" />
                            <h3 class="mt-5 text-lg font-bold text-navy-900">Our Mission</h3>
                            <ul class="mt-3 space-y-2 text-sm text-muted">
                                @foreach (settings()->missionItems() as $item)
                                    <li class="flex gap-2"><x-lucide-check class="mt-0.5 size-4 shrink-0 text-electric-500" />{{ $item }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <div class="order-1 lg:order-2">
                <x-section-header align="left" eyebrow="About {{ setting('company_name') }}" title="Technology you can depend on, every day" id="about-title" />
                <p class="mt-6 text-base leading-relaxed text-muted">{{ setting('about_text') }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('about') }}" class="btn btn-dark">Learn more about us <x-lucide-arrow-right class="size-4" /></a>
                    <a href="{{ route('contact') }}" class="btn btn-secondary">Contact us</a>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>
