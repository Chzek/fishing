@props(['name', 'showReturn' => false, 'showAdd' => false])

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <h2 class="text-xl font-bold text-slate-900 dark:text-white tracking-tight flex items-center gap-2">
        <x-lucide-layers class="w-5 h-5 text-teal-600 dark:text-teal-400" />
        <span>{{ ucfirst($name) }} Index</span>
    </h2>
    @if($showAdd || $showReturn)
        <div class="flex items-center gap-2">
            @if($showAdd && view()->exists(implode(".", [$name, 'create'])))
                <a href="/{{ $name }}/create" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-teal-600 hover:bg-teal-500 text-white font-semibold text-xs rounded-xl shadow transition-colors">
                    <x-lucide-plus class="w-3.5 h-3.5" />
                    <span>Add {{ ucfirst($name) }}</span>
                </a>
            @endif
            @if($showReturn)
                <a href="/" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-semibold text-xs rounded-xl border border-slate-200 dark:border-slate-700 transition-colors">
                    <x-lucide-arrow-left class="w-3.5 h-3.5" />
                    <span>Return</span>
                </a>
            @endif
        </div>
    @endif
</div>