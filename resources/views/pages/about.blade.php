<x-layouts.app>
    @include('partials.page-hero', [
        'eyebrow' => 'About Us',
        'title' => 'About '.setting('company_name'),
        'subtitle' => setting('site_description'),
    ])

    <section class="py-16 lg:py-24">
        <div class="container-page grid items-start gap-14 lg:grid-cols-2">
            <div>
                <x-section-header align="left" eyebrow="Who we are" title="A computer company built on reliability and transparency" />
                <div class="prose-hw mt-6 text-base leading-relaxed text-muted">
                    @foreach (preg_split('/\R{2,}/', trim((string) setting('about_text'))) as $paragraph)
                        <p>{!! nl2br(e($paragraph)) !!}</p>
                    @endforeach
                </div>
                <dl class="mt-10 grid grid-cols-2 gap-4">
                    <div class="card p-6"><dt class="text-sm text-slate-500">Product categories</dt><dd class="mt-2 font-display text-3xl font-bold text-navy-900">{{ $stats['categories'] }}</dd></div>
                    <div class="card p-6"><dt class="text-sm text-slate-500">Published models</dt><dd class="mt-2 font-display text-3xl font-bold text-navy-900">{{ $stats['products'] }}</dd></div>
                </dl>
            </div>
            <div class="space-y-6">
                <div class="relative overflow-hidden rounded-3xl bg-navy-900 p-8 text-white sm:p-10">
                    <div class="pointer-events-none absolute -right-16 -top-16 size-64 rounded-full bg-electric-500/30 blur-3xl"></div>
                    <x-lucide-target class="relative size-8 text-electric-400" />
                    <h2 class="relative mt-5 text-2xl font-bold">Our Vision</h2>
                    <p class="relative mt-3 leading-relaxed text-white/75">{{ setting('vision') }}</p>
                </div>
                <div class="card p-8 sm:p-10">
                    <x-lucide-rocket class="size-8 text-electric-600" />
                    <h2 class="mt-5 text-2xl font-bold text-navy-900">Our Mission</h2>
                    <ul class="mt-5 space-y-4">
                        @foreach (settings()->missionItems() as $item)
                            <li class="flex gap-3 text-slate-700">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-electric-50 text-electric-600"><x-lucide-check class="size-3.5" /></span>
                                {{ $item }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section class="bg-white py-16 lg:py-24">
        <div class="container-page">
            <x-section-header eyebrow="Our values" title="What guides every Huaiwen PC" />
            <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([['gauge', 'Performance', 'Balanced configurations tuned for real-world workloads.'], ['shield-check', 'Reliability', 'Validated components and strict quality control.'], ['eye', 'Transparency', 'Clear specifications and verifiable warranty for every unit.'], ['handshake', 'Partnership', 'Long-term support for businesses and institutions.']] as [$icon, $title, $text])
                    <div class="rounded-2xl bg-surface p-7 ring-1 ring-slate-200/70">
                        <span class="flex size-11 items-center justify-center rounded-xl bg-white text-electric-600 ring-1 ring-slate-200">@svg('lucide-'.$icon, 'size-5')</span>
                        <h3 class="mt-5 font-bold text-navy-900">{{ $title }}</h3>
                        <p class="mt-2 text-sm text-muted">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
            <div class="mt-14 flex flex-col items-center justify-center gap-3 sm:flex-row">
                <a href="{{ route('products.index') }}" class="btn btn-primary">Explore Products <x-lucide-arrow-right class="size-4" /></a>
                <a href="{{ route('contact') }}" class="btn btn-secondary">Contact Us</a>
            </div>
        </div>
    </section>
</x-layouts.app>
