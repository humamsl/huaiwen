@props(['action', 'title' => 'Delete this item?', 'message' => 'This action cannot be undone.', 'label' => null, 'icon' => true])
<div x-data="{ open: false }" class="inline-flex">
    <button type="button" @click="open = true"
            {{ $attributes->merge(['class' => $label ? 'btn btn-sm bg-rose-50 text-rose-700 hover:bg-rose-100' : 'inline-flex size-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-600']) }}
            aria-label="{{ $label ?? 'Delete' }}" title="{{ $label ?? 'Delete' }}">
        @if ($icon)<x-lucide-trash-2 class="size-4" />@endif
        {{ $label }}
    </button>

    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" @keydown.escape.window="open = false">
            <div x-show="open" x-transition.opacity class="absolute inset-0 bg-navy-950/50 backdrop-blur-sm" @click="open = false"></div>
            <div x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 class="relative w-full max-w-md rounded-2xl bg-white p-6 text-left shadow-2xl">
                <div class="flex gap-4">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                        <x-lucide-triangle-alert class="size-5" />
                    </span>
                    <div>
                        <h3 class="text-base font-semibold text-navy-900">{{ $title }}</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ $message }}</p>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" class="btn btn-sm btn-secondary" @click="open = false">Cancel</button>
                    <form method="POST" action="{{ $action }}" x-data="{ busy: false }" @submit="busy = true">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-danger" :disabled="busy">
                            <x-lucide-loader-circle class="size-4 animate-spin" x-show="busy" x-cloak />
                            Delete
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </template>
</div>
