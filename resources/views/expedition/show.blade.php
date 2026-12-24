@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Expedition Header Card -->
    <x-pageHero
        :title="$expedition->description"
        icon="lucide-ship"
    >
        <x-slot:subtitle>
            <span class="text-xs text-teal-400 font-medium mt-1 flex flex-wrap items-center gap-2">
                <x-lucide-calendar class="w-3.5 h-3.5" />
                <span>{{ $expedition->start ? \Illuminate\Support\Carbon::parse($expedition->start)->format('M j, Y') : '—' }} &mdash; {{ $expedition->finish ? \Illuminate\Support\Carbon::parse($expedition->finish)->format('M j, Y') : '—' }}</span>
                <span>•</span>
                <span class="font-bold text-white font-mono">{{ $totalRecords }} Total Catches</span>
                <span>•</span>
                <span class="text-emerald-400 font-semibold">{{ $releaseRate }}% Released</span>
                <span>•</span>
                <span class="text-slate-300 font-semibold flex items-center gap-1">
                    <x-lucide-users class="w-3.5 h-3.5 text-teal-400" />
                    <span>{{ $totalAnglersCount }} {{ \Illuminate\Support\Str::plural('Angler', $totalAnglersCount) }}</span>
                </span>
            </span>
        </x-slot:subtitle>

        <x-slot:actions>
            @if(view()->exists('expedition.edit'))
                <a href="/expedition/{{ $expedition->id }}/edit" class="p-2 rounded-xl text-slate-300 hover:text-white bg-slate-800 hover:bg-slate-700 transition-colors border border-slate-700" title="Edit Expedition">
                    <x-lucide-edit-3 class="w-4 h-4" />
                </a>
            @endif
            <button type="button" @click="$dispatch('open-quick-catch', { expedition_id: '{{ $expedition->id }}' })" class="px-3.5 py-2 bg-gradient-to-r from-teal-600 to-teal-500 hover:from-teal-500 hover:to-teal-400 text-white font-semibold text-xs rounded-xl shadow transition-all flex items-center gap-1.5 cursor-pointer">
                <x-lucide-zap class="w-3.5 h-3.5 text-teal-200" />
                <span>Log Catch</span>
            </button>
            <form action="/expedition/{{ $expedition->id }}" method="POST" onsubmit="return confirm('Are you sure you want to remove this expedition?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-3 py-2 bg-rose-950/80 hover:bg-rose-900 text-rose-300 font-semibold text-xs rounded-xl border border-rose-800 transition-colors flex items-center gap-1.5 cursor-pointer">
                    <x-lucide-trash-2 class="w-3.5 h-3.5 text-rose-400" />
                    <span>Delete</span>
                </button>
            </form>
            <a href="/expedition" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 font-semibold text-xs rounded-xl border border-slate-700 transition-colors">
                Return to Index
            </a>
        </x-slot:actions>
    </x-pageHero>

    <!-- TRIP BRAG BOARD & ACCOLADES BANNER -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 👑 Lunker Legend -->
        <div class="bg-gradient-to-br from-amber-500/10 via-amber-500/5 to-transparent bg-white dark:bg-slate-900 p-5 rounded-2xl border border-amber-200 dark:border-amber-800/40 shadow-sm relative overflow-hidden space-y-2">
            <x-watermarkTapeMeasure />
            <div class="flex items-center justify-between relative z-10">
                <span class="text-[10px] font-bold uppercase tracking-wider text-amber-800 dark:text-amber-400 flex items-center gap-1">
                    👑 Lunker Legend
                </span>
                <x-badge variant="amber" size="xs" label="Trophy" :fontMono="true" />
            </div>

            @if($lunker)
                <div class="space-y-1 pt-1 relative z-10">
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-3xl font-black text-slate-900 dark:text-white font-mono">{{ number_format($lunker->length, 1) }}</span>
                        <span class="text-xs font-bold text-slate-500 dark:text-slate-400">inches</span>
                    </div>
                    <div class="text-xs font-bold text-teal-700 dark:text-teal-400">{{ $lunker->fishBreed->name ?? 'Fish' }}</div>
                    <div class="flex items-center gap-2 pt-1 border-t border-amber-100/80 dark:border-amber-900/40">
                        @if($lunker->angler)
                            <x-anglerAvatar :angler="$lunker->angler" size="xs" />
                            <span class="text-xs font-semibold text-slate-800 dark:text-slate-200">{{ $lunker->angler->fullName }}</span>
                        @endif
                    </div>
                </div>
            @else
                <div class="text-xs text-slate-400 dark:text-slate-500 py-3 italic relative z-10">No catches logged yet.</div>
            @endif
        </div>

        <!-- 🏋️ Heavyweight Champion -->
        <div class="bg-gradient-to-br from-sky-500/10 via-sky-500/5 to-transparent bg-white dark:bg-slate-900 p-5 rounded-2xl border border-sky-200 dark:border-sky-800/40 shadow-sm space-y-2 relative overflow-hidden">
            <x-watermarkDialScale />
            <div class="flex items-center justify-between relative z-10">
                <span class="text-[10px] font-bold uppercase tracking-wider text-sky-800 dark:text-sky-400 flex items-center gap-1">
                    🏋️ Heavyweight Champ
                </span>
                <x-badge variant="sky" size="xs" label="Weight" :fontMono="true" />
            </div>

            @if($heavyweight)
                <div class="space-y-1 pt-1 relative z-10">
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-3xl font-black text-slate-900 dark:text-white font-mono">{{ number_format($heavyweight->weight, 2) }}</span>
                        <span class="text-xs font-bold text-slate-500 dark:text-slate-400">lbs.</span>
                    </div>
                    <div class="text-xs font-bold text-teal-700 dark:text-teal-400">{{ $heavyweight->fishBreed->name ?? 'Fish' }}</div>
                    <div class="flex items-center gap-2 pt-1 border-t border-sky-100/80 dark:border-sky-900/40">
                        @if($heavyweight->angler)
                            <x-anglerAvatar :angler="$heavyweight->angler" size="xs" />
                            <span class="text-xs font-semibold text-slate-800 dark:text-slate-200">{{ $heavyweight->angler->fullName }}</span>
                        @endif
                    </div>
                </div>
            @else
                <div class="text-xs text-slate-400 dark:text-slate-500 py-3 italic relative z-10">No weight entries logged.</div>
            @endif
        </div>

        <!-- ⚡ Top Rod MVP -->
        <div class="bg-gradient-to-br from-emerald-500/10 via-emerald-500/5 to-transparent bg-white dark:bg-slate-900 p-5 rounded-2xl border border-emerald-200 dark:border-emerald-800/40 shadow-sm space-y-2 relative overflow-hidden">
            <x-watermarkTopRod />
            <div class="flex items-center justify-between relative z-10">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-800 dark:text-emerald-400 flex items-center gap-1">
                    ⚡ Top Rod MVP
                </span>
                <x-badge variant="emerald" size="xs" label="Most Fish" :fontMono="true" />
            </div>

            @if($topRod && $topRod->angler)
                <div class="space-y-1 pt-1 relative z-10">
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-3xl font-black text-slate-900 dark:text-white font-mono">{{ $topRod->catch_count }}</span>
                        <span class="text-xs font-bold text-slate-500 dark:text-slate-400">catches</span>
                    </div>
                    <div class="text-xs font-semibold text-slate-600 dark:text-slate-400 font-mono">{{ number_format($topRod->total_length, 1) }} total inches</div>
                    <div class="flex items-center gap-2 pt-1 border-t border-emerald-100/80 dark:border-emerald-900/40">
                        <x-anglerAvatar :angler="$topRod->angler" size="xs" />
                        <span class="text-xs font-bold text-slate-900 dark:text-white">{{ $topRod->angler->fullName }}</span>
                    </div>
                </div>
            @else
                <div class="text-xs text-slate-400 dark:text-slate-500 py-3 italic relative z-10">No catches logged.</div>
            @endif
        </div>

        <!-- 🎣 Hot Lure -->
        <div class="bg-gradient-to-br from-purple-500/10 via-purple-500/5 to-transparent bg-white dark:bg-slate-900 p-5 rounded-2xl border border-purple-200 dark:border-purple-800/40 shadow-sm space-y-2 relative overflow-hidden">
            @if($hotLure && $hotLure->lure)
                <x-watermarkLure :category="$hotLure->lure->category ?? 'lure'" />
            @else
                <x-watermarkPouringCan />
            @endif

            <div class="flex items-center justify-between relative z-10">
                <span class="text-[10px] font-bold uppercase tracking-wider text-purple-800 dark:text-purple-400 flex items-center gap-1">
                    🎣 MVP Hot Lure
                </span>
                <x-badge variant="purple" size="xs" label="Top Bait" :fontMono="true" />
            </div>

            @if($hotLure && $hotLure->lure)
                <div class="space-y-1 pt-1 relative z-10">
                    <div class="text-lg font-black text-slate-900 dark:text-white line-clamp-1" title="{{ $hotLure->lure->displayName }}">
                        {{ $hotLure->lure->name }}
                    </div>
                    <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ $hotLure->lure->color }} {{ $hotLure->lure->size }}</div>
                    <div class="pt-1 border-t border-purple-100/80 dark:border-purple-900/40 flex items-center justify-between text-xs">
                        <span class="text-slate-500 dark:text-slate-400">Catches:</span>
                        <strong class="font-mono text-purple-700 dark:text-purple-400">{{ $hotLure->catch_count }} fish</strong>
                    </div>
                </div>
            @else
                <div class="text-xs text-slate-400 dark:text-slate-500 py-3 italic relative z-10">No lure data recorded.</div>
            @endif
        </div>
    </div>

    <!-- 🏆 Expedition Best Catches (Trophy Normalized Strip) -->
    @if(isset($topCatches) && $topCatches->count() > 0)
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900 dark:text-white tracking-tight flex items-center gap-2">
                    <x-lucide-trophy class="w-5 h-5 text-amber-500" />
                    <span>Expedition Best Catches</span>
                    <span class="text-xs font-mono font-normal text-slate-500 dark:text-slate-400 hidden sm:inline">&bull; Species Normalized</span>
                </h2>
                <a href="#catches-section" class="text-xs font-bold text-teal-600 dark:text-teal-400 hover:underline flex items-center gap-1">
                    <span>View All Trip Catches</span>
                    <x-lucide-arrow-down class="w-3.5 h-3.5" />
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                @foreach($topCatches as $rank => $catch)
                    <x-specimenCard :rank="$rank" :record="$catch" :showSpecies="true" :showLake="true" :showScore="true" />
                @endforeach
            </div>
        </div>
    @endif

    <!-- 3-COLUMN ANALYTICS DASHBOARD GRID -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Col 1: Daily Catch Cadence Graph -->
        <x-card title="Daily Catch Cadence" icon="lucide-trending-up" badge="Fish Per Day" badgeVariant="slate">
            <div>
                @if(count($dailyCadence) > 0)
                    @php
                        $cadenceLabels = [];
                        $cadenceValues = [];
                        $cadenceColors = [];
                        $peakDay = $dailyCadence->sortByDesc('count')->first();
                        $peakCount = $peakDay?->count ?? 0;

                        foreach ($dailyCadence as $day) {
                            $cadenceLabels[] = date('M j', strtotime($day->caught));
                            $cadenceValues[] = (int) $day->count;
                            $cadenceColors[] = ($day->count === $peakCount && $peakCount > 0) ? '#0d9488' : '#14b8a6';
                        }

                        $cadenceData = [
                            'labels' => $cadenceLabels,
                            'datasets' => [
                                [
                                    'label' => 'Catches',
                                    'data' => $cadenceValues,
                                    'backgroundColor' => $cadenceColors,
                                    'borderRadius' => 6,
                                    'borderSkipped' => false,
                                ],
                            ],
                        ];
                    @endphp

                    @if($peakDay)
                        <div class="mb-3 flex items-center justify-between bg-teal-50/80 dark:bg-teal-950/40 border border-teal-200/60 dark:border-teal-800 rounded-xl px-3 py-1.5 text-xs text-teal-800 dark:text-teal-300 font-medium">
                            <span class="flex items-center gap-1.5">
                                <span>🔥 Peak Day:</span>
                                <strong class="font-bold">{{ date('M j', strtotime($peakDay->caught)) }}</strong>
                            </span>
                            <span class="font-mono font-bold text-teal-700 dark:text-teal-400">{{ $peakDay->count }} fish</span>
                        </div>
                    @endif

                    <div class="pt-1">
                        <x-chart 
                            type="bar" 
                            :data="$cadenceData" 
                            height="h-60" 
                            id="expedition-cadence-bar"
                        />
                    </div>
                @else
                    <div class="text-center py-10 text-slate-400 dark:text-slate-500 text-xs italic">
                        No daily cadence data available.
                    </div>
                @endif
            </div>

            <!-- Trip Pace Telemetry Summary Grid -->
            @if(count($dailyCadence) > 0)
                <x-slot:footer>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-800 space-y-0.5">
                            <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">Daily Average</span>
                            <strong class="text-sm font-black text-slate-900 dark:text-white font-mono block">{{ $dailyAvgCatches }} <span class="text-[10px] font-normal text-slate-500">fish/day</span></strong>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-800 space-y-0.5">
                            <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">Active Days</span>
                            <strong class="text-sm font-black text-slate-900 dark:text-white font-mono block">{{ $daysFishedCount }} <span class="text-[10px] font-normal text-slate-500">of {{ $totalTripDays }} d</span></strong>
                        </div>
                    </div>
                </x-slot:footer>
            @endif
        </x-card>

        <!-- Col 2: Species Breakdown (Donut Pie Chart + Legend) -->
        <x-card title="Species Breakdown" icon="lucide-pie-chart" :badge="count($speciesDistribution) . ' Species'" badgeVariant="slate">
            @if(count($speciesDistribution) > 0)
                @php
                    $hexColors = ['#0d9488', '#0284c7', '#6366f1', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899'];
                    $bgColors = ['bg-teal-500', 'bg-sky-500', 'bg-indigo-500', 'bg-emerald-500', 'bg-amber-500', 'bg-purple-500', 'bg-pink-500'];
                    $chartLabels = [];
                    $chartValues = [];
                    $chartColors = [];
                    foreach($speciesDistribution as $idx => $sp) {
                        $chartLabels[] = $sp->fishBreed->name ?? 'Unknown Species';
                        $chartValues[] = (int) $sp->count;
                        $chartColors[] = $hexColors[$idx % count($hexColors)];
                    }
                    $donutData = [
                        'labels' => $chartLabels,
                        'datasets' => [
                            [
                                'data' => $chartValues,
                                'backgroundColor' => $chartColors,
                            ],
                        ],
                    ];
                    $centerText = [
                        'label' => 'Species',
                        'value' => count($speciesDistribution),
                        'subtext' => $totalRecords . ' fish',
                    ];
                @endphp

                <div class="flex flex-col items-center gap-4 py-1">
                    <!-- Interactive Chart.js Donut -->
                    <div class="relative w-40 h-40 shrink-0">
                        <x-chart 
                            type="doughnut" 
                            :data="$donutData" 
                            :centerText="$centerText" 
                            height="h-40" 
                            id="expedition-species-donut"
                        />
                    </div>

                    <!-- Legend Breakdown -->
                    <div class="w-full space-y-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                        @foreach($speciesDistribution as $idx => $sp)
                            @php
                                $pct = round(($sp->count / $totalRecords) * 100);
                                $colorClass = $bgColors[$idx % count($bgColors)];
                            @endphp
                            <div class="flex items-center justify-between text-xs px-0.5">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-2.5 h-2.5 rounded-full {{ $colorClass }} shrink-0"></span>
                                    <span class="font-bold text-slate-800 dark:text-slate-200 truncate">{{ $sp->fishBreed->name ?? 'Unknown Species' }}</span>
                                </div>
                                <div class="flex items-center gap-2 font-mono shrink-0 pl-1">
                                    <span class="text-slate-500 dark:text-slate-400 text-[11px]">{{ $sp->count }} caught</span>
                                    <strong class="text-slate-900 dark:text-white w-9 text-right">{{ $pct }}%</strong>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="text-center py-10 text-slate-400 dark:text-slate-500 text-xs italic">
                    No species breakdown recorded.
                </div>
            @endif

            <!-- Species Telemetry Summary Grid -->
            @if(count($speciesDistribution) > 0)
                @php
                    $topSpecies = $speciesDistribution->first();
                @endphp
                <x-slot:footer>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-800 space-y-0.5">
                            <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">Dominant Species</span>
                            <strong class="text-xs font-black text-slate-900 dark:text-white truncate block">{{ $topSpecies->fishBreed->name ?? 'None' }}</strong>
                            <span class="text-[10px] text-teal-600 dark:text-teal-400 font-bold font-mono block">{{ round(($topSpecies->count / $totalRecords) * 100) }}% share</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-800 space-y-0.5">
                            <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">Release Rate</span>
                            <strong class="text-sm font-black text-slate-900 dark:text-white font-mono block">{{ $releaseRate }}%</strong>
                            <span class="text-[10px] text-slate-500 dark:text-slate-400 font-mono block">{{ $releasedCount }} released</span>
                        </div>
                    </div>
                </x-slot:footer>
            @endif
        </x-card>

        <!-- Col 3: Angler Crew Leaderboard -->
        <x-card title="Trip Crew Leaderboard" icon="lucide-award" iconColor="amber">
            <x-slot:actions>
                <div class="flex items-center gap-2">
                    <span class="text-[11px] font-mono text-slate-400 hidden sm:inline">
                        {{ $totalAnglersCount }} {{ \Illuminate\Support\Str::plural('Angler', $totalAnglersCount) }}
                    </span>
                    @if(view()->exists('expedition.crew.create'))
                        <a href="/crew/create?expeditions_id={{ $expedition->id }}" class="text-xs font-bold text-teal-600 dark:text-teal-400 hover:underline">
                            + Add Member
                        </a>
                    @endif
                </div>
            </x-slot:actions>

            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($crewLeaderboard as $idx => $cl)
                    <div class="py-2.5 flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="font-extrabold text-xs font-mono w-4 text-slate-400 shrink-0">#{{ $idx + 1 }}</span>
                            @if($cl->angler)
                                <x-anglerAvatar :angler="$cl->angler" size="xs" />
                                <div class="min-w-0">
                                    <strong class="font-bold text-slate-900 dark:text-white truncate leading-tight block">{{ $cl->angler->fullName }}</strong>
                                    <span class="text-[10px] text-slate-400 font-mono">{{ $cl->longest_fish > 0 ? 'PB: ' . number_format($cl->longest_fish, 1) . ' in.' : 'No catches' }}</span>
                                </div>
                            @endif
                        </div>
                        <div class="text-right font-mono shrink-0 pl-1">
                            <strong class="text-sm font-black text-slate-900 dark:text-white block">{{ $cl->total_catches }}</strong>
                            <span class="text-[10px] text-slate-400 block">{{ $cl->total_length > 0 ? number_format($cl->total_length, 1) . ' in.' : '—' }}</span>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-8 text-slate-400 dark:text-slate-500 text-xs italic">
                        No angler crew or catches recorded yet.
                    </div>
                @endforelse
            </div>
        </x-card>
    </div>

    <!-- ASTRONOMICAL SOLUNAR TRIP PLANNER & FEEDING OUTLOOK -->
    @php
        $primaryLake = $visitedLakes->first();
    @endphp
    <div>
        @livewire('widgets.solunar-forecast', [
            'lakeId' => $primaryLake?->id ? (string) $primaryLake->id : null,
            'latitude' => $primaryLake?->latitude ? (float) $primaryLake->latitude : null,
            'longitude' => $primaryLake?->longitude ? (float) $primaryLake->longitude : null,
            'date' => (string) $expedition->start,
            'startDate' => (string) $expedition->start,
            'days' => min(14, max(1, $totalTripDays)),
            'multiDay' => true,
        ])
    </div>

    <!-- EXPEDITION CATCH MAP -->
    <x-card title="Expedition Catch & Visited Waterbodies Map" icon="lucide-map-pin">
        <x-slot:actions>
            <span class="text-slate-500 dark:text-slate-400 font-mono text-xs font-semibold">
                {{ count($visitedLakes) }} Visited Lake(s) &bull; {{ count($recordsWithGps) }} Catch Pinpoint(s)
            </span>
        </x-slot:actions>

        <div id="expedition-gps-map" class="relative z-0 isolate w-full h-80 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden bg-slate-100 dark:bg-slate-900"></div>
    </x-card>

    <!-- Posts Journal Stream Column -->
    <x-card title="Trip Journal & Posts" icon="lucide-message-square">
        @if(view()->exists('expedition.post.create'))
            <x-slot:actions>
                <a href="/post/create?expeditions_id={{ $expedition->id }}" class="inline-flex items-center gap-1 px-3 py-1.5 bg-teal-600 hover:bg-teal-500 text-white font-semibold text-xs rounded-xl shadow transition-colors">
                    <x-lucide-plus class="w-3.5 h-3.5" />
                    <span>Post Update</span>
                </a>
            </x-slot:actions>
        @endif

        @if(count($expedition->posts) > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($expedition->posts as $post)
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-800 flex items-start gap-3">
                        <x-anglerAvatar :angler="$post->creator" size="md" />
                        <div class="space-y-1 flex-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-slate-900 dark:text-white">{{ $post->creator->full_name }}</span>
                                <span class="text-slate-400 font-mono text-[11px]">{{ $post->date }}</span>
                            </div>
                            <blockquote class="text-xs text-slate-700 dark:text-slate-300 italic border-l-2 border-teal-500 pl-2">
                                "{{ $post->description }}"
                            </blockquote>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center py-6 text-slate-400 dark:text-slate-500 text-xs italic">
                No posts logged for this expedition trip yet.
            </div>
        @endif
    </x-card>

    <!-- 📖 TRIP JOURNAL & HANDWRITTEN CABIN LOGS -->
    @if($expedition->journalEntries && $expedition->journalEntries->count() > 0)
        <x-card title="Trip Journal & Cabin Logs" icon="book-open" iconColor="amber" subtitle="Digitized handwritten logbooks, daily itineraries, and field transcripts" badge="{{ $expedition->journalEntries->count() }} Journal Logs" badgeVariant="amber">
            <div class="space-y-4">
                @foreach($expedition->journalEntries as $entry)
                    <div class="p-5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80 hover:border-amber-400 dark:hover:border-amber-600 transition-all space-y-3">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 border-b border-slate-200/60 dark:border-slate-700/60 pb-3">
                            <div>
                                <div class="text-[11px] font-mono font-bold text-amber-600 dark:text-amber-400 flex items-center gap-1.5">
                                    <x-lucide-calendar class="w-3.5 h-3.5" />
                                    <span>{{ $entry->entry_date ? $entry->entry_date->format('l, F j, Y') : 'Historical Entry' }}</span>
                                </div>
                                <h3 class="text-base font-bold text-slate-900 dark:text-white mt-0.5">{{ $entry->title }}</h3>
                            </div>

                            <div class="flex items-center gap-2">
                                @if($entry->weather_summary)
                                    <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800/80 font-mono">
                                        {{ $entry->weather_summary }}
                                    </span>
                                @endif
                                <a href="{{ route('journal.show', $entry->id) }}" class="px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs rounded-xl transition-colors flex items-center gap-1 shrink-0">
                                    <span>Read Full Log & Scan</span>
                                    <x-lucide-arrow-right class="w-3.5 h-3.5" />
                                </a>
                            </div>
                        </div>

                        @if($entry->highlights)
                            <blockquote class="text-xs text-slate-700 dark:text-slate-300 italic border-l-2 border-amber-500 pl-3">
                                "{{ $entry->highlights }}"
                            </blockquote>
                        @endif

                        <!-- Photo Previews Strip & Mentioned Entities -->
                        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-3 pt-2">
                            @if($entry->pages->count() > 0)
                                @php
                                    $entryPills = array_values(array_filter([
                                        $entry->entry_date ? $entry->entry_date->format('M j, Y') : null,
                                        $entry->weather_summary ?: null,
                                        $entry->anglers->count() > 0 ? $entry->anglers->pluck('full_name')->implode(', ') : null,
                                    ]));
                                    $entryScanItems = $entry->pages->values()->map(function ($scanPage) use ($entry, $entryPills) {
                                        return [
                                            'src' => $scanPage->url,
                                            'title' => $entry->title . ' — Page #' . $scanPage->sequence_order,
                                            'caption' => $entry->highlights ?: '',
                                            'badge' => 'Page #' . $scanPage->sequence_order,
                                            'badgeVariant' => 'amber',
                                            'ctaLabel' => 'Read Full Log & Scan →',
                                            'ctaUrl' => route('journal.show', $entry->id),
                                            'pills' => $entryPills,
                                        ];
                                    })->all();
                                @endphp
                                <div x-data="{ items: @js($entryScanItems) }" class="flex items-center gap-2">
                                    @foreach($entry->pages as $page)
                                        <button type="button"
                                                @click="window.openMediaLightbox({ items, index: {{ $loop->index }}, context: 'Journal Scan', theme: 'amber' })"
                                                class="w-14 h-18 rounded-lg overflow-hidden border border-slate-200 dark:border-slate-700 hover:border-amber-500 bg-slate-950 shadow-2xs shrink-0 cursor-zoom-in transition-colors">
                                            <img src="{{ $page->url }}" alt="Page scan {{ $page->sequence_order }}" class="w-full h-full object-cover hover:scale-105 transition-transform">
                                        </button>
                                    @endforeach
                                    <span class="text-[11px] text-slate-400 font-mono pl-1">{{ $entry->pages->count() }} Scanned Page{{ $entry->pages->count() > 1 ? 's' : '' }}</span>
                                </div>
                            @endif

                            <div class="flex items-center gap-3 text-xs text-slate-500 dark:text-slate-400">
                                @if($entry->anglers->count() > 0)
                                    <div class="flex items-center gap-1">
                                        <x-lucide-users class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                        <span>{{ $entry->anglers->pluck('full_name')->implode(', ') }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-card>
    @endif

    <!-- TRIP SCRAPBOOK & PHOTO GALLERY -->
    <x-card title="Trip Scrapbook & Photo Gallery" icon="lucide-camera" subtitle="Shared memories, scenic shots, and brag board captures">
        <x-slot:actions>
            <button type="button" onclick="document.getElementById('expedition-upload-card').classList.toggle('hidden')" class="px-3.5 py-2 bg-teal-600 hover:bg-teal-500 text-white font-bold text-xs rounded-xl shadow transition-colors flex items-center gap-1.5 cursor-pointer">
                <x-lucide-upload class="w-3.5 h-3.5" />
                <span>Add Trip Photos</span>
            </button>
        </x-slot:actions>

        <!-- Optional Upload Drawer -->
        <div id="expedition-upload-card" class="hidden bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 space-y-4">
            <form action="{{ route('photos.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="photoable_type" value="expedition">
                <input type="hidden" name="photoable_id" value="{{ $expedition->id }}">

                <x-photo-upload-input 
                    name="photos[]" 
                    id="expedition-album-uploader" 
                    label="Select or Take Photos to Upload" 
                    hint="Drag photos here or tap to shoot from camera. Automatically compressed." 
                />

                <div class="space-y-1">
                    <label for="exp-photo-caption" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Optional Caption / Tagline</label>
                    <input type="text" id="exp-photo-caption" name="caption" placeholder="e.g., Evening topwater action on the north bay" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-white focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('expedition-upload-card').classList.add('hidden')" class="px-4 py-2 bg-slate-200 dark:bg-slate-700 hover:bg-slate-300 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 text-xs font-semibold rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-teal-600 hover:bg-teal-500 text-white text-xs font-bold rounded-xl shadow transition-colors">Upload to Album</button>
                </div>
            </form>
        </div>

        <!-- Unified Photos Grid (Expedition Album + Trip Catch Photos) -->
        @php
            $albumPhotos = $expedition->photos ?? collect();
            $tripCatchRecords = $tripCatchRecordsWithPhotos ?? collect();

            $expeditionLightboxItems = [];
            $albumDisplayItems = [];
            $catchDisplayItems = [];

            foreach ($albumPhotos as $photo) {
                $idx = count($expeditionLightboxItems);
                $item = [
                    'src' => $photo->url,
                    'title' => $photo->caption ?: $expedition->description,
                    'caption' => $photo->caption ? $expedition->description : 'Expedition album snapshot',
                    'badge' => $photo->is_cover ? 'Cover' : 'Trip Photo',
                    'badgeVariant' => $photo->is_cover ? 'teal' : 'sky',
                    'pills' => array_values(array_filter([
                        $expedition->description,
                        $photo->created_at ? $photo->created_at->format('M j, Y') : null,
                    ])),
                ];
                $expeditionLightboxItems[] = $item;
                $albumDisplayItems[] = ['photo' => $photo, 'index' => $idx];
            }

            foreach ($tripCatchRecords as $catchRecord) {
                $catchTitle = trim(($catchRecord->length ? $catchRecord->length . '" ' : '') . ($catchRecord->fishBreed->name ?? 'Catch') . ($catchRecord->weight ? ' (' . $catchRecord->weight . ' lbs)' : ''));
                $catchPills = array_values(array_filter([
                    $catchRecord->fishBreed->name ?? null,
                    $catchRecord->length ? $catchRecord->length . ' in' . ($catchRecord->weight ? ' · ' . $catchRecord->weight . ' lbs' : '') : null,
                    $catchRecord->released ? 'Released' : 'Kept',
                    $catchRecord->lake->name ?? null,
                    $catchRecord->angler->fullName ?? null,
                    $catchRecord->caught ? \Illuminate\Support\Carbon::parse($catchRecord->caught)->format('M j, Y') : null,
                    $catchRecord->lure->displayName ?? null,
                ]));
                foreach ($catchRecord->photos as $catchPhoto) {
                    $idx = count($expeditionLightboxItems);
                    $item = [
                        'src' => $catchPhoto->url,
                        'title' => $catchTitle,
                        'caption' => $catchPhoto->caption ?: ('Logged during ' . $expedition->description),
                        'badge' => 'Trip Catch',
                        'badgeVariant' => 'teal',
                        'ctaLabel' => 'View Catch Dossier →',
                        'ctaUrl' => url('/record/' . $catchRecord->id),
                        'pills' => $catchPills,
                    ];
                    $expeditionLightboxItems[] = $item;
                    $catchDisplayItems[] = [
                        'photo' => $catchPhoto,
                        'record' => $catchRecord,
                        'title' => $catchTitle,
                        'index' => $idx,
                    ];
                }
            }

            $albumCount = count($albumDisplayItems);
            $catchPhotoCount = count($catchDisplayItems);
            $totalGalleryCount = count($expeditionLightboxItems);
        @endphp

        @if($totalGalleryCount > 0)
            <div x-data="{ filter: 'all', items: @js($expeditionLightboxItems) }" class="space-y-4">
                @if($albumCount > 0 && $catchPhotoCount > 0)
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                                @click="filter = 'all'"
                                :class="filter === 'all' ? 'bg-teal-600 text-white border-teal-600 shadow-xs' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-teal-400'"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold border transition-colors cursor-pointer">
                            All ({{ $totalGalleryCount }})
                        </button>
                        <button type="button"
                                @click="filter = 'album'"
                                :class="filter === 'album' ? 'bg-teal-600 text-white border-teal-600 shadow-xs' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-teal-400'"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold border transition-colors cursor-pointer">
                            Trip Album ({{ $albumCount }})
                        </button>
                        <button type="button"
                                @click="filter = 'catch'"
                                :class="filter === 'catch' ? 'bg-teal-600 text-white border-teal-600 shadow-xs' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-teal-400'"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold border transition-colors cursor-pointer">
                            Trip Catches ({{ $catchPhotoCount }})
                        </button>
                    </div>
                @endif

                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
                    @foreach($albumDisplayItems as $entry)
                        @php $photo = $entry['photo']; @endphp
                        <div x-show="filter === 'all' || filter === 'album'"
                             @click="window.openMediaLightbox({ items, index: {{ $entry['index'] }}, context: 'Expedition Album', theme: 'teal' })"
                             class="relative group aspect-4/3 rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-800 shadow-xs bg-slate-900 cursor-zoom-in">
                            <img src="{{ $photo->url }}" alt="Expedition photo" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            
                            @if($photo->is_cover)
                                <span class="absolute top-2 left-2 bg-teal-600/90 text-white text-[10px] font-bold px-2 py-0.5 rounded-md shadow-xs backdrop-blur-xs">Cover</span>
                            @endif

                            @if($photo->caption)
                                <div class="absolute bottom-0 inset-x-0 bg-gradient-to-t from-slate-950/90 via-slate-950/60 to-transparent p-2.5 pointer-events-none">
                                    <p class="text-[11px] text-white font-medium line-clamp-1 drop-shadow-xs">{{ $photo->caption }}</p>
                                </div>
                            @endif

                            <!-- Hover Action Bar -->
                            <div class="absolute inset-0 bg-slate-950/60 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col justify-between p-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] text-slate-200 font-mono">{{ $photo->created_at->format('M j') }}</span>
                                    <form action="{{ route('photos.destroy', $photo) }}" method="POST" class="inline" onclick="event.stopPropagation()" onsubmit="return confirm('Remove photo from album?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-6 h-6 rounded-full bg-rose-600/90 hover:bg-rose-600 text-white flex items-center justify-center text-xs shadow-xs cursor-pointer" title="Delete photo">✕</button>
                                    </form>
                                </div>

                                <div class="flex items-center gap-1.5 pt-2">
                                    @if(!$photo->is_cover)
                                        <form action="{{ route('photos.cover', $photo) }}" method="POST" class="flex-1" onclick="event.stopPropagation()">
                                            @csrf
                                            <button type="submit" class="w-full py-1 bg-white/90 hover:bg-white text-slate-950 text-[10px] font-bold rounded-lg shadow-xs cursor-pointer">Set Cover</button>
                                        </form>
                                    @endif
                                    @auth
                                        @if(auth()->user()->angler)
                                            <form action="{{ route('photos.avatar', $photo) }}" method="POST" class="flex-1" onclick="event.stopPropagation()" onsubmit="return confirm('Set this photo as your profile avatar?')">
                                                @csrf
                                                <button type="submit" class="w-full py-1 bg-teal-500/90 hover:bg-teal-400 text-slate-950 text-[10px] font-bold rounded-lg shadow-xs cursor-pointer">Avatar</button>
                                            </form>
                                        @endif
                                    @endauth
                                </div>
                            </div>
                        </div>
                    @endforeach

                    @foreach($catchDisplayItems as $entry)
                        @php
                            $catchPhoto = $entry['photo'];
                            $catchRecord = $entry['record'];
                        @endphp
                        <button type="button"
                                x-show="filter === 'all' || filter === 'catch'"
                                @click="window.openMediaLightbox({ items, index: {{ $entry['index'] }}, context: 'Expedition Album', theme: 'teal' })"
                                class="relative group aspect-4/3 rounded-2xl overflow-hidden border border-teal-500/30 dark:border-teal-500/40 shadow-xs bg-slate-900 cursor-zoom-in text-left">
                            <img src="{{ $catchPhoto->url }}" alt="{{ $entry['title'] }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            <span class="absolute top-2 left-2 bg-teal-600/90 text-white text-[10px] font-bold px-2 py-0.5 rounded-md shadow-xs backdrop-blur-xs">Trip Catch</span>
                            <div class="absolute bottom-0 inset-x-0 bg-gradient-to-t from-slate-950/90 via-slate-950/60 to-transparent p-2.5 pointer-events-none">
                                <p class="text-[11px] text-white font-semibold line-clamp-1 drop-shadow-xs">{{ $entry['title'] }}</p>
                                <p class="text-[10px] text-slate-300 line-clamp-1">{{ $catchRecord->angler->fullName ?? '' }}</p>
                            </div>
                        </button>
                    @endforeach
                </div>
            </div>
        @else
            <div class="text-center py-10 border-2 border-dashed border-slate-100 dark:border-slate-800 rounded-2xl space-y-2">
                <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center mx-auto">
                    <x-lucide-image class="w-5 h-5" />
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">No trip photos uploaded yet.</p>
                <p class="text-[11px] text-slate-400">Capture the memories from the boat and build your trip scrapbook.</p>
            </div>
        @endif
    </x-card>

    <!-- Expedition Catches Log -->
    @if(count($records) > 0)
        <x-card title="Expedition Catches Log" icon="lucide-fish">
            @livewire('components.generic-data-table', [
                'modelClass' => \Fishinglog\Models\Record::class,
                'expeditionId' => (string) $expedition->id,
                'with' => ['angler', 'lake', 'fishBreed', 'lure'],
                'columns' => [
                    ['key' => 'caught', 'label' => 'Date', 'type' => 'date', 'sortable' => true],
                    ['key' => 'angler.lastName', 'label' => 'Angler', 'type' => 'angler_name', 'sortable' => true],
                    ['key' => 'lake.name', 'label' => 'Lake', 'type' => 'lake_link', 'sortable' => true],
                    ['key' => 'fishBreed.name', 'label' => 'Species', 'type' => 'species_name', 'sortable' => true],
                    ['key' => 'length', 'label' => 'Length / Weight', 'type' => 'catch_length_weight', 'sortable' => true],
                ],
                'searchPlaceholder' => 'Search expedition catches...',
                'itemName' => 'catches',
                'perPage' => 10,
            ])
        </x-card>
    @endif
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const gpsRecords = @json($recordsWithGps);
    const visitedLakes = @json($visitedLakes);
    const mapEl = document.getElementById('expedition-gps-map');
    if (!mapEl) return;

    const map = L.map('expedition-gps-map').setView([48.15, -84.85], 9);

    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 16,
        attribution: 'Tiles &copy; Esri, NRCan CanVec'
    }).addTo(map);

    const bounds = [];

    // Plot Visited Lakes (Blue Markers)
    if (visitedLakes.length > 0) {
        visitedLakes.forEach(lake => {
            if (lake.latitude && lake.longitude) {
                const latLng = [parseFloat(lake.latitude), parseFloat(lake.longitude)];
                bounds.push(latLng);

                const marker = L.circleMarker(latLng, {
                    radius: 10,
                    fillColor: "#0284c7",
                    color: "#ffffff",
                    weight: 2,
                    opacity: 1,
                    fillOpacity: 0.85
                }).addTo(map);

                marker.bindPopup(
                    `<div class="space-y-1">` +
                    `<b class="text-slate-900">🌊 ${lake.name}</b><br>` +
                    `<span class="text-xs text-slate-500 font-mono">${latLng[0].toFixed(4)}, ${latLng[1].toFixed(4)}</span><br>` +
                    `<a href="/lake/${lake.id}" class="text-xs font-bold text-sky-600 hover:underline mt-1 inline-block">View Lake →</a>` +
                    `</div>`
                );
            }
        });
    }

    // Plot Individual Catch GPS Pins (Teal Markers)
    if (gpsRecords.length > 0) {
        gpsRecords.forEach(rec => {
            if (rec.latitude && rec.longitude) {
                const latLng = [parseFloat(rec.latitude), parseFloat(rec.longitude)];
                bounds.push(latLng);

                const marker = L.circleMarker(latLng, {
                    radius: 7,
                    fillColor: "#0d9488",
                    color: "#ffffff",
                    weight: 2,
                    opacity: 1,
                    fillOpacity: 0.95
                }).addTo(map);

                marker.bindPopup(
                    `<div class="space-y-1">` +
                    `<b class="text-slate-900">🐟 ${rec.fish_breed ? rec.fish_breed.name : 'Catch'} (${rec.length} in.)</b><br>` +
                    `<span class="text-xs text-slate-700">👤 ${rec.angler ? rec.angler.firstName + ' ' + rec.angler.lastName : ''}</span><br>` +
                    `<span class="text-xs text-slate-500 font-mono">🗓️ ${rec.caught}</span><br>` +
                    `<a href="/record/${rec.id}" class="text-xs font-bold text-teal-600 hover:underline mt-1 inline-block">View Catch →</a>` +
                    `</div>`
                );
            }
        });
    }

    // Auto-fit map to minimum bounding box of all visited lakes & catch pins
    if (bounds.length > 0) {
        map.fitBounds(bounds, { padding: [40, 40] });
    }
});
</script>
@endsection