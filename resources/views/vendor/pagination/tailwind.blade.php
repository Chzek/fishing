@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-3.5 pb-1 px-1">
        <!-- Results Counter Text -->
        <div class="text-xs text-slate-500 dark:text-slate-400 font-medium">
            Showing <span class="font-bold text-slate-800 dark:text-slate-100 font-mono">{{ $paginator->firstItem() }}</span> to <span class="font-bold text-slate-800 dark:text-slate-100 font-mono">{{ $paginator->lastItem() }}</span> of <span class="font-bold text-slate-900 dark:text-white font-mono">{{ number_format($paginator->total()) }}</span> results
        </div>

        <div class="flex items-center gap-1.5">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <span class="inline-flex items-center px-3 py-1.5 text-xs font-semibold text-slate-300 dark:text-slate-600 bg-slate-100/70 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-800 rounded-lg cursor-not-allowed select-none">
                    ← Prev
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center px-3 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 border border-slate-200/80 dark:border-slate-700 rounded-lg transition-all shadow-2xs hover:border-teal-500/50 cursor-pointer">
                    ← Prev
                </a>
            @endif

            {{-- Pagination Elements --}}
            <div class="hidden md:flex items-center gap-1">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="px-2.5 py-1 text-xs font-semibold text-slate-400 dark:text-slate-500">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="inline-flex items-center px-3 py-1.5 text-xs font-bold text-teal-700 dark:text-teal-300 bg-teal-50 dark:bg-teal-950/60 border border-teal-200/80 dark:border-teal-800/80 rounded-lg shadow-2xs font-mono">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" class="inline-flex items-center px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:text-teal-700 dark:hover:text-teal-300 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 border border-slate-200/80 dark:border-slate-700 rounded-lg transition-all hover:border-teal-500/40 shadow-2xs font-mono cursor-pointer">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center px-3 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 border border-slate-200/80 dark:border-slate-700 rounded-lg transition-all shadow-2xs hover:border-teal-500/50 cursor-pointer">
                    Next →
                </a>
            @else
                <span class="inline-flex items-center px-3 py-1.5 text-xs font-semibold text-slate-300 dark:text-slate-600 bg-slate-100/70 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-800 rounded-lg cursor-not-allowed select-none">
                    Next →
                </span>
            @endif
        </div>
    </nav>
@endif
