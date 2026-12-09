@php
    $links = [
        ['label' => 'Home', 'url' => route('home'), 'active' => request()->routeIs('home')],
        ['label' => 'Products', 'url' => route('products.index'), 'active' => request()->routeIs('products.*'), 'children' => true],
        ['label' => 'Warranty Check', 'url' => route('warranty.show'), 'active' => request()->routeIs('warranty.*')],
        ['label' => 'About Us', 'url' => route('about'), 'active' => request()->routeIs('about')],
        ['label' => 'Contact', 'url' => route('contact'), 'active' => request()->routeIs('contact')],
    ];
@endphp
<header x-data="{ mobile: false, search: false, scrolled: false }"
        x-init="scrolled = window.scrollY > 8"
        @scroll.window.passive="scrolled = window.scrollY > 8"
        @keydown.escape.window="search = false; mobile = false"
        class="sticky top-0 z-50 transition duration-300"
        :class="scrolled ? 'bg-white/85 shadow-[0_1px_0_rgb(15_23_42/0.06)] backdrop-blur-xl' : 'bg-white'">
    <nav class="container-page flex h-[72px] items-center justify-between gap-6" aria-label="Main navigation">
        <a href="{{ route('home') }}" class="shrink-0" aria-label="{{ setting('company_name') }} home">
            <x-logo />
        </a>

        {{-- Desktop links --}}
        <ul class="hidden items-center gap-1 lg:flex">
            @foreach ($links as $link)
                @if (! empty($link['children']))
                    <li class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                        <a href="{{ $link['url'] }}" @focus="open = true"
                           class="inline-flex items-center gap-1 rounded-lg px-3.5 py-2 text-[15px] font-medium transition {{ $link['active'] ? 'text-electric-600' : 'text-slate-600 hover:text-navy-900' }}"
                           :aria-expanded="open.toString()" aria-haspopup="true">
                            {{ $link['label'] }}
                            <x-lucide-chevron-down class="size-4 transition" ::class="open && 'rotate-180'" />
                        </a>
                        <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-150" x-transition:leave-end="opacity-0"
                             class="absolute left-1/2 top-full w-[380px] -translate-x-1/2 pt-3" @focusout="if (!$el.contains($event.relatedTarget)) open = false">
                            <div class="overflow-hidden rounded-2xl bg-white p-2 shadow-lift ring-1 ring-slate-200">
                                @foreach ($navCategories as $category)
                                    <a href="{{ $category->url() }}" class="flex items-start gap-3 rounded-xl p-3 transition hover:bg-slate-50">
                                        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-electric-50 text-electric-600">
                                            @svg('lucide-'.$category->iconName(), 'size-5')
                                        </span>
                                        <span>
                                            <span class="block text-sm font-semibold text-navy-900">{{ $category->name }}</span>
                                            <span class="block text-xs text-slate-500">{{ $category->tagline }}</span>
                                        </span>
                                    </a>
                                @endforeach
                                <a href="{{ route('products.index') }}" class="mt-1 flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3 text-sm font-semibold text-navy-900 transition hover:bg-electric-50 hover:text-electric-700">
                                    View all products <x-lucide-arrow-right class="size-4" />
                                </a>
                            </div>
                        </div>
                    </li>
                @else
                    <li>
                        <a href="{{ $link['url'] }}" @if ($link['active']) aria-current="page" @endif
                           class="relative rounded-lg px-3.5 py-2 text-[15px] font-medium transition {{ $link['active'] ? 'text-electric-600' : 'text-slate-600 hover:text-navy-900' }}">
                            {{ $link['label'] }}
                        </a>
                    </li>
                @endif
            @endforeach
        </ul>

        <div class="flex items-center gap-2">
            <button type="button" @click="search = true; $nextTick(() => $refs.searchInput.focus())"
                    class="inline-flex size-10 items-center justify-center rounded-xl text-slate-600 transition hover:bg-slate-100 hover:text-navy-900" aria-label="Search products">
                <x-lucide-search class="size-5" />
            </button>
            <a href="{{ route('warranty.show') }}" class="btn btn-sm btn-dark hidden sm:inline-flex">
                <x-lucide-shield-check class="size-4" /> Check Warranty
            </a>
            <button type="button" @click="mobile = !mobile" class="inline-flex size-10 items-center justify-center rounded-xl text-navy-900 transition hover:bg-slate-100 lg:hidden"
                    :aria-expanded="mobile.toString()" aria-controls="mobile-menu" aria-label="Toggle menu">
                <x-lucide-menu class="size-6" x-show="!mobile" />
                <x-lucide-x class="size-6" x-show="mobile" x-cloak />
            </button>
        </div>
    </nav>

    {{-- Mobile menu --}}
    <div id="mobile-menu" x-show="mobile" x-cloak x-collapse class="border-t border-slate-100 bg-white lg:hidden">
        <div class="container-page space-y-1 py-4">
            @foreach ($links as $link)
                <a href="{{ $link['url'] }}" class="flex items-center justify-between rounded-xl px-4 py-3 text-base font-medium {{ $link['active'] ? 'bg-electric-50 text-electric-700' : 'text-slate-700 hover:bg-slate-50' }}">
                    {{ $link['label'] }}
                    <x-lucide-chevron-right class="size-4 opacity-40" />
                </a>
                @if (! empty($link['children']))
                    <div class="ml-4 space-y-1 border-l border-slate-200 pl-3">
                        @foreach ($navCategories as $category)
                            <a href="{{ $category->url() }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50">
                                @svg('lucide-'.$category->iconName(), 'size-4 text-electric-500') {{ $category->name }}
                            </a>
                        @endforeach
                    </div>
                @endif
            @endforeach
            <a href="{{ route('warranty.show') }}" class="btn btn-primary mt-3 w-full sm:hidden">
                <x-lucide-shield-check class="size-4" /> Check Warranty
            </a>
        </div>
    </div>

    {{-- Search overlay --}}
    <template x-teleport="body">
        <div x-show="search" x-cloak class="fixed inset-0 z-[60]" role="dialog" aria-modal="true" aria-label="Search products">
            <div x-show="search" x-transition.opacity class="absolute inset-0 bg-navy-950/60 backdrop-blur-sm" @click="search = false"></div>
            <div x-show="search" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-4" x-transition:enter-end="opacity-100 translate-y-0"
                 class="relative mx-auto mt-20 w-[calc(100%-2rem)] max-w-2xl rounded-2xl bg-white p-3 shadow-2xl">
                <form action="{{ route('products.index') }}" method="GET" class="flex items-center gap-3">
                    <x-lucide-search class="ml-3 size-5 shrink-0 text-slate-400" />
                    <label for="global-search" class="sr-only">Search products by name or model</label>
                    <input x-ref="searchInput" id="global-search" type="search" name="q" maxlength="100" placeholder="Search products by name or model number…"
                           class="w-full border-0 bg-transparent py-3 text-base text-ink placeholder:text-slate-400 focus:ring-0">
                    <button type="submit" class="btn btn-primary btn-sm shrink-0">Search</button>
                </form>
                <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 px-3 pb-1 pt-3 text-xs text-slate-500">
                    <span>Looking for warranty status?</span>
                    <a href="{{ route('warranty.show') }}" class="font-semibold text-electric-600 hover:underline">Verify by serial number →</a>
                    <kbd class="ml-auto hidden rounded border border-slate-200 px-1.5 py-0.5 font-sans text-[11px] sm:inline">Esc</kbd>
                </div>
            </div>
        </div>
    </template>
</header>
