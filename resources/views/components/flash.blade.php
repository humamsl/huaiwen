{{-- Toast notifications for session flash messages --}}
@php
    $messages = collect(['success' => 'circle-check', 'error' => 'circle-x', 'warning' => 'triangle-alert', 'status' => 'info'])
        ->filter(fn ($icon, $key) => session()->has($key))
        ->map(fn ($icon, $key) => ['type' => $key, 'icon' => $icon, 'text' => session($key)]);
    $styles = [
        'success' => 'text-emerald-600 bg-emerald-50',
        'error' => 'text-rose-600 bg-rose-50',
        'warning' => 'text-amber-600 bg-amber-50',
        'status' => 'text-electric-600 bg-electric-50',
    ];
@endphp
<div aria-live="polite" class="pointer-events-none fixed inset-x-0 top-4 z-[70] flex flex-col items-center gap-3 px-4 sm:inset-x-auto sm:right-6 sm:top-6 sm:items-end">
    @foreach ($messages as $message)
        <div x-data="{ show: false }" x-init="$nextTick(() => show = true); setTimeout(() => show = false, 6000)"
             x-show="show" x-cloak
             x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 -translate-y-2 sm:translate-y-0 sm:translate-x-4" x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
             x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             role="{{ $message['type'] === 'error' ? 'alert' : 'status' }}"
             class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-2xl bg-white p-4 shadow-lift ring-1 ring-slate-200">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg {{ $styles[$message['type']] }}">
                @svg('lucide-'.$message['icon'], 'size-4')
            </span>
            <p class="flex-1 pt-1 text-sm font-medium text-slate-700">{{ $message['text'] }}</p>
            <button type="button" @click="show = false" class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="Dismiss">
                <x-lucide-x class="size-4" />
            </button>
        </div>
    @endforeach
</div>
