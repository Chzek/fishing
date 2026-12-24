@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 sm:p-8 shadow-sm border border-slate-200/80 dark:border-slate-800 space-y-6">
        <div class="flex items-start justify-between border-b border-slate-100 dark:border-slate-800 pb-4">
            <div>
                <h1 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                    {{ $record->length }}in. 
                    @if($record->weight)
                        {{ $record->weight }}lbs. 
                    @endif
                    {{ $record->fishBreed->name ?? 'Fish' }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-1 flex items-center gap-2">
                    <span class="font-bold text-teal-600 dark:text-teal-400">{{ $record->fishBreed->family->name ?? '' }} Family</span>
                    <span>•</span>
                    <span>{{ $record->caught }}</span>
                </p>
            </div>
            <div class="shrink-0">
                @if($record->released)
                    <span class="inline-flex items-center gap-1 bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 text-xs font-bold px-3 py-1 rounded-full border border-amber-200 dark:border-amber-800/80">
                        <x-lucide-waves class="w-3.5 h-3.5 text-amber-500" /> Released
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-xs font-bold px-3 py-1 rounded-full border border-emerald-200 dark:border-emerald-800/80">
                        <x-lucide-utensils class="w-3.5 h-3.5 text-emerald-500" /> Kept
                    </span>
                @endif
            </div>
        </div>

        <!-- Catch Photos Showcase -->
        @if($record->photos && $record->photos->count() > 0)
            @php
                $primary = $record->primaryPhoto();
                $orderedPhotos = $record->photos
                    ->sortByDesc(fn ($p) => $primary && $p->id === $primary->id)
                    ->values();
                $catchBasePills = array_values(array_filter([
                    $record->fishBreed->name ?? null,
                    $record->length ? $record->length . ' in' . ($record->weight ? ' · ' . $record->weight . ' lbs' : '') : null,
                    $record->lake->name ?? null,
                    $record->angler->fullName ?? null,
                    $record->caught ? \Illuminate\Support\Carbon::parse($record->caught)->format('M j, Y') : null,
                    $record->lure->displayName ?? null,
                ]));
                $catchTitle = trim(($record->length ? $record->length . '" ' : '') . ($record->fishBreed->name ?? 'Catch') . ($record->weight ? ' (' . $record->weight . ' lbs)' : ''));
                $catchLightboxItems = $orderedPhotos->map(function ($p, $idx) use ($record, $orderedPhotos, $catchTitle, $catchBasePills) {
                    return [
                        'src' => $p->url,
                        'title' => $catchTitle,
                        'caption' => $p->caption ?: ($orderedPhotos->count() > 1 ? 'Photo ' . ($idx + 1) . ' of ' . $orderedPhotos->count() : ($record->lake->name ?? '')),
                        'badge' => $record->released ? 'Released' : 'Kept',
                        'badgeVariant' => $record->released ? 'emerald' : 'amber',
                        'pills' => $catchBasePills,
                    ];
                })->values()->all();
            @endphp
            <div x-data="{ activeIndex: 0, items: @js($catchLightboxItems) }" class="space-y-3">
                <div class="relative group rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-700 shadow-sm bg-slate-900 aspect-16/10 max-h-[380px]">
                    <img id="main-catch-photo"
                         src="{{ $orderedPhotos->first()->url }}"
                         :src="items[activeIndex].src"
                         alt="Catch photo"
                         class="w-full h-full object-cover cursor-zoom-in hover:scale-102 transition-transform duration-300"
                         @click="window.openMediaLightbox({ items, index: activeIndex, context: 'Catch Dossier', theme: 'teal', onIndexChange: (i) => { activeIndex = i; } })">
                    
                    <div class="absolute bottom-0 inset-x-0 bg-gradient-to-t from-slate-950/85 via-slate-950/45 to-transparent p-4 flex items-center justify-between gap-2 text-white">
                        <span class="text-xs font-semibold drop-shadow-sm flex items-center gap-1.5">
                            <x-lucide-camera class="w-4 h-4 text-teal-400" />
                            <span>Catch Photo ({{ $orderedPhotos->count() }} attached)</span>
                        </span>

                        <div class="flex items-center gap-2">
                            <button type="button"
                                    @click="window.openMediaLightbox({ items, index: activeIndex, context: 'Catch Dossier', theme: 'teal', onIndexChange: (i) => { activeIndex = i; } })"
                                    class="px-2.5 py-1.5 bg-slate-900/75 hover:bg-slate-800 text-white text-[11px] font-bold rounded-xl border border-slate-700/80 backdrop-blur-xs transition flex items-center gap-1 cursor-pointer">
                                <x-lucide-maximize-2 class="w-3.5 h-3.5 text-teal-400" />
                                <span>Expand</span>
                            </button>
                            @auth
                                @if($primary && auth()->user()->angler && auth()->user()->angler->id == $record->anglers_id)
                                    <form action="{{ route('photos.avatar', $primary) }}" method="POST" class="inline" onsubmit="return confirm('Use this catch photo as your profile avatar?')">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 bg-teal-500/90 hover:bg-teal-400 text-slate-950 text-[11px] font-bold rounded-xl shadow backdrop-blur-xs transition flex items-center gap-1 cursor-pointer">
                                            <x-lucide-user-check class="w-3.5 h-3.5" />
                                            <span>Set as Avatar</span>
                                        </button>
                                    </form>
                                @endif
                            @endauth
                        </div>
                    </div>
                </div>

                @if($orderedPhotos->count() > 1)
                    <div class="grid grid-cols-4 sm:grid-cols-6 gap-2 pt-1">
                        @foreach($orderedPhotos as $p)
                            <button type="button"
                                    @click="activeIndex = {{ $loop->index }}"
                                    :class="activeIndex === {{ $loop->index }} ? 'border-teal-500 ring-2 ring-teal-500/30 opacity-100' : 'border-slate-200 dark:border-slate-700 opacity-75 hover:opacity-100 hover:border-teal-400'"
                                    class="aspect-square rounded-xl overflow-hidden border-2 transition-all focus:outline-none bg-slate-100 dark:bg-slate-800 cursor-pointer">
                                <img src="{{ $p->url }}" alt="Thumbnail {{ $loop->iteration }}" class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/80 space-y-1">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Angler</span>
                <div class="flex items-center gap-2.5 pt-0.5">
                    <x-anglerAvatar :angler="$record->angler" size="sm" />
                    <a href="{{ url('/angler/' . $record->angler->id . '/profile') }}" class="text-base font-bold text-slate-800 dark:text-slate-100 hover:text-teal-600 dark:hover:text-teal-400 hover:underline">
                        {{ $record->angler->fullName }}
                    </a>
                </div>
            </div>
            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/80 space-y-1">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Water / Lake</span>
                <span class="text-base font-bold text-slate-800 dark:text-slate-100 block">{{ $record->lake->name }}</span>
            </div>
        </div>

        @if($record->temperature)
            <div class="p-4 rounded-xl bg-teal-50/60 dark:bg-teal-950/40 border border-teal-200/80 dark:border-teal-800/80 flex items-center gap-3">
                <x-lucide-thermometer class="w-5 h-5 text-teal-600 dark:text-teal-400 shrink-0" />
                <div class="text-xs text-teal-900 dark:text-teal-200 font-medium">
                    <strong>Water Temperature:</strong> {{ $record->temperature }}°F (Logged on boat)
                </div>
            </div>
        @endif

        @if($record->dailyWeather)
            <div class="bg-white dark:bg-slate-900/80 rounded-2xl p-5 shadow-sm border border-slate-200/80 dark:border-slate-800 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-teal-50 dark:bg-teal-950/60 text-teal-600 dark:text-teal-400 border border-teal-100 dark:border-teal-800/80 flex items-center justify-center shrink-0">
                            <x-lucide-cloud-sun class="w-5 h-5" />
                        </div>
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Environmental Telemetry</span>
                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Prime Bite Window & Barometric Velocity</span>
                        </div>
                    </div>
                    <x-barometerTrend :weather="$record->dailyWeather" />
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center pt-3 border-t border-slate-100 dark:border-slate-800 text-xs">
                    <div class="bg-slate-50 dark:bg-slate-800/60 p-2.5 rounded-xl border border-slate-200/60 dark:border-slate-700/80">
                        <span class="text-[10px] uppercase font-bold text-slate-400 block">Condition</span>
                        <span class="text-xs font-bold text-slate-900 dark:text-white block mt-0.5">{{ $record->dailyWeather->weather_condition }}</span>
                    </div>
                    <div class="bg-slate-50 dark:bg-slate-800/60 p-2.5 rounded-xl border border-slate-200/60 dark:border-slate-700/80">
                        <span class="text-[10px] uppercase font-bold text-slate-400 block">Air Temp</span>
                        <span class="text-xs font-bold text-slate-900 dark:text-white font-mono block mt-0.5">{{ round($record->dailyWeather->air_temp_min, 1) }}°F – {{ round($record->dailyWeather->air_temp_max, 1) }}°F</span>
                    </div>
                    <div class="bg-slate-50 dark:bg-slate-800/60 p-2.5 rounded-xl border border-slate-200/60 dark:border-slate-700/80">
                        <span class="text-[10px] uppercase font-bold text-slate-400 block">Barometric</span>
                        <span class="text-xs font-bold text-slate-900 dark:text-white font-mono block mt-0.5">{{ round($record->dailyWeather->barometric_pressure, 1) }} hPa</span>
                    </div>
                    <div class="bg-slate-50 dark:bg-slate-800/60 p-2.5 rounded-xl border border-slate-200/60 dark:border-slate-700/80">
                        <span class="text-[10px] uppercase font-bold text-slate-400 block">Max Wind</span>
                        <span class="text-xs font-bold text-slate-900 dark:text-white font-mono block mt-0.5">{{ round($record->dailyWeather->wind_speed_max, 1) }} mph</span>
                    </div>
                </div>

                <!-- Tactical Angler Feeding Intelligence Callout -->
                <div class="pt-2">
                    <x-tacticalPressureBadge :weather="$record->dailyWeather" :showAdvice="true" />
                </div>
            </div>
        @endif

        @if($record->lure)
            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/80 space-y-1">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Lure / Bait Used</span>
                <span class="text-sm font-semibold text-slate-800 dark:text-slate-100 block">{{ $record->lure->displayName }}</span>
            </div>
        @endif

        @if($record->latitude && $record->longitude)
            <div class="space-y-2 pt-2">
                <div class="flex items-center justify-between text-xs text-slate-700 dark:text-slate-300 font-bold uppercase tracking-wider">
                    <span>📍 Catch GPS Pinpoint Location</span>
                    <span class="font-mono text-slate-500 dark:text-slate-400 text-[11px] font-normal">{{ $record->latitude }}, {{ $record->longitude }}</span>
                </div>
                <div id="catch-pin-map" class="relative z-0 isolate w-full h-56 rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden"></div>
            </div>
        @endif

        <div class="flex items-center justify-between pt-4 border-t border-slate-100 dark:border-slate-800">
            <div class="flex items-center gap-2">
                <a href='/record/{{ $record->id }}/edit' class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-teal-600 hover:bg-teal-500 text-white font-bold text-xs rounded-xl shadow transition-colors">
                    <x-lucide-edit-3 class="w-4 h-4" />
                    <span>Edit Record</span>
                </a>
                <form action="/record/{{ $record->id }}" method="POST" onsubmit="return confirm('Are you sure you want to remove this catch record?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800/80 text-rose-700 dark:text-rose-300 hover:bg-rose-100 dark:hover:bg-rose-900/50 font-bold text-xs rounded-xl transition-colors cursor-pointer">
                        <x-lucide-trash-2 class="w-4 h-4 text-rose-500 dark:text-rose-400" />
                        <span>Delete</span>
                    </button>
                </form>
            </div>
            <a href='/record' class="px-4 py-2.5 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-semibold text-xs rounded-xl border border-slate-200 dark:border-slate-700 transition-colors">Return to Logbook</a>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    @if($record->latitude && $record->longitude)
    document.addEventListener('DOMContentLoaded', function () {
        const lat = {{ $record->latitude }};
        const lng = {{ $record->longitude }};

        const map = L.map('catch-pin-map').setView([lat, lng], 14);

        L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 16,
            attribution: 'Tiles &copy; Esri, NRCan CanVec'
        }).addTo(map);

        L.marker([lat, lng]).addTo(map)
            .bindPopup("<b>🐟 {{ $record->fishBreed->name ?? 'Catch' }}</b><br>Length: {{ $record->length }} in.")
            .openPopup();
    });
    @endif
</script>
@endsection
