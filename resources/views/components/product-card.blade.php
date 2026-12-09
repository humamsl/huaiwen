@props(['product', 'headingLevel' => 'h3'])
<article class="group relative flex flex-col overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/80 shadow-card transition duration-300 ease-out-soft hover:-translate-y-1 hover:shadow-lift hover:ring-electric-200">
    <div class="relative aspect-[4/3] overflow-hidden bg-gradient-to-b from-slate-50 to-slate-100">
        <img src="{{ $product->thumbnailUrl() }}" alt="{{ $product->imageAltText() }}" loading="lazy" decoding="async"
             width="640" height="480"
             class="size-full object-contain p-6 transition duration-500 ease-out-soft group-hover:scale-[1.04]">
        <span class="absolute left-4 top-4 inline-flex items-center gap-1.5 rounded-full bg-white/90 px-3 py-1 text-xs font-semibold text-navy-800 ring-1 ring-slate-200 backdrop-blur">
            @svg('lucide-'.$product->category->iconName(), 'size-3.5 text-electric-500')
            {{ $product->category->name }}
        </span>
        @if ($product->is_featured)
            <span class="absolute right-4 top-4 rounded-full bg-navy-900 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide text-white">Featured</span>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-6">
        <p class="font-mono text-xs font-medium tracking-wide text-electric-600">{{ $product->model_number }}</p>
        <{{ $headingLevel }} class="mt-1.5 text-lg font-bold leading-snug text-navy-900">
            <a href="{{ $product->url() }}" class="after:absolute after:inset-0 focus:outline-none">{{ $product->name }}</a>
        </{{ $headingLevel }}>
        @if ($product->short_description)
            <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-muted">{{ $product->short_description }}</p>
        @endif

        @if ($product->cardSpecs()->isNotEmpty())
            <dl class="mt-4 space-y-1.5 border-t border-slate-100 pt-4 text-[13px]">
                @foreach ($product->cardSpecs() as $spec)
                    <div class="flex gap-2">
                        <dt class="w-24 shrink-0 text-slate-400">{{ str($spec->label)->before(' (') }}</dt>
                        <dd class="line-clamp-1 font-medium text-slate-700">{{ $spec->value }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif

        <div class="mt-auto pt-5">
            <span class="inline-flex items-center gap-1.5 text-sm font-semibold text-electric-600 transition group-hover:gap-2.5">
                View Details <x-lucide-arrow-right class="size-4" />
            </span>
        </div>
    </div>
</article>
