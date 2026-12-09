@props(['light' => false])
@php($crumbs = seo()->getBreadcrumbs())
@if (count($crumbs) > 1)
    <nav aria-label="Breadcrumb" {{ $attributes }}>
        <ol class="flex flex-wrap items-center gap-1.5 text-sm {{ $light ? 'text-white/60' : 'text-slate-500' }}">
            @foreach ($crumbs as $crumb)
                <li class="flex items-center gap-1.5">
                    @if (! $loop->first)
                        <x-lucide-chevron-right class="size-3.5 opacity-60" aria-hidden="true" />
                    @endif
                    @if ($loop->last)
                        <span aria-current="page" class="font-medium {{ $light ? 'text-white' : 'text-navy-900' }}">{{ $crumb['label'] }}</span>
                    @else
                        <a href="{{ $crumb['url'] }}" class="transition {{ $light ? 'hover:text-white' : 'hover:text-electric-600' }}">{{ $crumb['label'] }}</a>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
