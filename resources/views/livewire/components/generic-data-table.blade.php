<div x-data="dataTable({ tableId: '{{ str_replace('\\', '_', $modelClass) }}', defaultDensity: 'normal', columns: {{ \Illuminate\Support\Js::from($columns) }} })" class="space-y-4">
    <!-- Livewire Interactive Toolbar styled with x-table.wrapper design system -->
    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 p-3 sm:p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 transition-colors">
        <div class="flex flex-wrap items-center gap-2.5 flex-1 min-w-[240px]">
            <!-- Database Search Input -->
            <div class="inline-flex items-center flex-1 min-w-[200px] max-w-md shadow-2xs rounded-lg">
                <div class="relative flex-1">
                    <x-lucide-search class="w-4 h-4 text-slate-400 dark:text-slate-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input 
                        type="text" 
                        wire:model.live.debounce.300ms="search" 
                        placeholder="{{ $searchPlaceholder }}" 
                        class="w-full h-9 pl-9 pr-8 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/90 font-medium text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition-all"
                    />
                    @if($search)
                        <button 
                            wire:click="$set('search', '')" 
                            type="button"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-0.5 cursor-pointer transition-colors"
                            title="Clear search"
                        >
                            <x-lucide-x class="w-3.5 h-3.5" />
                        </button>
                    @endif
                </div>
            </div>

            <!-- Pluggable Dynamic Filters Toolbar -->
            @foreach($filters as $flt)
                @php
                    $fKey = $flt['key'] ?? null;
                    $fType = $flt['type'] ?? 'select';
                @endphp
                @if($fKey)
                    @if($fType === 'select')
                        <select wire:model.live="filterState.{{ $fKey }}" class="h-9 px-3 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/90 font-semibold text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-teal-500/20 cursor-pointer transition-colors">
                            <option value="">{{ $flt['label'] ?? 'All ' . ucfirst($fKey) }}</option>
                            @foreach(($flt['options'] ?? []) as $optVal => $optLabel)
                                <option value="{{ $optVal }}">{{ $optLabel }}</option>
                            @endforeach
                        </select>
                    @elseif($fType === 'operator_number')
                        @php
                            $opKey = $flt['operatorKey'] ?? ($fKey . 'Operator');
                        @endphp
                        <div class="flex items-center gap-1.5 shrink-0">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $flt['label'] ?? ucfirst($fKey) }}</span>
                            <select wire:model.live="filterState.{{ $opKey }}" class="h-9 px-2 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/90 font-bold text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-teal-500/20 cursor-pointer transition-colors">
                                <option value=">">&gt;</option>
                                <option value="=">=</option>
                                <option value="<">&lt;</option>
                            </select>
                            <input 
                                type="number" 
                                step="0.25" 
                                wire:model.live.debounce.300ms="filterState.{{ $fKey }}" 
                                placeholder="{{ $flt['placeholder'] ?? 'Value...' }}" 
                                class="h-9 px-2.5 w-20 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/90 font-mono text-slate-800 dark:text-slate-200 focus:ring-2 focus:ring-teal-500/20 transition-colors"
                            />
                        </div>
                    @elseif($fType === 'date_range')
                        @php
                            $pKey = $flt['presetKey'] ?? ($fKey . 'Preset');
                            $sKey = $flt['startKey'] ?? ($fKey . 'Start');
                            $eKey = $flt['endKey'] ?? ($fKey . 'End');
                            $activePreset = $filterState[$pKey] ?? '';
                        @endphp
                        <div x-data="{ open: false }" @click.outside="open = false" class="relative inline-flex items-center shrink-0">
                            <!-- Trigger Button -->
                            <button 
                                @click="open = !open" 
                                type="button" 
                                class="h-9 px-3 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/90 font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 focus:ring-2 focus:ring-teal-500/20 flex items-center gap-2 transition-all cursor-pointer shadow-xs"
                            >
                                <x-lucide-calendar class="w-3.5 h-3.5 text-teal-600 dark:text-teal-400" />
                                <span>
                                    @switch($activePreset)
                                        @case('today') Today @break
                                        @case('yesterday') Yesterday @break
                                        @case('this_week') Last 7 Days @break
                                        @case('this_month') This Month (30 Days) @break
                                        @case('this_season') This Season ({{ date('Y') }}) @break
                                        @case('last_season') Last Season ({{ date('Y') - 1 }}) @break
                                        @case('custom') Custom Range... @break
                                        @default All Dates
                                    @endswitch
                                </span>
                                <x-lucide-chevron-down class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" ::class="{ 'rotate-180': open }" />
                            </button>

                            <!-- Floating Tailwind Popover Card -->
                            <div 
                                x-show="open" 
                                x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="transform opacity-0 scale-95"
                                x-transition:enter-end="transform opacity-100 scale-100"
                                x-transition:leave="transition ease-in duration-75"
                                x-transition:leave-start="transform opacity-100 scale-100"
                                x-transition:leave-end="transform opacity-0 scale-95"
                                class="absolute left-0 top-full mt-1.5 w-60 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 shadow-xl z-50 p-1.5 space-y-0.5"
                                style="display: none;"
                            >
                                <div class="px-2.5 py-1.5 text-[10px] font-extrabold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Filter by Date</div>

                                <button 
                                    @click="$wire.set('filterState.{{ $pKey }}', ''); open = false;" 
                                    type="button" 
                                    class="w-full text-left px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center justify-between transition-colors cursor-pointer {{ empty($activePreset) ? 'bg-teal-50 dark:bg-teal-950/80 text-teal-700 dark:text-teal-300 font-bold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                                >
                                    <div class="flex items-center gap-2">
                                        <x-lucide-layers class="w-3.5 h-3.5 text-slate-400" />
                                        <span>All Dates</span>
                                    </div>
                                    @if(empty($activePreset))
                                        <x-lucide-check class="w-3.5 h-3.5 text-teal-600 dark:text-teal-400" />
                                    @endif
                                </button>

                                <button 
                                    @click="$wire.set('filterState.{{ $pKey }}', 'today'); open = false;" 
                                    type="button" 
                                    class="w-full text-left px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center justify-between transition-colors cursor-pointer {{ $activePreset === 'today' ? 'bg-teal-50 dark:bg-teal-950/80 text-teal-700 dark:text-teal-300 font-bold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                                >
                                    <div class="flex items-center gap-2">
                                        <x-lucide-clock class="w-3.5 h-3.5 text-slate-400" />
                                        <span>Today</span>
                                    </div>
                                    @if($activePreset === 'today')
                                        <x-lucide-check class="w-3.5 h-3.5 text-teal-600 dark:text-teal-400" />
                                    @endif
                                </button>

                                <button 
                                    @click="$wire.set('filterState.{{ $pKey }}', 'yesterday'); open = false;" 
                                    type="button" 
                                    class="w-full text-left px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center justify-between transition-colors cursor-pointer {{ $activePreset === 'yesterday' ? 'bg-teal-50 dark:bg-teal-950/80 text-teal-700 dark:text-teal-300 font-bold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                                >
                                    <div class="flex items-center gap-2">
                                        <x-lucide-history class="w-3.5 h-3.5 text-slate-400" />
                                        <span>Yesterday</span>
                                    </div>
                                    @if($activePreset === 'yesterday')
                                        <x-lucide-check class="w-3.5 h-3.5 text-teal-600 dark:text-teal-400" />
                                    @endif
                                </button>

                                <button 
                                    @click="$wire.set('filterState.{{ $pKey }}', 'this_week'); open = false;" 
                                    type="button" 
                                    class="w-full text-left px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center justify-between transition-colors cursor-pointer {{ $activePreset === 'this_week' ? 'bg-teal-50 dark:bg-teal-950/80 text-teal-700 dark:text-teal-300 font-bold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                                >
                                    <div class="flex items-center gap-2">
                                        <x-lucide-calendar-days class="w-3.5 h-3.5 text-slate-400" />
                                        <span>Last 7 Days</span>
                                    </div>
                                    @if($activePreset === 'this_week')
                                        <x-lucide-check class="w-3.5 h-3.5 text-teal-600 dark:text-teal-400" />
                                    @endif
                                </button>

                                <button 
                                    @click="$wire.set('filterState.{{ $pKey }}', 'this_month'); open = false;" 
                                    type="button" 
                                    class="w-full text-left px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center justify-between transition-colors cursor-pointer {{ $activePreset === 'this_month' ? 'bg-teal-50 dark:bg-teal-950/80 text-teal-700 dark:text-teal-300 font-bold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                                >
                                    <div class="flex items-center gap-2">
                                        <x-lucide-calendar-range class="w-3.5 h-3.5 text-slate-400" />
                                        <span>This Month (30 Days)</span>
                                    </div>
                                    @if($activePreset === 'this_month')
                                        <x-lucide-check class="w-3.5 h-3.5 text-teal-600 dark:text-teal-400" />
                                    @endif
                                </button>

                                <button 
                                    @click="$wire.set('filterState.{{ $pKey }}', 'this_season'); open = false;" 
                                    type="button" 
                                    class="w-full text-left px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center justify-between transition-colors cursor-pointer {{ $activePreset === 'this_season' ? 'bg-teal-50 dark:bg-teal-950/80 text-teal-700 dark:text-teal-300 font-bold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                                >
                                    <div class="flex items-center gap-2">
                                        <x-lucide-sun class="w-3.5 h-3.5 text-slate-400" />
                                        <span>This Season ({{ date('Y') }})</span>
                                    </div>
                                    @if($activePreset === 'this_season')
                                        <x-lucide-check class="w-3.5 h-3.5 text-teal-600 dark:text-teal-400" />
                                    @endif
                                </button>

                                <button 
                                    @click="$wire.set('filterState.{{ $pKey }}', 'last_season'); open = false;" 
                                    type="button" 
                                    class="w-full text-left px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center justify-between transition-colors cursor-pointer {{ $activePreset === 'last_season' ? 'bg-teal-50 dark:bg-teal-950/80 text-teal-700 dark:text-teal-300 font-bold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                                >
                                    <div class="flex items-center gap-2">
                                        <x-lucide-snowflake class="w-3.5 h-3.5 text-slate-400" />
                                        <span>Last Season ({{ date('Y') - 1 }})</span>
                                    </div>
                                    @if($activePreset === 'last_season')
                                        <x-lucide-check class="w-3.5 h-3.5 text-teal-600 dark:text-teal-400" />
                                    @endif
                                </button>

                                <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>

                                <button 
                                    @click="$wire.set('filterState.{{ $pKey }}', 'custom'); open = false;" 
                                    type="button" 
                                    class="w-full text-left px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center justify-between transition-colors cursor-pointer {{ $activePreset === 'custom' ? 'bg-teal-50 dark:bg-teal-950/80 text-teal-700 dark:text-teal-300 font-bold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                                >
                                    <div class="flex items-center gap-2">
                                        <x-lucide-sliders class="w-3.5 h-3.5 text-slate-400" />
                                        <span>Custom Range...</span>
                                    </div>
                                    @if($activePreset === 'custom')
                                        <x-lucide-check class="w-3.5 h-3.5 text-teal-600 dark:text-teal-400" />
                                    @endif
                                </button>
                            </div>

                            @if($activePreset === 'custom')
                                <div class="inline-flex items-center gap-1.5 ml-2">
                                    <input 
                                        type="date" 
                                        wire:model.live="filterState.{{ $sKey }}" 
                                        class="h-9 px-2 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/90 font-mono text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-teal-500/20 transition-colors"
                                        title="Start Date"
                                    />
                                    <span class="text-slate-400 text-xs">–</span>
                                    <input 
                                        type="date" 
                                        wire:model.live="filterState.{{ $eKey }}" 
                                        class="h-9 px-2 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/90 font-mono text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-teal-500/20 transition-colors"
                                        title="End Date"
                                    />
                                </div>
                            @endif
                        </div>
                    @elseif($fType === 'text')
                        <input 
                            type="text" 
                            wire:model.live.debounce.300ms="filterState.{{ $fKey }}" 
                            placeholder="{{ $flt['label'] ?? 'Filter...' }}" 
                            class="h-9 px-3 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/90 font-medium text-slate-800 dark:text-slate-200 focus:ring-2 focus:ring-teal-500/20 transition-colors"
                        />
                    @elseif($fType === 'boolean')
                        <label class="inline-flex items-center gap-1.5 px-2.5 h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/90 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer select-none transition-colors">
                            <input 
                                type="checkbox" 
                                wire:model.live="filterState.{{ $fKey }}" 
                                class="rounded text-teal-600 focus:ring-teal-500 border-slate-300 dark:border-slate-600 w-3.5 h-3.5 bg-white dark:bg-slate-700"
                            />
                            <span>{{ $flt['label'] ?? ucfirst($fKey) }}</span>
                        </label>
                    @endif
                @endif
            @endforeach

            @if($search || $family || $species || $lake || $angler || !empty(array_filter($filterState)))
                <button 
                    wire:click="resetFilters" 
                    type="button" 
                    class="text-xs text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200 font-medium transition-colors underline cursor-pointer"
                >
                    Reset Filters
                </button>
            @endif
        </div>

        <!-- Right Side Controls: Row Counter & Column Visibility Picker -->
        <div class="flex items-center justify-between sm:justify-end gap-2.5 shrink-0 text-xs">
            <!-- Row Counter -->
            <div class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400 font-medium font-mono text-[11px] bg-white dark:bg-slate-800/90 px-2.5 py-1 rounded-lg border border-slate-200/80 dark:border-slate-700 shadow-2xs transition-colors">
                <span class="w-2 h-2 rounded-full {{ ($search || $family) ? 'bg-amber-400' : 'bg-teal-500' }}"></span>
                <span>{{ number_format($totalCount) }} {{ $itemName }}</span>
            </div>

            <!-- Column Visibility Picker -->
            <div class="relative" x-data="{ open: false }">
                <button 
                    type="button" 
                    @click="open = !open" 
                    class="h-8 px-2.5 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-semibold rounded-lg border border-slate-200/80 dark:border-slate-700 shadow-2xs flex items-center gap-1.5 transition-colors cursor-pointer"
                    title="Toggle columns"
                >
                    <x-lucide-columns-3 class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400" />
                    <span class="hidden md:inline">Columns</span>
                </button>

                <div 
                    x-show="open" 
                    @click.outside="open = false" 
                    x-transition 
                    class="absolute right-0 mt-1 w-48 bg-white dark:bg-slate-900 rounded-xl shadow-lg border border-slate-200 dark:border-slate-800 p-2 z-30 space-y-1"
                    style="display: none;"
                >
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 px-2 py-1 border-b border-slate-100 dark:border-slate-800">
                        Visible Columns
                    </div>
                    <template x-for="col in columns" :key="col.key">
                        <label class="flex items-center gap-2 px-2 py-1.5 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800/80 text-xs font-medium text-slate-700 dark:text-slate-200 cursor-pointer select-none transition-colors">
                            <input 
                                type="checkbox" 
                                :checked="isColumnVisible(col.key)" 
                                @change="toggleColumn(col.key)" 
                                class="rounded text-teal-600 focus:ring-teal-500 border-slate-300 dark:border-slate-600 w-3.5 h-3.5 bg-white dark:bg-slate-700"
                            />
                            <span x-text="col.label"></span>
                        </label>
                    </template>

                    <div class="pt-1 mt-1 border-t border-slate-100 dark:border-slate-800 flex justify-end">
                        <button 
                            type="button" 
                            @click="resetColumnState()" 
                            class="w-full text-left px-2 py-1 text-[11px] font-semibold text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 hover:underline transition-colors"
                        >
                            Reset Defaults
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Table Container -->
    <div wire:loading.class="opacity-60 pointer-events-none transition-opacity duration-150" class="overflow-x-auto rounded-xl border border-slate-200/80 dark:border-slate-800 shadow-2xs bg-white dark:bg-slate-900 transition-colors">
        <table class="w-full text-left text-sm text-slate-700 dark:text-slate-300">
            <thead class="bg-slate-50 dark:bg-slate-950 text-xs font-semibold text-slate-500 dark:text-slate-300 uppercase tracking-wider border-b border-slate-200/80 dark:border-slate-800 relative z-20 transition-colors">
                <tr class="bg-slate-50 dark:bg-slate-950 border-b border-slate-200/80 dark:border-slate-800">
                    @foreach($columns as $col)
                        @php
                            $align = $col['align'] ?? 'left';
                            $alignClass = $align === 'center' ? 'text-center' : ($align === 'right' ? 'text-right' : 'text-left');
                            $isSortable = $col['sortable'] ?? true;
                            $colKey = $col['key'];
                            $sortDir = $this->getSortDirection($colKey);
                            $sortIdx = $this->getSortOrderIndex($colKey);
                        @endphp
                        <th 
                            wire:key="th-{{ $colKey }}"
                            scope="col" 
                            data-col="{{ $colKey }}" 
                            data-col-label="{{ $col['label'] }}" 
                            x-show="isColumnVisible('{{ $colKey }}')" 
                            class="py-3 px-4 {{ $alignClass }} {{ $isSortable ? 'select-none cursor-pointer group' : '' }} dark:text-slate-300"
                            @if($isSortable) wire:click="sortByColumn('{{ $colKey }}', $event.shiftKey)" @endif
                        >
                            <div 
                                x-data="{ open: false }" 
                                @mouseenter="open = true" 
                                @mouseleave="open = false" 
                                class="relative inline-flex items-center gap-1.5 {{ $align === 'center' ? 'justify-center' : ($align === 'right' ? 'justify-end' : 'justify-start') }} hover:text-teal-600 dark:hover:text-teal-400 transition-colors"
                            >
                                <span class="dark:text-slate-300 group-hover:dark:text-teal-400">{{ $col['label'] }}</span>
                                @if($colKey === 'dailyWeather' || ($col['type'] ?? '') === 'weather_badge')
                                    <x-lucide-info class="w-3.5 h-3.5 text-slate-400 dark:text-slate-500 hover:text-teal-500 dark:hover:text-teal-400 shrink-0 transition-colors cursor-help" />

                                    <!-- Alpine.js Floating Temperature Legend Popover Card -->
                                    <div 
                                        x-show="open" 
                                        x-transition:enter="transition ease-out duration-150" 
                                        x-transition:enter-start="opacity-0 -translate-y-1 scale-95" 
                                        x-transition:enter-end="opacity-100 translate-y-0 scale-100" 
                                        x-transition:leave="transition ease-in duration-100" 
                                        x-transition:leave-start="opacity-100 translate-y-0 scale-100" 
                                        x-transition:leave-end="opacity-0 -translate-y-1 scale-95" 
                                        x-cloak 
                                        class="absolute top-full left-1/2 -translate-x-1/2 mt-3 z-50 p-3.5 bg-slate-900/95 backdrop-blur-md text-white rounded-2xl shadow-2xl border border-slate-700/90 w-64 pointer-events-none flex flex-col gap-2.5"
                                    >
                                        <!-- Arrow Pointer -->
                                        <div class="absolute -top-1.5 left-1/2 -translate-x-1/2 w-3 h-3 bg-slate-900 rotate-45 border-t border-l border-slate-700"></div>
                                        
                                        <!-- Popover Header -->
                                        <div class="flex items-center justify-between border-b border-slate-800 pb-1.5">
                                            <div class="flex items-center gap-1.5">
                                                <x-lucide-thermometer class="w-3.5 h-3.5 text-teal-400" />
                                                <span class="text-xs font-bold text-white tracking-wide">Temperature Scale</span>
                                            </div>
                                            <span class="text-[9px] font-mono text-slate-400 uppercase font-semibold">10°F Brackets</span>
                                        </div>

                                        <!-- Temperature Legend Component with 4-Interval Color Breakdown -->
                                        <x-temperatureLegend :showBreakdown="true" />
                                    </div>
                                @endif
                                @if($isSortable)
                                    @if($sortDir)
                                        <span class="text-teal-600 dark:text-teal-400 font-bold text-[10px] bg-teal-50 dark:bg-teal-950/80 px-1 py-0.5 rounded border border-teal-200/60 dark:border-teal-800/80 inline-flex items-center gap-0.5" title="Shift+Click for multi-column sort">
                                            @if($sortIdx)
                                                <span class="text-[9px] text-teal-800 dark:text-teal-300 font-mono font-bold">{{ $sortIdx }}</span>
                                            @endif
                                            <span>{{ strtolower($sortDir) === 'asc' ? '▲' : '▼' }}</span>
                                        </span>
                                    @else
                                        <span class="text-slate-300 dark:text-slate-600 group-hover:text-slate-500 dark:group-hover:text-slate-400 text-[10px] opacity-0 group-hover:opacity-100 transition-opacity">⇅</span>
                                    @endif
                                @endif
                            </div>
                        </th>
                    @endforeach
                    <th scope="col" class="py-3 px-4 text-right text-xs font-semibold text-slate-500 dark:text-slate-300 uppercase tracking-wider dark:bg-slate-950">Actions</th>
                </tr>
            </thead>
            <tbody x-ref="tbody" class="divide-y divide-slate-100 dark:divide-slate-800/70 bg-white dark:bg-slate-900 transition-colors">
                @forelse($records as $record)
                    <tr wire:key="row-{{ $record->id ?? $loop->index }}" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/50 transition-colors">
                        @foreach($columns as $col)
                            @php
                                $colKey = $col['key'];
                                $type = $col['type'] ?? 'text';
                                $align = $col['align'] ?? 'left';
                                $alignClass = $align === 'center' ? 'text-center' : ($align === 'right' ? 'text-right' : 'text-left');
                                $val = data_get($record, $colKey);
                            @endphp
                            <td 
                                data-col="{{ $colKey }}" 
                                x-show="isColumnVisible('{{ $colKey }}')" 
                                :class="{ 'py-2 px-4': density === 'compact', 'py-3.5 px-4': density !== 'compact' }" 
                                class="py-3.5 px-4 {{ $alignClass }} whitespace-nowrap text-xs"
                            >
                                @if($type === 'expedition_desc')
                                    <div class="flex items-center gap-2 font-bold text-slate-900 dark:text-slate-100">
                                        <x-lucide-ship class="w-4 h-4 text-teal-600 dark:text-teal-400 shrink-0" />
                                        <a href="{{ url('/expedition/' . $record->id) }}" class="hover:text-teal-600 dark:hover:text-teal-400 hover:underline">
                                            {{ $val ?? '—' }}
                                        </a>
                                    </div>
                                @elseif($type === 'lake_name')
                                    <div class="flex items-center gap-2 font-bold text-slate-900 dark:text-slate-100">
                                        @if(!empty($record->latitude) && !empty($record->longitude) && (float)$record->latitude != 0.0 && (float)$record->longitude != 0.0)
                                             <x-lucide-map-pin class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" title="GPS Coordinates: {{ $record->latitude }}, {{ $record->longitude }}" />
                                        @else
                                            <x-lucide-map-pin-off class="w-4 h-4 text-slate-400 shrink-0" title="No GPS Coordinates" />
                                        @endif
                                        <a href="{{ url('/lake/' . $record->id) }}" class="hover:text-teal-600 dark:hover:text-teal-400 hover:underline">
                                            {{ $val ?? '—' }}
                                        </a>
                                    </div>
                                @elseif($type === 'species_avatar')
                                    <div class="flex items-center gap-3">
                                        <x-fishAvatar :breed="$record" size="sm" />
                                        <a href="{{ url('/fish/' . $record->id) }}" class="font-bold text-slate-900 dark:text-slate-100 hover:text-teal-600 dark:hover:text-teal-400 hover:underline text-xs sm:text-sm">
                                            {{ $val ?? '—' }}
                                        </a>
                                    </div>
                                @elseif($type === 'family_badge')
                                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-700 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 px-2 py-0.5 rounded-md border border-transparent dark:border-slate-700/80">
                                        {{ $record->family?->name ?? 'N/A' }}
                                    </span>
                                @elseif($type === 'lunker_record')
                                    <span class="font-mono text-slate-700 dark:text-slate-300 font-semibold">
                                        {{ $val ? $val . ' in.' : '—' }}
                                    </span>
                                @elseif($type === 'heavy_record')
                                    <span class="font-mono text-slate-700 dark:text-slate-300 font-semibold">
                                        {{ $val ? $val . ' lbs.' : '—' }}
                                    </span>
                                @elseif($type === 'user_account')
                                    <div class="flex items-center gap-2 font-bold text-slate-900 dark:text-slate-100">
                                        <span>{{ $val }}</span>
                                        @if(!$record->angler)
                                            <span class="text-[9px] font-bold uppercase tracking-wider bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-300 dark:border-amber-800/60 px-1.5 py-0.2 rounded-md">
                                                Unlinked
                                            </span>
                                        @endif
                                    </div>
                                @elseif($type === 'user_email')
                                    <div>
                                        <div class="font-mono text-slate-800 dark:text-slate-200">{{ $val }}</div>
                                        <div class="mt-0.5 flex items-center gap-2">
                                            @if($record->isRegistered())
                                                <span class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 px-2 py-0.5 rounded border border-emerald-200 dark:border-emerald-800/60">Verified</span>
                                            @else
                                                <span class="text-[10px] font-semibold text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/60 px-2 py-0.5 rounded border border-amber-200 dark:border-amber-800/60">Pending Verification</span>
                                            @endif
                                        </div>
                                    </div>
                                @elseif($type === 'user_role')
                                    @if($record->isAdmin())
                                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-teal-800 dark:text-teal-300 bg-teal-50 dark:bg-teal-950/60 px-2.5 py-1 rounded-lg border border-teal-200 dark:border-teal-800/60">
                                            <x-lucide-shield class="w-3.5 h-3.5 text-teal-600 dark:text-teal-400" /> Administrator
                                        </span>
                                    @else
                                        <span class="text-[11px] font-medium text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700">
                                            Standard User
                                        </span>
                                    @endif
                                @elseif($type === 'angler_name')
                                    @php
                                        $angObj = $record instanceof \Fishinglog\Models\Angler ? $record : $record->angler;
                                        $angName = $angObj ? trim($angObj->firstName . ' ' . $angObj->lastName) : null;
                                        $angProfileId = $angObj ? $angObj->id : null;
                                    @endphp
                                    @if($angObj)
                                        <div class="flex items-center gap-2">
                                            <x-anglerAvatar :angler="$angObj" size="xs" />
                                            @if($angProfileId)
                                                <a href="{{ url('/angler/' . $angProfileId . '/profile') }}" class="font-bold text-slate-900 dark:text-slate-100 hover:text-teal-600 dark:hover:text-teal-400 hover:underline">
                                                    {{ $angName }}
                                                </a>
                                            @else
                                                <span class="font-semibold text-slate-900 dark:text-slate-100">{{ $angName }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-slate-400 text-xs italic">Unlinked</span>
                                    @endif
                                @elseif($type === 'admin_user_assignment' || $type === 'admin_user_actions')
                                    @php
                                        static $allAnglers = null;
                                        if ($allAnglers === null) {
                                            $allAnglers = \Fishinglog\Models\Angler::orderBy('lastName', 'asc')->get();
                                        }
                                    @endphp
                                    <div class="flex items-center justify-end gap-1.5">
                                        <!-- Link / Relate Angler Dropdown Form -->
                                        <form action="{{ route('admin.users.link') }}" method="POST" class="flex items-center gap-1.5">
                                            @csrf
                                            <input type="hidden" name="user_id" value="{{ $record->id }}">
                                            <select name="angler_id" class="h-8 px-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-200 focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition-colors">
                                                <option value="">Unlink Angler...</option>
                                                @foreach($allAnglers as $ang)
                                                    <option value="{{ $ang->id }}" {{ $record->angler && $record->angler->id == $ang->id ? 'selected' : '' }}>
                                                        {{ $ang->fullName }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="h-8 px-2.5 bg-teal-600 hover:bg-teal-500 text-white font-bold text-xs rounded-xl shadow transition-colors cursor-pointer" title="Assign Angler Profile">
                                                Assign
                                            </button>
                                        </form>
                                    </div>
                                @elseif($type === 'lake_link')
                                    <a href="{{ $record->lake ? url('/lake/' . $record->lake->id) : '#' }}" class="font-semibold text-slate-900 dark:text-slate-100 hover:text-teal-600 dark:hover:text-teal-400 hover:underline">
                                        {{ $record->lake?->name ?? ($val ?? '—') }}
                                    </a>
                                @elseif($type === 'species_name')
                                    <div class="inline-flex items-center gap-2">
                                        <x-fishAvatar :breed="$record->fishBreed" size="sm" />
                                        <a href="{{ $record->fishBreed ? url('/fish/' . $record->fishBreed->id) : '#' }}" class="font-semibold text-slate-900 dark:text-slate-100 hover:text-teal-600 dark:hover:text-teal-400 hover:underline">
                                            {{ $record->fishBreed?->name ?? ($val ?? '—') }}
                                        </a>
                                    </div>
                                @elseif($type === 'weather_badge')
                                    @php
                                        $wWeather = $record->dailyWeather ?? null;
                                    @endphp
                                    @if($wWeather)
                                        <x-weatherBadge :weather="$wWeather" compact="true" />
                                    @else
                                        <span class="text-slate-400 text-[11px] italic">—</span>
                                    @endif
                                @elseif($type === 'pressure_trend')
                                    @php
                                        $wWeather = $record->dailyWeather ?? null;
                                    @endphp
                                    @if($wWeather)
                                        <x-barometerTrend :weather="$wWeather" />
                                    @else
                                        <span class="text-slate-400 text-[11px] italic">—</span>
                                    @endif
                                @elseif($type === 'catch_length_weight')
                                    <span class="font-mono text-slate-700 dark:text-slate-300 font-semibold">
                                        {{ $record->length ? $record->length . ' in.' : '—' }} / {{ $record->weight ? $record->weight . ' lbs.' : '—' }}
                                    </span>
                                @elseif($type === 'link')
                                    @php
                                        $urlPath = isset($col['urlPrefix']) ? $col['urlPrefix'] . '/' . data_get($record, $col['urlParam'] ?? 'id') : '#';
                                    @endphp
                                    <a href="{{ url($urlPath) }}" class="font-semibold text-slate-900 dark:text-slate-100 hover:text-teal-600 dark:hover:text-teal-400 hover:underline">
                                        {{ $val ?? '—' }}
                                    </a>
                                @elseif($type === 'release_status' || $colKey === 'released')
                                    @if($val)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800/60 shadow-2xs">
                                            <x-lucide-rotate-ccw class="w-3 h-3 text-amber-600 dark:text-amber-400" />
                                            <span>Released</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/60 shadow-2xs">
                                            <x-lucide-shopping-bag class="w-3 h-3 text-emerald-600 dark:text-emerald-400" />
                                            <span>Kept</span>
                                        </span>
                                    @endif
                                @elseif($type === 'boolean')
                                    @if($val)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60">
                                            <x-lucide-check class="w-3 h-3 text-emerald-600 dark:text-emerald-400" />
                                            <span>Yes</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-slate-700">
                                            <x-lucide-x class="w-3 h-3 text-slate-400" />
                                            <span>No</span>
                                        </span>
                                    @endif
                                @elseif($type === 'badge')
                                    @if($val === 1 || $val === '1' || $val === true)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800/60 shadow-2xs">
                                            <x-lucide-rotate-ccw class="w-3 h-3 text-amber-600 dark:text-amber-400" />
                                            <span>Released</span>
                                        </span>
                                    @elseif($val === 0 || $val === '0' || $val === false)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/60 shadow-2xs">
                                            <x-lucide-shopping-bag class="w-3 h-3 text-emerald-600 dark:text-emerald-400" />
                                            <span>Kept</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-teal-50 dark:bg-teal-950/60 text-teal-700 dark:text-teal-300 border border-teal-200/80 dark:border-teal-800/60">
                                            {{ $val ?? '—' }}
                                        </span>
                                    @endif
                                @elseif($type === 'expedition_crew')
                                    @php
                                        $anglersCount = (int) ($record->anglers_count ?? $record->crews_count ?? 0);
                                    @endphp
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700" title="{{ $anglersCount }} {{ \Illuminate\Support\Str::plural('Angler', $anglersCount) }}">
                                        <x-lucide-users class="w-3.5 h-3.5 text-teal-500" />
                                        <span class="font-mono font-bold">{{ $anglersCount }}</span> {{ \Illuminate\Support\Str::plural('Angler', $anglersCount) }}
                                    </span>
                                @elseif($type === 'count')
                                    <span class="font-mono font-bold text-slate-800 dark:text-slate-200">
                                        {{ number_format((int) ($val ?? 0)) }}
                                    </span>
                                @elseif($type === 'date')
                                    <span class="font-mono text-slate-600 dark:text-slate-400">
                                        @if(!empty($val))
                                            @php
                                                try {
                                                    $formattedDate = $val instanceof \DateTimeInterface 
                                                        ? $val->format('M j, Y') 
                                                        : \Illuminate\Support\Carbon::parse($val)->format('M j, Y');
                                                } catch (\Throwable $e) {
                                                    $formattedDate = $val;
                                                }
                                            @endphp
                                            {{ $formattedDate }}
                                        @else
                                            —
                                        @endif
                                    </span>
                                @elseif($type === 'coordinates')
                                    @if($record->latitude && $record->longitude)
                                        <span class="inline-flex items-center gap-1 font-mono text-[11px] text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 px-2 py-0.5 rounded border border-emerald-200 dark:border-emerald-800/60">
                                            📍 {{ number_format($record->latitude, 4) }}, {{ number_format($record->longitude, 4) }}
                                        </span>
                                    @else
                                        <span class="text-slate-400 text-xs">Lake Default</span>
                                    @endif
                                @else
                                    <span class="font-medium text-slate-700 dark:text-slate-300">
                                        {{ $val ?? '—' }}
                                    </span>
                                @endif
                            </td>
                        @endforeach
                        <td :class="density === 'compact' ? 'py-2 px-4' : 'py-3.5 px-4'" class="text-right whitespace-nowrap font-medium text-xs">
                            @if($onlyTrashed && method_exists($record, 'getTable'))
                                @php
                                    $modelType = match($record->getTable()) {
                                        'records' => 'record',
                                        'lakes' => 'lake',
                                        'anglers' => 'angler',
                                        'lures' => 'lure',
                                        'expeditions' => 'expedition',
                                        default => 'record',
                                    };
                                @endphp
                                <div class="flex items-center justify-end gap-2">
                                    <form action="{{ route('admin.trash.restore') }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="type" value="{{ $modelType }}">
                                        <input type="hidden" name="id" value="{{ $record->id }}">
                                        <button type="submit" class="px-2.5 py-1 text-[11px] font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 border border-emerald-200 dark:border-emerald-800/60 rounded-lg transition-colors cursor-pointer">
                                            Restore
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.trash.force-delete') }}" method="POST" class="inline" onsubmit="return confirm('Permanently delete this item?')">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="type" value="{{ $modelType }}">
                                        <input type="hidden" name="id" value="{{ $record->id }}">
                                        <button type="submit" class="px-2.5 py-1 text-[11px] font-bold text-rose-700 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/60 hover:bg-rose-100 dark:hover:bg-rose-900/60 border border-rose-200 dark:border-rose-800/60 rounded-lg transition-colors cursor-pointer">
                                            Purge
                                        </button>
                                    </form>
                                </div>
                            @elseif(method_exists($record, 'getTable'))
                                @php
                                    $tbl = $record->getTable();
                                @endphp
                                @if($tbl === 'lakes')
                                    <a href="{{ url('/lake/' . $record->id) }}" class="text-teal-600 dark:text-teal-400 hover:text-teal-900 dark:hover:text-teal-300 font-semibold hover:underline">
                                        View Details →
                                    </a>
                                @elseif($tbl === 'anglers')
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ url('/angler/' . $record->id . '/profile') }}" class="p-1.5 text-slate-500 dark:text-slate-400 hover:text-teal-600 dark:hover:text-teal-400 hover:bg-teal-50 dark:hover:bg-teal-950/50 rounded-lg transition-colors" title="View Profile">
                                            <x-lucide-eye class="w-4 h-4" />
                                        </a>
                                        <a href="{{ url('/angler/' . $record->id . '/edit') }}" class="p-1.5 text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition-colors" title="Edit Angler">
                                            <x-lucide-edit-3 class="w-4 h-4" />
                                        </a>
                                        <form action="{{ url('/angler/' . $record->id) }}" method="POST" class="inline" onsubmit="return confirm('Remove angler {{ addslashes($record->name ?? $record->fullName) }}? Catches associated with this angler will remain intact.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1.5 text-slate-400 dark:text-slate-500 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 rounded-lg transition-colors cursor-pointer" title="Remove Angler">
                                                <x-lucide-trash-2 class="w-4 h-4" />
                                            </button>
                                        </form>
                                    </div>
                                @elseif($tbl === 'expeditions')
                                    <a href="{{ url('/expedition/' . $record->id) }}" class="text-teal-600 dark:text-teal-400 hover:text-teal-900 dark:hover:text-teal-300 font-semibold hover:underline">
                                        View Trip →
                                    </a>
                                @elseif($tbl === 'fish_breeds')
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ url('/fish/' . $record->id) }}" class="p-1.5 text-slate-500 dark:text-slate-400 hover:text-teal-600 dark:hover:text-teal-400 hover:bg-teal-50 dark:hover:bg-teal-950/50 rounded-lg transition-colors" title="View Dossier">
                                            <x-lucide-eye class="w-4 h-4" />
                                        </a>
                                        <a href="{{ url('/fish/breed/' . $record->id . '/edit') }}" class="p-1.5 text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition-colors" title="Edit Species">
                                            <x-lucide-edit-3 class="w-4 h-4" />
                                        </a>
                                    </div>
                                @elseif($tbl === 'users')
                                    <div class="flex items-center justify-end gap-1.5">
                                        <!-- Reset Password Dropdown -->
                                        <div class="relative inline-block text-left" x-data="{ open: false }" @click.outside="open = false">
                                            <button type="button" @click="open = !open" class="h-8 px-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold flex items-center gap-1 transition-colors cursor-pointer" title="Password Reset Actions">
                                                <x-lucide-key-round class="w-3.5 h-3.5 text-teal-600 dark:text-teal-400" />
                                                <span>Reset</span>
                                                <x-lucide-chevron-down class="w-3 h-3 text-slate-400" />
                                            </button>
                                            <div x-show="open" x-cloak class="absolute right-0 mt-1 w-56 bg-white dark:bg-slate-900 rounded-xl shadow-xl border border-slate-200 dark:border-slate-800 py-1 z-50 space-y-0.5 text-xs">
                                                <form action="{{ route('admin.users.reset-password', $record) }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="action" value="reset_link">
                                                    <button type="submit" class="w-full text-left px-3 py-2 text-slate-700 dark:text-slate-200 hover:bg-teal-50 dark:hover:bg-teal-950/60 hover:text-teal-700 dark:hover:text-teal-300 flex items-center gap-2 cursor-pointer">
                                                        <x-lucide-link class="w-3.5 h-3.5 text-teal-600 dark:text-teal-400 shrink-0" />
                                                        <div>
                                                            <div class="font-bold">Generate Reset Link</div>
                                                            <div class="text-[10px] text-slate-400">Creates instant URL to copy</div>
                                                        </div>
                                                    </button>
                                                </form>
                                                <form action="{{ route('admin.users.reset-password', $record) }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="action" value="temporary_password">
                                                    <button type="submit" class="w-full text-left px-3 py-2 text-slate-700 dark:text-slate-200 hover:bg-amber-50 dark:hover:bg-amber-950/60 hover:text-amber-700 dark:hover:text-amber-300 flex items-center gap-2 cursor-pointer">
                                                        <x-lucide-lock class="w-3.5 h-3.5 text-amber-600 dark:text-amber-400 shrink-0" />
                                                        <div>
                                                            <div class="font-bold">Generate Temp Password</div>
                                                            <div class="text-[10px] text-slate-400">Sets a temporary password</div>
                                                        </div>
                                                    </button>
                                                </form>
                                                <form action="{{ route('admin.users.reset-password', $record) }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="action" value="email_link">
                                                    <button type="submit" class="w-full text-left px-3 py-2 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center gap-2 cursor-pointer border-t border-slate-100 dark:border-slate-800">
                                                        <x-lucide-send class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                                        <div>
                                                            <div class="font-bold">Send Reset Email</div>
                                                            <div class="text-[10px] text-slate-400">Sends standard email link</div>
                                                        </div>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>

                                        @if(auth()->id() !== $record->id)
                                            <!-- Toggle Admin Privileges -->
                                            <form action="{{ route('admin.users.toggle-admin', $record) }}" method="POST" class="inline" data-confirm-message="Change admin privileges for {{ $record->name }}?" onsubmit="return confirm(this.dataset.confirmMessage)">
                                                @csrf
                                                <button type="submit" class="h-8 px-2.5 rounded-xl border text-xs font-semibold transition-colors cursor-pointer {{ $record->isAdmin() ? 'text-amber-800 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/60 hover:bg-amber-100 dark:hover:bg-amber-900/60 border-amber-200 dark:border-amber-800/60' : 'text-slate-700 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 border-slate-200 dark:border-slate-700' }}">
                                                    {{ $record->isAdmin() ? 'Demote' : 'Make Admin' }}
                                                </button>
                                            </form>

                                            <!-- Delete User Account -->
                                            <form action="{{ route('admin.users.delete', $record) }}" method="POST" class="inline" data-confirm-message="Are you sure you want to PERMANENTLY remove user account {{ $record->name }}?" onsubmit="return confirm(this.dataset.confirmMessage)">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="h-8 px-2.5 bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800/60 text-rose-700 dark:text-rose-300 hover:bg-rose-100 dark:hover:bg-rose-900/60 font-bold text-xs rounded-xl transition-colors cursor-pointer" title="Delete User">
                                                    Delete
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-slate-400 text-xs italic px-1">Current User</span>
                                        @endif
                                    </div>
                                @else
                                    <a href="{{ url('/' . $tbl . '/' . $record->id) }}" class="text-teal-600 dark:text-teal-400 hover:text-teal-900 dark:hover:text-teal-300 font-semibold hover:underline">
                                        View →
                                    </a>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($columns) + 1 }}" class="py-8 px-4 text-center">
                            <x-emptyState icon="database" title="No Records Found" description="No entries match your current search and filter criteria." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Bottom Toolbar Container with Pagination, Per-Page Selector & Density Toggle -->
    <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3 p-3 sm:p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 transition-colors">
        <div class="flex-1">
            {{ $records->links('livewire.pagination.tailwind') }}
        </div>

        <!-- Per-Page Selector & Density Toggle -->
        <div class="flex items-center justify-between md:justify-end gap-3 shrink-0">
            <div class="flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-400 font-medium">
                <span>Show:</span>
                <select 
                    wire:model.live="perPage" 
                    class="h-8 px-2 rounded-lg border border-slate-200/80 dark:border-slate-700 bg-white dark:bg-slate-800/90 text-xs font-semibold text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 shadow-2xs cursor-pointer transition-colors"
                >
                    <option value="15">15</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
                <span class="text-slate-400">/ page</span>
            </div>

            <div class="inline-flex rounded-lg border border-slate-200/80 dark:border-slate-700 bg-white dark:bg-slate-800/90 p-0.5 shadow-2xs transition-colors">
                <button 
                    type="button" 
                    @click="setDensity('compact')" 
                    :class="density === 'compact' ? 'bg-slate-900 dark:bg-teal-600 text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'" 
                    class="px-2.5 py-1 rounded text-[11px] font-medium transition-colors cursor-pointer"
                    title="Compact density"
                >
                    Compact
                </button>
                <button 
                    type="button" 
                    @click="setDensity('normal')" 
                    :class="density === 'normal' ? 'bg-slate-900 dark:bg-teal-600 text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'" 
                    class="px-2.5 py-1 rounded text-[11px] font-medium transition-colors cursor-pointer"
                    title="Comfortable density"
                >
                    Comfortable
                </button>
            </div>
        </div>
    </div>
</div>
