@props(['label', 'value', 'icon', 'tone' => 'electric', 'href' => null, 'hint' => null])
@php
    $tones = [
        'electric' => 'bg-electric-50 text-electric-600 ring-electric-100',
        'navy' => 'bg-navy-900 text-white ring-navy-800',
        'emerald' => 'bg-emerald-50 text-emerald-600 ring-emerald-100',
        'rose' => 'bg-rose-50 text-rose-600 ring-rose-100',
        'amber' => 'bg-amber-50 text-amber-600 ring-amber-100',
        'slate' => 'bg-slate-100 text-slate-600 ring-slate-200',
    ];
    $tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif class="card group flex items-start justify-between gap-4 p-5 transition {{ $href ? 'hover:-translate-y-0.5 hover:shadow-lift' : '' }}">
    <div>
        <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
        <p class="mt-2 font-display text-3xl font-bold text-navy-900">{{ number_format($value) }}</p>
        @if ($hint)
            <p class="mt-1 text-xs text-slate-400">{{ $hint }}</p>
        @endif
    </div>
    <span class="flex size-11 items-center justify-center rounded-xl ring-1 {{ $tones[$tone] ?? $tones['electric'] }}">
        @svg('lucide-'.$icon, 'size-5')
    </span>
</{{ $tag }}>
