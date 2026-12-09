@props(['variant' => 'dark', 'size' => 'md'])
@php
    $logo = settings()->assetUrl('logo');
    $name = setting('company_name', 'Huaiwen PC');
    $h = $size === 'sm' ? 'h-8' : 'h-9';
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    @if ($logo)
        <img src="{{ $logo }}" alt="{{ $name }} logo" class="{{ $h }} w-auto" width="160" height="36">
    @else
        <svg class="{{ $h }} w-auto shrink-0" viewBox="0 0 40 40" fill="none" aria-hidden="true">
            <rect width="40" height="40" rx="11" fill="{{ $variant === 'light' ? '#ffffff' : '#0a1a33' }}"/>
            <path d="M11 10.5h4.6v7.4h8.8v-7.4H29v19h-4.6v-7.3h-8.8v7.3H11z" fill="{{ $variant === 'light' ? '#0a1a33' : '#ffffff' }}"/>
            <path d="M24.4 10.5H29v4.4l-4.6 3z" fill="#2f6bff"/>
        </svg>
        <span class="font-display text-[1.15rem] font-bold leading-none tracking-tight {{ $variant === 'light' ? 'text-white' : 'text-navy-900' }}">
            {{ str($name)->before(' ') }}<span class="text-electric-500">{{ str($name)->contains(' ') ? ' '.str($name)->after(' ') : '' }}</span>
        </span>
    @endif
</span>
