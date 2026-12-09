@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex flex-col items-center justify-between gap-4 sm:flex-row">
        <p class="text-sm text-slate-500">
            Showing <span class="font-semibold text-ink">{{ $paginator->firstItem() }}</span>
            to <span class="font-semibold text-ink">{{ $paginator->lastItem() }}</span>
            of <span class="font-semibold text-ink">{{ $paginator->total() }}</span> results
        </p>

        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="inline-flex size-10 items-center justify-center rounded-xl text-slate-300" aria-disabled="true" aria-label="Previous">
                    <x-lucide-chevron-left class="size-4" />
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex size-10 items-center justify-center rounded-xl bg-white text-slate-600 ring-1 ring-slate-200 transition hover:text-electric-600 hover:ring-electric-300" aria-label="Previous">
                    <x-lucide-chevron-left class="size-4" />
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="hidden size-10 items-center justify-center text-sm text-slate-400 sm:inline-flex">{{ $element }}</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="inline-flex size-10 items-center justify-center rounded-xl bg-navy-900 text-sm font-semibold text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="hidden size-10 items-center justify-center rounded-xl bg-white text-sm font-medium text-slate-600 ring-1 ring-slate-200 transition hover:text-electric-600 hover:ring-electric-300 sm:inline-flex" aria-label="Go to page {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex size-10 items-center justify-center rounded-xl bg-white text-slate-600 ring-1 ring-slate-200 transition hover:text-electric-600 hover:ring-electric-300" aria-label="Next">
                    <x-lucide-chevron-right class="size-4" />
                </a>
            @else
                <span class="inline-flex size-10 items-center justify-center rounded-xl text-slate-300" aria-disabled="true" aria-label="Next">
                    <x-lucide-chevron-right class="size-4" />
                </span>
            @endif
        </div>
    </nav>
@endif
