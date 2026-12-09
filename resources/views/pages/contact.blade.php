@php
    $supportEmail = setting('support_email', setting('company_email'));
    $subject = $product ? "Support request: {$product->name} ({$product->model_number})" : 'Huaiwen PC inquiry';
    $whatsapp = settings()->whatsappUrl($product ? "Hello Huaiwen PC, I need support for {$product->name} ({$product->model_number})." : 'Hello Huaiwen PC, I would like to ask about your products.');
@endphp
<x-layouts.app>
    @include('partials.page-hero', [
        'eyebrow' => 'Contact Us',
        'title' => 'We are here to help',
        'subtitle' => 'Reach our team for product information, technical support and warranty assistance.',
    ])

    <section class="py-16 lg:py-20">
        <div class="container-page">
            @if ($product)
                <div class="card mb-8 flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
                    <img src="{{ $product->thumbnailUrl() }}" alt="{{ $product->imageAltText() }}" class="h-20 w-28 shrink-0 rounded-xl bg-slate-50 object-contain p-2 ring-1 ring-slate-200" width="112" height="80">
                    <div class="flex-1">
                        <p class="text-xs font-semibold uppercase tracking-wide text-electric-600">Support for</p>
                        <p class="font-bold text-navy-900">{{ $product->name }}</p>
                        <p class="font-mono text-sm text-slate-500">{{ $product->model_number }}</p>
                    </div>
                    <p class="text-sm text-muted sm:max-w-xs">Please include your unit serial number (SN) when contacting us so we can help faster.</p>
                </div>
            @endif

            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-4">
                @if ($supportEmail)
                    <a href="mailto:{{ $supportEmail }}?subject={{ rawurlencode($subject) }}" class="card group p-7 transition hover:-translate-y-1 hover:shadow-lift">
                        <span class="flex size-12 items-center justify-center rounded-2xl bg-electric-50 text-electric-600 transition group-hover:bg-electric-500 group-hover:text-white"><x-lucide-mail class="size-6" /></span>
                        <h2 class="mt-5 font-bold text-navy-900">Email Support</h2>
                        <p class="mt-1 break-all text-sm text-muted">{{ $supportEmail }}</p>
                        <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-electric-600">Send email <x-lucide-arrow-right class="size-4" /></span>
                    </a>
                @endif
                @if ($phone = setting('company_phone'))
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="card group p-7 transition hover:-translate-y-1 hover:shadow-lift">
                        <span class="flex size-12 items-center justify-center rounded-2xl bg-electric-50 text-electric-600 transition group-hover:bg-electric-500 group-hover:text-white"><x-lucide-phone class="size-6" /></span>
                        <h2 class="mt-5 font-bold text-navy-900">Phone</h2>
                        <p class="mt-1 text-sm text-muted">{{ $phone }}</p>
                        <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-electric-600">Call us <x-lucide-arrow-right class="size-4" /></span>
                    </a>
                @endif
                @if ($whatsapp)
                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" class="card group p-7 transition hover:-translate-y-1 hover:shadow-lift">
                        <span class="flex size-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 transition group-hover:bg-emerald-500 group-hover:text-white"><x-lucide-message-circle class="size-6" /></span>
                        <h2 class="mt-5 font-bold text-navy-900">WhatsApp</h2>
                        <p class="mt-1 text-sm text-muted">{{ setting('whatsapp') }}</p>
                        <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-emerald-600">Start chat <x-lucide-arrow-right class="size-4" /></span>
                    </a>
                @endif
                <div class="card p-7">
                    <span class="flex size-12 items-center justify-center rounded-2xl bg-electric-50 text-electric-600"><x-lucide-map-pin class="size-6" /></span>
                    <h2 class="mt-5 font-bold text-navy-900">Office</h2>
                    <p class="mt-1 text-sm text-muted">{{ setting('address') }}</p>
                    @if ($hours = setting('business_hours'))
                        <p class="mt-3 flex items-center gap-1.5 text-xs text-slate-500"><x-lucide-clock class="size-3.5" /> {{ $hours }}</p>
                    @endif
                </div>
            </div>

            <div class="mt-10 grid gap-6 lg:grid-cols-2">
                <div class="rounded-3xl bg-navy-900 p-8 text-white sm:p-10">
                    <x-lucide-shield-check class="size-8 text-electric-400" />
                    <h2 class="mt-5 text-2xl font-bold">Warranty questions?</h2>
                    <p class="mt-2 text-white/70">Check your product warranty status instantly using the serial number on your device label.</p>
                    <a href="{{ route('warranty.show') }}" class="btn btn-primary mt-6">Check Warranty</a>
                </div>
                <div class="card p-8 sm:p-10">
                    <x-lucide-package-search class="size-8 text-electric-600" />
                    <h2 class="mt-5 text-2xl font-bold text-navy-900">Product information</h2>
                    <p class="mt-2 text-muted">Browse our desktop and all-in-one PC catalog with full specifications for every model.</p>
                    <a href="{{ route('products.index') }}" class="btn btn-secondary mt-6">Browse Products</a>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>
