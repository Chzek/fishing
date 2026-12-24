@extends('layouts.app')

@section('content')
<div class="relative w-full bg-slate-900 rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden" style="height: calc(100dvh - 135px); min-height: 520px;">
    <!-- Leaflet Map Container -->
    <div id="explorer-map" class="w-full h-full z-0"></div>

    <!-- Tactical Right-Click / Long-Press Context Menu Popover -->
    <div id="explorer-context-menu"
         data-testid="map-context-menu"
         role="menu"
         class="hidden absolute z-40 w-64 bg-slate-900/95 backdrop-blur-md border border-slate-700/80 text-white rounded-2xl shadow-2xl overflow-hidden pointer-events-auto">
        <div class="px-3.5 py-2.5 bg-slate-950/90 border-b border-slate-800 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <x-lucide-crosshair class="w-3.5 h-3.5 text-teal-400 shrink-0" />
                <div class="min-w-0">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 leading-none">Pinned Coordinates</span>
                    <span id="ctx-coords-label" data-testid="map-context-coords" class="block text-[11px] font-mono text-teal-300 truncate mt-0.5">--</span>
                </div>
            </div>
            <button type="button"
                    onclick="closeMapContextMenu()"
                    aria-label="Close context menu"
                    class="p-1 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-colors cursor-pointer shrink-0">
                <x-lucide-x class="w-3.5 h-3.5" />
            </button>
        </div>

        <div class="p-1.5 divide-y divide-slate-800/80">
            <a id="ctx-add-lake-btn"
               data-testid="map-context-add-lake"
               role="menuitem"
               href="{{ url('/lake/create') }}"
               class="flex items-center gap-3 w-full min-h-[44px] px-3 py-2.5 rounded-xl text-left hover:bg-slate-800/90 transition-colors">
                <div class="w-8 h-8 rounded-xl bg-teal-500/15 border border-teal-500/30 flex items-center justify-center shrink-0">
                    <x-lucide-map-pin class="w-4 h-4 text-teal-400" />
                </div>
                <div class="min-w-0">
                    <span class="block text-xs font-bold text-white leading-tight">Add Lake Here</span>
                    <span class="block text-[10px] text-slate-400 truncate mt-0.5">Pre-fill GPS &amp; auto-detect FMZ</span>
                </div>
            </a>

            <button type="button"
                    id="ctx-quick-catch-btn"
                    data-testid="map-context-quick-catch"
                    role="menuitem"
                    onclick="triggerContextQuickCatch()"
                    class="flex items-center gap-3 w-full min-h-[44px] px-3 py-2.5 rounded-xl text-left hover:bg-slate-800/90 transition-colors cursor-pointer">
                <div class="w-8 h-8 rounded-xl bg-amber-500/15 border border-amber-500/30 flex items-center justify-center shrink-0">
                    <x-lucide-zap class="w-4 h-4 text-amber-400" />
                </div>
                <div class="min-w-0">
                    <span class="block text-xs font-bold text-white leading-tight">Log Catch Here</span>
                    <span class="block text-[10px] text-slate-400 truncate mt-0.5">Open Quick Catch with GPS pin</span>
                </div>
            </button>
        </div>
    </div>

    <!-- In-Map Floating Header & Filter Toolbar (Telemetry v2 Option C) -->
    <div id="explorer-floating-panel" class="absolute top-3 left-3 right-3 z-20 bg-slate-900/95 backdrop-blur-md border border-slate-700/80 text-white rounded-2xl shadow-2xl p-2.5 sm:p-3 transition-all duration-200">
        <!-- Top Toolbar Header Row -->
        <div class="flex items-center justify-between gap-2">
            <!-- Title & Active View Badge -->
            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-teal-500/15 border border-teal-500/30 text-teal-400 flex items-center justify-center shrink-0">
                    <x-lucide-compass class="w-4 h-4" />
                </div>
                <div class="min-w-0">
                    <h1 class="text-xs sm:text-sm font-bold text-white tracking-tight flex items-center gap-1.5 truncate">
                        <span>Lake Explorer</span>
                        <span id="lake-count-badge" class="bg-teal-500/20 text-teal-300 border border-teal-500/30 text-[10px] sm:text-xs font-semibold px-2 py-0.5 rounded-full shrink-0">0 Lakes</span>
                    </h1>
                </div>
            </div>

            <!-- Mobile Controls Action Buttons -->
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="hidden md:inline-flex items-center gap-1 px-2 py-1 text-[10px] font-medium text-slate-400 bg-slate-800/60 border border-slate-700/60 rounded-lg mr-1">
                    <x-lucide-crosshair class="w-3 h-3 text-teal-400" />
                    <span>Right-click map to pin</span>
                </span>

                <!-- Mobile Filter Toggle Button (lg:hidden) -->
                <button type="button" id="mobile-filter-toggle-btn" onclick="toggleMobileFilters()" class="lg:hidden h-8 px-2.5 text-xs font-semibold rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition-colors flex items-center gap-1.5">
                    <x-lucide-sliders-horizontal class="w-3.5 h-3.5 text-teal-400" />
                    <span>Filters</span>
                    <span id="mobile-filter-count-badge" class="hidden px-1.5 py-0.2 bg-teal-400 text-slate-950 font-black text-[10px] rounded-full">0</span>
                </button>

                <!-- Reset Button -->
                <button type="button" onclick="resetExplorerFilters()" class="h-8 px-2.5 text-xs font-semibold text-slate-300 hover:text-white bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-xl transition-colors flex items-center gap-1">
                    <x-lucide-rotate-ccw class="w-3.5 h-3.5 text-slate-400" />
                    <span class="hidden sm:inline">Reset</span>
                </button>
            </div>
        </div>

        <!-- Desktop Inline Filter Row (lg:flex) -->
        <form id="explorer-filter-form" class="hidden lg:flex items-center gap-2 mt-2.5 pt-2.5 border-t border-slate-800/80">
            <!-- Species Filter -->
            <div class="flex-1 min-w-0">
                <select id="filter-species" class="w-full h-8 px-2.5 text-xs rounded-xl border border-slate-700 bg-slate-800/90 text-slate-200 font-medium focus:ring-1 focus:ring-teal-500 focus:border-teal-500">
                    <option value="">🐟 All Species</option>
                    @foreach($fishBreeds as $breed)
                        <option value="{{ $breed->id }}">{{ $breed->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Angler Filter -->
            <div class="flex-1 min-w-0">
                <select id="filter-angler" class="w-full h-8 px-2.5 text-xs rounded-xl border border-slate-700 bg-slate-800/90 text-slate-200 font-medium focus:ring-1 focus:ring-teal-500 focus:border-teal-500">
                    <option value="">👨‍🌾 All Anglers</option>
                    @foreach($anglers as $angler)
                        <option value="{{ $angler->id }}">{{ $angler->full_name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Lure Filter -->
            <div class="flex-1 min-w-0">
                <select id="filter-lure" class="w-full h-8 px-2.5 text-xs rounded-xl border border-slate-700 bg-slate-800/90 text-slate-200 font-medium focus:ring-1 focus:ring-teal-500 focus:border-teal-500">
                    <option value="">🎣 All Lures</option>
                    @foreach($lures as $lure)
                        <option value="{{ $lure->id }}">{{ $lure->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Trophy Filter -->
            <div class="flex-1 min-w-0">
                <select id="filter-trophy" class="w-full h-8 px-2.5 text-xs rounded-xl border border-slate-700 bg-slate-800/90 text-slate-200 font-medium focus:ring-1 focus:ring-teal-500 focus:border-teal-500">
                    <option value="">🏆 All Catches</option>
                    <option value="1">🏆 Trophies (≥10lbs / ≥20in)</option>
                </select>
            </div>

            <!-- Season Year Filter -->
            <div class="flex-1 min-w-0">
                <select id="filter-year" class="w-full h-8 px-2.5 text-xs rounded-xl border border-slate-700 bg-slate-800/90 text-slate-200 font-medium focus:ring-1 focus:ring-teal-500 focus:border-teal-500">
                    <option value="">📅 All Seasons</option>
                    @foreach($years as $yr)
                        <option value="{{ $yr }}">{{ $yr }} Season</option>
                    @endforeach
                </select>
            </div>
        </form>

        <!-- Mobile Expandable Filter Overlay Panel (lg:hidden) -->
        <div id="mobile-filter-drawer" class="hidden lg:hidden mt-3 pt-3 border-t border-slate-800 space-y-2.5 max-h-[60vh] overflow-y-auto">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div>
                    <label for="m-filter-species" class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Species</label>
                    <select id="m-filter-species" onchange="syncMobileFilter('filter-species', this.value)" class="w-full h-10 px-3 text-xs rounded-xl border border-slate-700 bg-slate-800 text-slate-200 font-medium">
                        <option value="">🐟 All Species</option>
                        @foreach($fishBreeds as $breed)
                            <option value="{{ $breed->id }}">{{ $breed->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="m-filter-angler" class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Angler</label>
                    <select id="m-filter-angler" onchange="syncMobileFilter('filter-angler', this.value)" class="w-full h-10 px-3 text-xs rounded-xl border border-slate-700 bg-slate-800 text-slate-200 font-medium">
                        <option value="">👨‍🌾 All Anglers</option>
                        @foreach($anglers as $angler)
                            <option value="{{ $angler->id }}">{{ $angler->full_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="m-filter-lure" class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Lure</label>
                    <select id="m-filter-lure" onchange="syncMobileFilter('filter-lure', this.value)" class="w-full h-10 px-3 text-xs rounded-xl border border-slate-700 bg-slate-800 text-slate-200 font-medium">
                        <option value="">🎣 All Lures</option>
                        @foreach($lures as $lure)
                            <option value="{{ $lure->id }}">{{ $lure->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="m-filter-trophy" class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Trophy Status</label>
                    <select id="m-filter-trophy" onchange="syncMobileFilter('filter-trophy', this.value)" class="w-full h-10 px-3 text-xs rounded-xl border border-slate-700 bg-slate-800 text-slate-200 font-medium">
                        <option value="">🏆 All Catches</option>
                        <option value="1">🏆 Trophies (≥10lbs / ≥20in)</option>
                    </select>
                </div>

                <div>
                    <label for="m-filter-year" class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Season Year</label>
                    <select id="m-filter-year" onchange="syncMobileFilter('filter-year', this.value)" class="w-full h-10 px-3 text-xs rounded-xl border border-slate-700 bg-slate-800 text-slate-200 font-medium">
                        <option value="">📅 All Seasons</option>
                        @foreach($years as $yr)
                            <option value="{{ $yr }}">{{ $yr }} Season</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Done / Dismiss Button for Mobile -->
            <div class="pt-1 flex gap-2">
                <button type="button" onclick="toggleMobileFilters()" class="w-full py-2.5 bg-teal-600 hover:bg-teal-500 text-white font-bold text-xs rounded-xl text-center shadow transition-colors">
                    Done & View Lakes
                </button>
            </div>
        </div>
    </div>

    <!-- Right Slide-Over Detail Drawer (Dark Option C Styling) -->
    <div id="explorer-drawer" class="absolute top-0 right-0 w-full sm:w-[420px] max-w-full h-full bg-slate-900 text-slate-200 shadow-2xl border-l border-slate-800 z-30 transition-transform duration-300 ease-in-out overflow-y-auto pointer-events-auto" style="transform: translateX(100%);">
        <div class="p-4 bg-slate-950/90 border-b border-slate-800 flex items-center justify-between sticky top-0 backdrop-blur-md z-10">
            <div>
                <h2 id="drawer-lake-name" class="font-bold text-white text-base tracking-tight truncate max-w-[280px]">Lake Detail</h2>
                <span id="drawer-lake-sub" class="text-xs text-teal-400 font-medium">Lake Catch Analytics</span>
            </div>
            <button type="button" onclick="closeLakeDrawer()" class="p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-colors">
                <x-lucide-x class="w-5 h-5" />
            </button>
        </div>

        <div id="drawer-loading" class="text-center py-12">
            <x-lucide-loader-2 class="w-8 h-8 text-teal-400 animate-spin mx-auto" />
            <p class="mt-2 text-xs text-slate-400">Loading lake analytics...</p>
        </div>

        <div id="drawer-body" class="p-5 space-y-5" style="display: none;">
            <!-- Lake Badges & Coordinates -->
            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                <span id="drawer-coords-badge" class="bg-teal-500/15 text-teal-300 border border-teal-500/30 px-2.5 py-1 rounded-lg font-medium">📍 Coordinates</span>
                <span id="drawer-terrain-badge" class="bg-slate-800 text-slate-300 border border-slate-700 px-2.5 py-1 rounded-lg font-medium" style="display: none;">🌊 Terrain</span>
                <span id="drawer-depth-badge" class="bg-slate-800 text-slate-300 border border-slate-700 px-2.5 py-1 rounded-lg font-medium" style="display: none;">📏 Depth</span>
            </div>

            <!-- Catch & Visit Stats Grid -->
            <div class="grid grid-cols-3 gap-3 text-center">
                <div class="p-3 bg-slate-800/80 rounded-xl border border-slate-700/50">
                    <span id="drawer-stat-catches" class="text-2xl font-black text-white block">0</span>
                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Catches</span>
                </div>
                <div class="p-3 bg-slate-800/80 rounded-xl border border-slate-700/50">
                    <span id="drawer-stat-visits" class="text-2xl font-black text-emerald-400 block">0</span>
                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Visits</span>
                </div>
                <div class="p-3 bg-slate-800/80 rounded-xl border border-slate-700/50">
                    <span id="drawer-stat-anglers" class="text-2xl font-black text-sky-400 block">0</span>
                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Anglers</span>
                </div>
            </div>

            <!-- Record Highlights (Longest & Fattest) -->
            <div class="bg-gradient-to-br from-slate-800 to-slate-900 rounded-xl p-4 border border-amber-500/30 space-y-2">
                <div class="flex items-center gap-2 text-amber-400 font-bold text-xs uppercase tracking-wider">
                    <x-lucide-trophy class="w-4 h-4" />
                    <span>Lake Trophy Records</span>
                </div>
                <div class="grid grid-cols-2 gap-3 pt-2 text-center border-t border-slate-700/60">
                    <div>
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Longest</span>
                        <span id="drawer-longest-val" class="text-lg font-bold text-white block">--</span>
                        <span id="drawer-longest-breed" class="text-xs text-teal-300 block">--</span>
                    </div>
                    <div class="border-l border-slate-700/60">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Fattest</span>
                        <span id="drawer-fattest-val" class="text-lg font-bold text-white block">--</span>
                        <span id="drawer-fattest-breed" class="text-xs text-teal-300 block">--</span>
                    </div>
                </div>
            </div>

            <!-- Species Catch Breakdown List -->
            <div class="bg-slate-800/60 rounded-xl border border-slate-700/50 overflow-hidden">
                <div class="px-4 py-2.5 bg-slate-800 border-b border-slate-700/60 font-bold text-xs text-slate-300 uppercase tracking-wider flex items-center gap-2">
                    <x-lucide-fish class="w-3.5 h-3.5 text-teal-400" />
                    <span>Species Breakdown</span>
                </div>
                <ul id="drawer-species-list" class="divide-y divide-slate-700/50 text-xs">
                    <li class="p-3 text-slate-400 text-center italic">No catches recorded for active filter.</li>
                </ul>
            </div>

            <!-- Top Producing Lures -->
            <div class="bg-slate-800/60 rounded-xl border border-slate-700/50 overflow-hidden">
                <div class="px-4 py-2.5 bg-slate-800 border-b border-slate-700/60 font-bold text-xs text-slate-300 uppercase tracking-wider flex items-center gap-2">
                    <x-lucide-fishing-hook class="w-3.5 h-3.5 text-teal-400" />
                    <span>Top Producing Lures</span>
                </div>
                <ul id="drawer-lures-list" class="divide-y divide-slate-700/50 text-xs">
                    <li class="p-3 text-slate-400 text-center italic">No lure records logged.</li>
                </ul>
            </div>

            <!-- Quick Action Buttons -->
            <div class="grid grid-cols-2 gap-3 pt-2">
                <a id="drawer-quick-catch-btn" href="#" class="py-2.5 px-3 bg-teal-600 hover:bg-teal-500 text-white font-semibold text-xs rounded-xl text-center shadow transition-colors flex items-center justify-center gap-1">
                    <x-lucide-zap class="w-3.5 h-3.5" />
                    <span>Quick Catch</span>
                </a>
                <a id="drawer-full-log-btn" href="#" class="py-2.5 px-3 bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-semibold text-xs rounded-xl text-center transition-colors flex items-center justify-center gap-1">
                    <span>Full Log</span>
                    <x-lucide-external-link class="w-3.5 h-3.5" />
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let explorerMap;
    let markersLayer;
    let activeSelectedLakeId = null;
    let debounceTimer = null;
    let contextMenuCoords = null;
    let contextPinMarker = null;

    document.addEventListener('DOMContentLoaded', function () {
        // Initialize Leaflet Map centered over Wawa / Northern Ontario
        explorerMap = L.map('explorer-map', {
            zoomControl: false
        }).setView([48.15, -84.85], 9);

        // Zoom Control repositioned to bottom-right for clean UI
        L.control.zoom({ position: 'bottomright' }).addTo(explorerMap);

        // ESRI Topo Layer
        const topoLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 16,
            attribution: 'Tiles &copy; Esri, NRCan CanVec'
        }).addTo(explorerMap);

        // OpenTopoMap Bathymetry & Relief Contour Base Layer
        const bathyBaseLayer = L.tileLayer('https://tile.opentopomap.org/{z}/{x}/{y}.png', {
            maxZoom: 16,
            attribution: 'Map data: &copy; OpenStreetMap, SRTM | Style: &copy; OpenTopoMap'
        });

        // ESRI Satellite Layer
        const satLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 16,
            attribution: 'Source: Esri, Maxar'
        });

        const layerControl = L.control.layers({
            "🗺️ Topo / Terrain": topoLayer,
            "🌊 Bathymetry & Contours": bathyBaseLayer,
            "🛰️ Satellite Imagery": satLayer
        }, null, { position: 'bottomleft' }).addTo(explorerMap);

        markersLayer = L.layerGroup().addTo(explorerMap);
        let fmzLayer = L.layerGroup();
        let canadaGpsLayer = L.layerGroup();

        // Helper for Garmin Waypoint Category Styles
        function getGarminSymbolConfig(sym) {
            switch (sym) {
                case 'Fishing Area':
                    return { icon: '🎣', bg: 'bg-teal-500', border: 'border-teal-300', text: 'Fishing Spot' };
                case 'Boat Ramp':
                    return { icon: '🚤', bg: 'bg-emerald-600', border: 'border-emerald-300', text: 'Boat Ramp' };
                case 'Reef':
                    return { icon: '🪨', bg: 'bg-amber-600', border: 'border-amber-300', text: 'Reef / Structure' };
                case 'Lodging':
                    return { icon: '⛺', bg: 'bg-indigo-600', border: 'border-indigo-300', text: 'Lodging / Camp' };
                case 'Trail Head':
                case 'Parking Area':
                    return { icon: '🅿️', bg: 'bg-blue-600', border: 'border-blue-300', text: 'Access / Trail' };
                case 'Dam':
                case 'Water Source':
                    return { icon: '💧', bg: 'bg-cyan-600', border: 'border-cyan-300', text: 'Water Feature' };
                default:
                    return { icon: '📍', bg: 'bg-slate-700', border: 'border-slate-400', text: 'Garmin Waypoint' };
            }
        }

        // Load Canada GPS GeoJSON Layer (Waypoints & Tracks)
        fetch('/json/canada-gps-layer.geojson')
            .then(res => res.json())
            .then(geoJson => {
                const canadaGpsData = L.geoJSON(geoJson, {
                    pointToLayer: function (feature, latlng) {
                        const cfg = getGarminSymbolConfig(feature.properties.sym);
                        const customIcon = L.divIcon({
                            className: 'garmin-gps-marker',
                            html: `<div class="w-6 h-6 rounded-full ${cfg.bg} border-2 ${cfg.border} shadow-md flex items-center justify-center text-xs select-none cursor-pointer hover:scale-125 transition-transform">${cfg.icon}</div>`,
                            iconSize: [24, 24],
                            iconAnchor: [12, 12]
                        });
                        return L.marker(latlng, { icon: customIcon });
                    },
                    style: function (feature) {
                        if (feature.geometry.type === 'LineString') {
                            const isRoute = feature.properties.feature_type === 'route';
                            return {
                                color: isRoute ? '#f59e0b' : '#06b6d4',
                                weight: isRoute ? 3.5 : 2.5,
                                opacity: 0.85,
                                dashArray: isRoute ? '6, 6' : null
                            };
                        }
                    },
                    onEachFeature: function (feature, layer) {
                        if (feature.geometry.type === 'Point') {
                            const cfg = getGarminSymbolConfig(feature.properties.sym);
                            const eleText = feature.properties.ele ? `${Math.round(feature.properties.ele)}m ele` : '';
                            const timeText = feature.properties.time ? new Date(feature.properties.time).toLocaleDateString() : '';
                            layer.bindPopup(`
                                <div class="p-1.5 text-slate-900 font-sans space-y-1 min-w-[180px]">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="bg-teal-100 text-teal-800 text-[10px] font-bold px-1.5 py-0.5 rounded">${cfg.text}</span>
                                        <span class="text-[10px] text-slate-500 font-mono">${eleText}</span>
                                    </div>
                                    <div class="font-bold text-xs text-slate-900">${feature.properties.name || 'Waypoint'}</div>
                                    ${feature.properties.desc ? `<div class="text-[11px] text-slate-600">${feature.properties.desc}</div>` : ''}
                                    ${timeText ? `<div class="text-[10px] text-slate-400">Logged: ${timeText}</div>` : ''}
                                </div>
                            `);
                        } else if (feature.geometry.type === 'LineString') {
                            const isRoute = feature.properties.feature_type === 'route';
                            layer.bindPopup(`
                                <div class="p-1 text-slate-900 font-sans space-y-1">
                                    <span class="${isRoute ? 'bg-amber-100 text-amber-800' : 'bg-cyan-100 text-cyan-800'} text-[10px] font-bold px-1.5 py-0.5 rounded font-mono">${isRoute ? '🧭 Route' : '🗺️ Garmin Track'}</span>
                                    <div class="font-bold text-xs pt-0.5">${feature.properties.name}</div>
                                    <div class="text-[11px] text-slate-600">${feature.properties.point_count || 0} GPS Points</div>
                                </div>
                            `);
                        }
                    }
                });

                canadaGpsData.addTo(canadaGpsLayer);
                canadaGpsLayer.addTo(explorerMap);

                // Add to Layer Switcher
                layerControl.addOverlay(canadaGpsLayer, "📍 Canada GPS (Waypoints & Tracks)");
            })
            .catch(err => console.log('Canada GPS GeoJSON layer load status:', err));

        // Load FMZ GeoJSON boundaries overlay
        fetch('/json/ontario-fmz-boundaries-web.geojson')
            .then(res => res.json())
            .then(geoJson => {
                const fmzGeoJson = L.geoJSON(geoJson, {
                    style: function (feature) {
                        return {
                            color: '#6366f1',
                            weight: 2,
                            opacity: 0.8,
                            fillColor: '#818cf8',
                            fillOpacity: 0.12
                        };
                    },
                    onEachFeature: function (feature, layer) {
                        const code = feature.properties.code || ('FMZ ' + feature.properties.zone_id);
                        layer.bindPopup(`
                            <div class="p-1 text-slate-900 font-sans space-y-1">
                                <span class="bg-indigo-100 text-indigo-800 text-[10px] font-black px-2 py-0.5 rounded font-mono">${code}</span>
                                <div class="font-bold text-xs pt-1">Ontario Fisheries Management Zone ${feature.properties.zone_id}</div>
                                <a href="/fishing-zone?search=${code}" target="_blank" class="text-xs text-indigo-600 font-bold hover:underline block pt-1">View Zone Regulations & Lakes ↗</a>
                            </div>
                        `);
                    }
                });
                fmzGeoJson.addTo(fmzLayer);
                fmzLayer.addTo(explorerMap);

                // Add to Layer Switcher
                layerControl.addOverlay(fmzLayer, "🛡️ FMZ License Boundaries");
            })
            .catch(err => console.log('FMZ GeoJSON overlay load status:', err));

        // Prevent Leaflet touch & click propagation on floating panels
        const floatingPanel = document.getElementById('explorer-floating-panel');
        const explorerDrawer = document.getElementById('explorer-drawer');
        if (floatingPanel) {
            L.DomEvent.disableScrollPropagation(floatingPanel);
            L.DomEvent.disableClickPropagation(floatingPanel);
        }
        if (explorerDrawer) {
            L.DomEvent.disableScrollPropagation(explorerDrawer);
            L.DomEvent.disableClickPropagation(explorerDrawer);
        }

        // Listen for map pan/zoom events to query visible bounding box
        explorerMap.on('moveend zoomend', function () {
            debouncedFetchExplorerLakes();
        });

        // Listen for desktop filter dropdown changes
        document.querySelectorAll('#explorer-filter-form select').forEach(select => {
            select.addEventListener('change', function () {
                syncDesktopFilter(this.id, this.value);
                fetchExplorerLakes();
                if (activeSelectedLakeId) {
                    loadLakeDrawerDetail(activeSelectedLakeId);
                }
            });
        });

        // Initial fetch
        fetchExplorerLakes();
        updateActiveFilterBadge();

        // Tactical Context Menu (right-click on desktop, long-press on mobile)
        const ctxMenuEl = document.getElementById('explorer-context-menu');
        if (ctxMenuEl) {
            L.DomEvent.disableClickPropagation(ctxMenuEl);
            L.DomEvent.disableScrollPropagation(ctxMenuEl);
        }

        explorerMap.on('contextmenu', function (e) {
            if (e.originalEvent) {
                L.DomEvent.preventDefault(e.originalEvent);
            }
            openMapContextMenu(e.latlng, e.containerPoint);
        });

        explorerMap.on('click movestart zoomstart', closeMapContextMenu);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeMapContextMenu();
            }
        });
    });

    function openMapContextMenu(latlng, containerPoint) {
        const menuEl = document.getElementById('explorer-context-menu');
        const mapEl = document.getElementById('explorer-map');
        if (!menuEl || !mapEl || !latlng) return;

        const lat = latlng.lat.toFixed(6);
        const lng = latlng.lng.toFixed(6);
        contextMenuCoords = {
            lat: parseFloat(lat),
            lng: parseFloat(lng),
            latStr: lat,
            lngStr: lng
        };

        const latDir = contextMenuCoords.lat >= 0 ? 'N' : 'S';
        const lngDir = contextMenuCoords.lng >= 0 ? 'E' : 'W';
        const coordsLabelEl = document.getElementById('ctx-coords-label');
        if (coordsLabelEl) {
            coordsLabelEl.textContent = `${Math.abs(contextMenuCoords.lat).toFixed(4)}°${latDir}, ${Math.abs(contextMenuCoords.lng).toFixed(4)}°${lngDir}`;
        }

        const addLakeBtn = document.getElementById('ctx-add-lake-btn');
        if (addLakeBtn) {
            addLakeBtn.href = `/lake/create?lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}`;
        }

        if (contextPinMarker) {
            contextPinMarker.setLatLng(latlng);
        } else {
            contextPinMarker = L.circleMarker(latlng, {
                radius: 8,
                color: '#2dd4bf',
                fillColor: '#0d9488',
                fillOpacity: 0.35,
                weight: 2.5
            }).addTo(explorerMap);
        }

        menuEl.classList.remove('hidden');

        const mapWidth = mapEl.clientWidth || 800;
        const mapHeight = mapEl.clientHeight || 520;
        const menuWidth = menuEl.offsetWidth || 256;
        const menuHeight = menuEl.offsetHeight || 168;
        const rawX = containerPoint ? containerPoint.x : (mapWidth / 2);
        const rawY = containerPoint ? containerPoint.y : (mapHeight / 2);

        const clampedX = Math.max(12, Math.min(rawX, mapWidth - menuWidth - 12));
        const clampedY = Math.max(72, Math.min(rawY, mapHeight - menuHeight - 12));

        menuEl.style.left = `${clampedX}px`;
        menuEl.style.top = `${clampedY}px`;
    }

    function closeMapContextMenu() {
        const menuEl = document.getElementById('explorer-context-menu');
        if (menuEl) {
            menuEl.classList.add('hidden');
        }
        contextMenuCoords = null;
        if (contextPinMarker && explorerMap) {
            explorerMap.removeLayer(contextPinMarker);
            contextPinMarker = null;
        }
    }

    function triggerContextQuickCatch() {
        if (!contextMenuCoords) return;

        const payload = {
            latitude: contextMenuCoords.lat,
            longitude: contextMenuCoords.lng
        };
        closeMapContextMenu();
        window.Livewire?.dispatch('open-quick-catch', { params: payload });
    }

    function toggleMobileFilters() {
        const drawer = document.getElementById('mobile-filter-drawer');
        const btn = document.getElementById('mobile-filter-toggle-btn');
        if (drawer.classList.contains('hidden')) {
            drawer.classList.remove('hidden');
            btn.classList.add('bg-teal-600', 'text-white', 'border-teal-500');
            btn.classList.remove('bg-slate-800', 'text-slate-200', 'border-slate-700');
        } else {
            drawer.classList.add('hidden');
            btn.classList.remove('bg-teal-600', 'text-white', 'border-teal-500');
            btn.classList.add('bg-slate-800', 'text-slate-200', 'border-slate-700');
        }
        if (window.initLucideIcons) window.initLucideIcons();
    }

    function syncMobileFilter(targetDesktopId, value) {
        const desktopEl = document.getElementById(targetDesktopId);
        if (desktopEl) {
            desktopEl.value = value;
        }
        updateActiveFilterBadge();
        fetchExplorerLakes();
        if (activeSelectedLakeId) {
            loadLakeDrawerDetail(activeSelectedLakeId);
        }
    }

    function syncDesktopFilter(desktopId, value) {
        const mobileIdMap = {
            'filter-species': 'm-filter-species',
            'filter-angler': 'm-filter-angler',
            'filter-lure': 'm-filter-lure',
            'filter-trophy': 'm-filter-trophy',
            'filter-year': 'm-filter-year'
        };
        const mobileId = mobileIdMap[desktopId];
        if (mobileId) {
            const mobileEl = document.getElementById(mobileId);
            if (mobileEl) mobileEl.value = value;
        }
        updateActiveFilterBadge();
    }

    function updateActiveFilterBadge() {
        const species = document.getElementById('filter-species').value;
        const angler = document.getElementById('filter-angler').value;
        const lure = document.getElementById('filter-lure').value;
        const trophy = document.getElementById('filter-trophy').value;
        const year = document.getElementById('filter-year').value;

        let activeCount = 0;
        if (species) activeCount++;
        if (angler) activeCount++;
        if (lure) activeCount++;
        if (trophy) activeCount++;
        if (year) activeCount++;

        const badge = document.getElementById('mobile-filter-count-badge');
        if (badge) {
            if (activeCount > 0) {
                badge.innerText = activeCount;
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        }
    }

    function debouncedFetchExplorerLakes() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(fetchExplorerLakes, 250);
    }

    function fetchExplorerLakes() {
        if (!explorerMap) return;

        const bounds = explorerMap.getBounds();
        const minLat = bounds.getSouth();
        const maxLat = bounds.getNorth();
        const minLng = bounds.getWest();
        const maxLng = bounds.getEast();

        const species = document.getElementById('filter-species').value;
        const angler = document.getElementById('filter-angler').value;
        const lure = document.getElementById('filter-lure').value;
        const trophy = document.getElementById('filter-trophy').value;
        const year = document.getElementById('filter-year').value;

        let queryUrl = `/api/v1/explorer/lakes?min_lat=${minLat}&max_lat=${maxLat}&min_lng=${minLng}&max_lng=${maxLng}`;
        if (species) queryUrl += `&fish_breed_id=${species}`;
        if (angler) queryUrl += `&angler_id=${angler}`;
        if (lure) queryUrl += `&lure_id=${lure}`;
        if (trophy) queryUrl += `&is_trophy=${trophy}`;
        if (year) queryUrl += `&year=${year}`;

        fetch(queryUrl, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        })
            .then(res => res.json())
            .then(resData => {
                markersLayer.clearLayers();

                const lakes = resData.data || [];
                document.getElementById('lake-count-badge').innerText = `${lakes.length} Lake${lakes.length === 1 ? '' : 's'}`;

                lakes.forEach(lake => {
                    if (lake.latitude && lake.longitude) {
                        const marker = L.marker([lake.latitude, lake.longitude]);

                        marker.bindTooltip(`<b>🏞️ ${lake.name}</b><br><small>${lake.records_count || 0} Catches • ${lake.visits_count || 0} Visits</small>`, {
                            permanent: false,
                            direction: 'top'
                        });

                        marker.on('click', function () {
                            openLakeDrawer(lake);
                        });

                        markersLayer.addLayer(marker);
                    }
                });
            })
            .catch(err => console.error('Error fetching explorer lakes:', err));
    }

    function openLakeDrawer(lake) {
        closeMapContextMenu();
        activeSelectedLakeId = lake.id;
        const drawer = document.getElementById('explorer-drawer');
        
        document.getElementById('drawer-lake-name').innerText = lake.name;
        document.getElementById('drawer-lake-sub').innerText = `${lake.records_count || 0} Total Catches Logged`;
        
        document.getElementById('drawer-coords-badge').innerText = `📍 ${lake.latitude.toFixed(4)}°N, ${lake.longitude.toFixed(4)}°W`;

        if (lake.structure) {
            document.getElementById('drawer-terrain-badge').innerText = `🌊 ${lake.structure}`;
            document.getElementById('drawer-terrain-badge').style.display = 'inline-block';
        } else {
            document.getElementById('drawer-terrain-badge').style.display = 'none';
        }

        if (lake.max_depth) {
            document.getElementById('drawer-depth-badge').innerText = `📏 ${lake.max_depth} ft max`;
            document.getElementById('drawer-depth-badge').style.display = 'inline-block';
        } else {
            document.getElementById('drawer-depth-badge').style.display = 'none';
        }

        const qCatchBtn = document.getElementById('drawer-quick-catch-btn');
        qCatchBtn.href = `/record/quick?lakes_id=${lake.id}`;
        qCatchBtn.onclick = (e) => {
            e.preventDefault();
            window.Livewire?.dispatch('open-quick-catch', {
                params: {
                    lake_id: lake.id,
                    latitude: lake.latitude,
                    longitude: lake.longitude
                }
            });
        };
        document.getElementById('drawer-full-log-btn').href = `/lake/${lake.id}`;

        // Slide drawer in from right
        drawer.style.transform = 'translateX(0%)';

        loadLakeDrawerDetail(lake.id);
    }

    function loadLakeDrawerDetail(lakeId) {
        document.getElementById('drawer-loading').style.display = 'block';
        document.getElementById('drawer-body').style.display = 'none';

        const species = document.getElementById('filter-species').value;
        const angler = document.getElementById('filter-angler').value;
        const lure = document.getElementById('filter-lure').value;
        const trophy = document.getElementById('filter-trophy').value;
        const year = document.getElementById('filter-year').value;

        let queryUrl = `/api/v1/explorer/lake/${lakeId}?`;
        if (species) queryUrl += `&fish_breed_id=${species}`;
        if (angler) queryUrl += `&angler_id=${angler}`;
        if (lure) queryUrl += `&lure_id=${lure}`;
        if (trophy) queryUrl += `&is_trophy=${trophy}`;
        if (year) queryUrl += `&year=${year}`;

        fetch(queryUrl, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        })
            .then(res => res.json())
            .then(data => {
                document.getElementById('drawer-stat-catches').innerText = data.total_catches || 0;
                document.getElementById('drawer-stat-visits').innerText = data.visits_count || 0;
                document.getElementById('drawer-stat-anglers').innerText = data.anglers_count || 0;

                // Longest Catch
                if (data.longest_catch) {
                    document.getElementById('drawer-longest-val').innerText = `${data.longest_catch.length} in.`;
                    document.getElementById('drawer-longest-breed').innerText = data.longest_catch.fish_breed ? data.longest_catch.fish_breed.name : '';
                } else {
                    document.getElementById('drawer-longest-val').innerText = '--';
                    document.getElementById('drawer-longest-breed').innerText = '--';
                }

                // Fattest Catch
                if (data.fattest_catch) {
                    document.getElementById('drawer-fattest-val').innerText = `${data.fattest_catch.weight} lbs.`;
                    document.getElementById('drawer-fattest-breed').innerText = data.fattest_catch.fish_breed ? data.fattest_catch.fish_breed.name : '';
                } else {
                    document.getElementById('drawer-fattest-val').innerText = '--';
                    document.getElementById('drawer-fattest-breed').innerText = '--';
                }

                // Species List
                const speciesListEl = document.getElementById('drawer-species-list');
                speciesListEl.textContent = '';
                if (data.species_breakdown && data.species_breakdown.length > 0) {
                    data.species_breakdown.forEach(item => {
                        const li = document.createElement('li');
                        li.className = 'p-3 flex justify-between items-center hover:bg-slate-800/40 transition-colors';
                        const breedName = item.fish_breed ? item.fish_breed.name : 'Unknown Species';
                        const avgW = item.avg_weight ? `${item.avg_weight} lbs` : 'unweighed';

                        const leftDiv = document.createElement('div');
                        const titleEl = document.createElement('strong');
                        titleEl.className = 'text-white';
                        titleEl.textContent = `🐟 ${breedName}`;
                        const metaEl = document.createElement('small');
                        metaEl.className = 'block text-slate-400';
                        metaEl.textContent = `Avg: ${item.avg_length} in. | ${avgW}`;
                        leftDiv.appendChild(titleEl);
                        leftDiv.appendChild(metaEl);

                        const badgeEl = document.createElement('span');
                        badgeEl.className = 'px-2.5 py-1 bg-teal-500/20 text-teal-300 font-bold rounded-lg border border-teal-500/30 text-xs';
                        badgeEl.textContent = String(item.count);

                        li.appendChild(leftDiv);
                        li.appendChild(badgeEl);
                        speciesListEl.appendChild(li);
                    });
                } else {
                    const emptyLi = document.createElement('li');
                    emptyLi.className = 'p-3 text-slate-400 text-center italic';
                    emptyLi.textContent = 'No catches recorded for active filter.';
                    speciesListEl.appendChild(emptyLi);
                }

                // Top Lures List
                const luresListEl = document.getElementById('drawer-lures-list');
                luresListEl.textContent = '';
                if (data.top_lures && data.top_lures.length > 0) {
                    data.top_lures.forEach(item => {
                        const li = document.createElement('li');
                        li.className = 'p-3 flex justify-between items-center hover:bg-slate-800/40 transition-colors';
                        const lureName = item.lure ? item.lure.name : 'Unknown Lure';

                        const labelSpan = document.createElement('span');
                        labelSpan.appendChild(document.createTextNode('🎣 '));
                        const strongEl = document.createElement('strong');
                        strongEl.className = 'text-white';
                        strongEl.textContent = lureName;
                        labelSpan.appendChild(strongEl);

                        const countSpan = document.createElement('span');
                        countSpan.className = 'px-2.5 py-1 bg-emerald-500/20 text-emerald-300 font-bold rounded-lg border border-emerald-500/30 text-xs';
                        countSpan.textContent = `${item.count} Catches`;

                        li.appendChild(labelSpan);
                        li.appendChild(countSpan);
                        luresListEl.appendChild(li);
                    });
                } else {
                    const emptyLi = document.createElement('li');
                    emptyLi.className = 'p-3 text-slate-400 text-center italic';
                    emptyLi.textContent = 'No lure records logged.';
                    luresListEl.appendChild(emptyLi);
                }

                document.getElementById('drawer-loading').style.display = 'none';
                document.getElementById('drawer-body').style.display = 'block';
                if (window.initLucideIcons) window.initLucideIcons();
            })
            .catch(err => {
                console.error(err);
                document.getElementById('drawer-loading').style.display = 'none';
                document.getElementById('drawer-body').style.display = 'block';
            });
    }

    function closeLakeDrawer() {
        activeSelectedLakeId = null;
        const drawer = document.getElementById('explorer-drawer');
        if (drawer) {
            drawer.style.transform = 'translateX(100%)';
        }
    }

    function resetExplorerFilters() {
        document.getElementById('filter-species').value = '';
        document.getElementById('filter-angler').value = '';
        document.getElementById('filter-lure').value = '';
        document.getElementById('filter-trophy').value = '';
        document.getElementById('filter-year').value = '';

        const mSpecies = document.getElementById('m-filter-species');
        const mAngler = document.getElementById('m-filter-angler');
        const mLure = document.getElementById('m-filter-lure');
        const mTrophy = document.getElementById('m-filter-trophy');
        const mYear = document.getElementById('m-filter-year');
        if (mSpecies) mSpecies.value = '';
        if (mAngler) mAngler.value = '';
        if (mLure) mLure.value = '';
        if (mTrophy) mTrophy.value = '';
        if (mYear) mYear.value = '';

        updateActiveFilterBadge();
        fetchExplorerLakes();
        if (activeSelectedLakeId) {
            loadLakeDrawerDetail(activeSelectedLakeId);
        }
    }

    // Reactively refresh explorer markers when a catch is saved
    window.addEventListener('catch-saved', () => {
        fetchExplorerLakes();
        if (activeSelectedLakeId) {
            loadLakeDrawerDetail(activeSelectedLakeId);
        }
    });
</script>
@endsection
