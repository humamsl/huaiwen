@props(['eyebrow' => null, 'title', 'subtitle' => null, 'align' => 'center', 'as' => 'h2', 'light' => false])
<div {{ $attributes->merge(['class' => $align === 'center' ? 'mx-auto max-w-2xl text-center' : 'max-w-2xl']) }}>
    @if ($eyebrow)
        <p class="eyebrow {{ $light ? '!text-electric-300' : '' }}">{{ $eyebrow }}</p>
    @endif
    <{{ $as }} class="mt-3 text-3xl font-bold text-balance sm:text-4xl {{ $light ? 'text-white' : 'text-navy-900' }}">{{ $title }}</{{ $as }}>
    @if ($subtitle)
        <p class="mt-4 text-base leading-relaxed sm:text-lg {{ $light ? 'text-white/70' : 'text-muted' }}">{{ $subtitle }}</p>
    @endif
</div>
