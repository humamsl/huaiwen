@props(['title' => 'Dashboard'])
@php
    $user = auth()->user();
    $nav = [
        ['Overview', [
            ['Dashboard', 'admin.dashboard', 'layout-dashboard', null, 'admin.dashboard'],
        ]],
        ['Catalog', [
            ['Products', 'admin.products.index', 'package', 'products.manage', 'admin.products.*'],
            ['Product Categories', 'admin.categories.index', 'folder-tree', 'categories.manage', 'admin.categories.*'],
            ['Product Specifications', 'admin.specifications.index', 'list-tree', 'specifications.manage', 'admin.specifications.*'],
        ]],
        ['Warranty', [
            ['Serial Numbers', 'admin.serial-numbers.index', 'scan-barcode', 'serials.manage', 'admin.serial-numbers.*'],
            ['Warranty Management', 'admin.warranties.index', 'shield-check', 'warranties.view', 'admin.warranties.*'],
            ['Import / Export', 'admin.import-export.index', 'arrow-down-up', ['data.import', 'data.export'], 'admin.import-export.*'],
        ]],
        ['System', [
            ['Administrators', 'admin.users.index', 'users', 'users.manage', 'admin.users.*'],
            ['Roles & Permissions', 'admin.roles.index', 'key-round', 'users.manage', 'admin.roles.*'],
            ['Activity Logs', 'admin.activity-logs.index', 'history', 'logs.view', 'admin.activity-logs.*'],
            ['Website Settings', 'admin.settings.edit', 'settings', 'settings.manage', 'admin.settings.*'],
            ['SEO Settings', 'admin.seo.edit', 'search-check', 'settings.manage', 'admin.seo.*'],
        ]],
    ];
    $allowed = fn ($perm) => $perm === null || collect((array) $perm)->contains(fn ($p) => $user->can($p));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · {{ setting('company_name') }} Admin</title>
    <x-favicons />
    @fonts
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="bg-surface" x-data="{ sidebar: false }" @keydown.escape.window="sidebar = false">
    {{-- Mobile overlay --}}
    <div x-show="sidebar" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-navy-950/50 backdrop-blur-sm lg:hidden" @click="sidebar = false"></div>

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col bg-navy-950 text-white/70 transition-transform duration-300 ease-out-soft lg:translate-x-0"
           :class="sidebar && '!translate-x-0'" aria-label="Admin navigation">
        <div class="flex h-16 items-center justify-between px-6">
            <a href="{{ route('admin.dashboard') }}"><x-logo variant="light" size="sm" /></a>
            <button type="button" class="rounded-lg p-1.5 hover:bg-white/10 lg:hidden" @click="sidebar = false" aria-label="Close menu"><x-lucide-x class="size-5" /></button>
        </div>
        <nav class="flex-1 space-y-6 overflow-y-auto px-4 py-4">
            @foreach ($nav as [$group, $items])
                @php($visible = collect($items)->filter(fn ($i) => $allowed($i[3])))
                @if ($visible->isNotEmpty())
                    <div>
                        <p class="px-3 text-[11px] font-semibold uppercase tracking-[0.14em] text-white/35">{{ $group }}</p>
                        <ul class="mt-2 space-y-0.5">
                            @foreach ($visible as [$label, $route, $icon, $perm, $pattern])
                                @php($active = request()->routeIs($pattern))
                                <li>
                                    <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                                       class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ $active ? 'bg-electric-500 text-white shadow-lg shadow-electric-500/20' : 'hover:bg-white/5 hover:text-white' }}">
                                        @svg('lucide-'.$icon, 'size-[18px] shrink-0 '.($active ? '' : 'text-white/45 group-hover:text-white'))
                                        {{ $label }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endforeach
        </nav>
        <div class="border-t border-white/10 p-4">
            <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition hover:bg-white/5 hover:text-white">
                <x-lucide-globe class="size-[18px] text-white/45" /> View Website <x-lucide-external-link class="ml-auto size-3.5 opacity-50" />
            </a>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition hover:bg-rose-500/10 hover:text-rose-300">
                    <x-lucide-log-out class="size-[18px] text-white/45" /> Logout
                </button>
            </form>
        </div>
    </aside>

    <div class="lg:pl-72">
        {{-- Topbar --}}
        <header class="sticky top-0 z-30 flex h-16 items-center gap-4 border-b border-slate-200/70 bg-white/85 px-4 backdrop-blur-xl sm:px-6 lg:px-8">
            <button type="button" class="-ml-1 rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" @click="sidebar = true" aria-label="Open menu">
                <x-lucide-menu class="size-5" />
            </button>
            <p class="truncate text-sm font-semibold text-navy-900">{{ $title }}</p>
            <div class="ml-auto flex items-center gap-2">
                @can('serials.manage')
                    <a href="{{ route('admin.serial-numbers.create') }}" class="btn btn-sm btn-primary hidden sm:inline-flex"><x-lucide-plus class="size-4" /> Register SN</a>
                @endcan
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" @click="open = !open" class="flex items-center gap-2.5 rounded-xl p-1.5 pr-2.5 transition hover:bg-slate-100" :aria-expanded="open.toString()">
                        <span class="flex size-8 items-center justify-center rounded-lg bg-navy-900 text-xs font-bold text-white">{{ $user->initials() }}</span>
                        <span class="hidden text-left sm:block">
                            <span class="block text-sm font-semibold leading-tight text-navy-900">{{ $user->name }}</span>
                            <span class="block text-[11px] leading-tight text-slate-500">{{ $user->role?->name }}</span>
                        </span>
                        <x-lucide-chevron-down class="size-4 text-slate-400" />
                    </button>
                    <div x-show="open" x-cloak x-transition.origin.top.right class="absolute right-0 mt-2 w-56 overflow-hidden rounded-xl bg-white p-1.5 shadow-lift ring-1 ring-slate-200">
                        <a href="{{ route('admin.profile.edit') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50"><x-lucide-user-cog class="size-4 text-slate-400" /> Profile & Password</a>
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-rose-600 hover:bg-rose-50"><x-lucide-log-out class="size-4" /> Logout</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            @if ($errors->any() && ! $errors->hasBag('password'))
                <div class="mb-6 flex gap-3 rounded-2xl bg-rose-50 p-4 text-sm text-rose-700 ring-1 ring-rose-200" role="alert">
                    <x-lucide-circle-alert class="size-5 shrink-0" />
                    <div>
                        <p class="font-semibold">Please fix the following {{ str('error')->plural($errors->count()) }}:</p>
                        <ul class="mt-1 list-inside list-disc space-y-0.5">
                            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    </div>
                </div>
            @endif
            {{ $slot }}
        </main>
    </div>
    <x-flash />
    @stack('scripts')
</body>
</html>
