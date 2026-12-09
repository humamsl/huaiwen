{{-- Compact page header: expects $title, optional $subtitle, $eyebrow --}}
<section class="relative overflow-hidden bg-navy-950 text-white">
    <div class="pointer-events-none absolute inset-0 bg-grid opacity-50 [mask-image:linear-gradient(to_bottom,black,transparent)]"></div>
    <div class="pointer-events-none absolute -right-32 -top-48 size-[480px] rounded-full bg-electric-500/25 blur-[110px]"></div>
    <div class="container-page relative py-14 lg:py-16">
        <x-breadcrumbs :light="true" />
        @isset($eyebrow)<p class="eyebrow mt-6 !text-electric-300">{{ $eyebrow }}</p>@endisset
        <h1 class="{{ isset($eyebrow) ? 'mt-3' : 'mt-6' }} max-w-3xl text-3xl font-extrabold text-balance sm:text-4xl lg:text-5xl">{{ $title }}</h1>
        @isset($subtitle)<p class="mt-4 max-w-2xl text-base leading-relaxed text-white/70 sm:text-lg">{{ $subtitle }}</p>@endisset
    </div>
</section>
