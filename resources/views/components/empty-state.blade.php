@props(['icon' => 'inbox', 'title', 'description' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-16 text-center']) }}>
    <div class="flex size-14 items-center justify-center rounded-2xl bg-electric-50 text-electric-500 ring-1 ring-electric-100">
        @svg('lucide-'.$icon, 'size-6')
    </div>
    <h3 class="mt-5 text-lg font-semibold text-navy-900">{{ $title }}</h3>
    @if ($description)
        <p class="mt-2 max-w-md text-sm text-muted">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-6">{{ $slot }}</div>
    @endif
</div>
