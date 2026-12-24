@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 sm:p-8 shadow-sm border border-slate-200/80 dark:border-slate-800 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-teal-500/10 dark:bg-teal-500/20 border border-teal-500/30 text-teal-600 dark:text-teal-400 flex items-center justify-center shrink-0">
                    <x-lucide-map-pin class="w-5 h-5" />
                </div>
                <div>
                    <h1 class="text-xl font-bold text-slate-900 dark:text-white tracking-tight">Log New Lake / Waterbody</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Record GPS location & waterbody information</p>
                </div>
            </div>

            <button type="button" id="btn-use-gps" onclick="useCurrentGPS()" class="inline-flex items-center gap-1.5 bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs py-2 px-3.5 rounded-xl shadow transition-colors shrink-0 cursor-pointer">
                <x-lucide-navigation class="w-3.5 h-3.5" />
                <span>Use Current GPS Location</span>
            </button>
        </div>

        <form action="{{ url('/lake') }}" method="POST" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Lake / Waterbody Name</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required placeholder="e.g. Wawa Lake, Hawk Lake, Magpie River" class="w-full h-11 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/80 text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                </div>

                <div class="space-y-1.5">
                    <label for="fishing_zone_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Fishing License Zone (FMZ)</label>
                    <select id="fishing_zone_id" name="fishing_zone_id" class="w-full h-11 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/80 text-slate-800 dark:text-slate-100 text-xs font-semibold focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                        <option value="">— Unspecified Zone —</option>
                        @if(isset($fishingZones))
                            @foreach($fishingZones as $zone)
                                <option value="{{ $zone->id }}" {{ old('fishing_zone_id', $lake->fishing_zone_id ?? '') == $zone->id ? 'selected' : '' }}>
                                    {{ $zone->code }} — {{ $zone->name }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="input-lat" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Latitude (°N)</label>
                    <input type="text" id="input-lat" name="latitude" value="{{ old('latitude', $lake->latitude) }}" placeholder="e.g. 48.0042" class="w-full h-11 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/80 text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 font-mono text-sm focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                </div>
                <div class="space-y-1.5">
                    <label for="input-lng" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Longitude (°W)</label>
                    <input type="text" id="input-lng" name="longitude" value="{{ old('longitude', $lake->longitude) }}" placeholder="e.g. -84.7712" class="w-full h-11 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/80 text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 font-mono text-sm focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="structure" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Bottom Terrain / Cover</label>
                    <input type="text" id="structure" name="structure" value="{{ old('structure') }}" placeholder="e.g. Rock/Granite, Weedline, Drop-off" class="w-full h-11 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/80 text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                </div>
                <div class="space-y-1.5">
                    <label for="max_depth" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Max Depth (ft)</label>
                    <input type="number" id="max_depth" name="max_depth" value="{{ old('max_depth') }}" placeholder="e.g. 45" class="w-full h-11 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/80 text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 font-mono text-sm focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                </div>
            </div>

            <!-- Interactive Map Location Picker -->
            <div class="space-y-2 pt-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Interactive Map Location Picker (Tap to Pin)</label>
                <p class="text-xs text-slate-500 dark:text-slate-400">Tap or click anywhere on the waterbody to drop a pin and set exact coordinates offline.</p>
                <div id="lake-picker-map" class="relative z-0 isolate w-full h-[380px] rounded-2xl border border-slate-200 dark:border-slate-700 overflow-hidden"></div>
            </div>

            <div class="pt-4 flex items-center justify-between">
                <a href="{{ url('/lake') }}" class="px-4 py-2.5 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-semibold text-xs rounded-xl border border-slate-200 dark:border-slate-700 transition-colors">Cancel</a>
                <button type="submit" class="px-6 py-2.5 bg-teal-600 hover:bg-teal-500 text-white font-bold text-xs rounded-xl shadow transition-colors cursor-pointer">Save Lake Log</button>
            </div>

        </form>

        @if (isset($errors) && $errors->any())
            <div class="bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800/80 text-rose-800 dark:text-rose-200 text-xs rounded-xl p-4 space-y-1">
                <strong class="font-bold">Please correct the errors below:</strong>
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</div>
@endsection

@section('scripts')
<script>
    let lakeMap, marker;

    document.addEventListener('DOMContentLoaded', function () {
        const latInput = document.getElementById('input-lat');
        const lngInput = document.getElementById('input-lng');
        const hasInitialCoords = Boolean(latInput.value && lngInput.value && !Number.isNaN(parseFloat(latInput.value)) && !Number.isNaN(parseFloat(lngInput.value)));
        const defaultLat = hasInitialCoords ? parseFloat(latInput.value) : 48.15;
        const defaultLng = hasInitialCoords ? parseFloat(lngInput.value) : -84.85;

        lakeMap = L.map('lake-picker-map').setView([defaultLat, defaultLng], hasInitialCoords ? 13 : 9);

        const topoLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 15,
            attribution: 'Tiles &copy; Esri, NRCan CanVec'
        }).addTo(lakeMap);

        const satLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 15,
            attribution: 'Source: Esri, Maxar'
        });

        L.control.layers({
            "🗺️ Topo / Waterbody": topoLayer,
            "🛰️ Satellite Imagery": satLayer
        }).addTo(lakeMap);

        if (hasInitialCoords) {
            marker = L.marker([defaultLat, defaultLng]).addTo(lakeMap);
            fetchNearbyLakes(defaultLat, defaultLng);
        }

        lakeMap.on('click', function (e) {
            const lat = e.latlng.lat.toFixed(6);
            const lng = e.latlng.lng.toFixed(6);

            document.getElementById('input-lat').value = lat;
            document.getElementById('input-lng').value = lng;

            if (marker) {
                marker.setLatLng(e.latlng);
            } else {
                marker = L.marker(e.latlng).addTo(lakeMap);
            }

            fetchNearbyLakes(lat, lng);
        });
    });

    let nearbyCircle;
    let nearbyMarkersGroup = [];

    function fetchNearbyLakes(lat, lng) {
        if (!lat || !lng) return;

        if (nearbyCircle) lakeMap.removeLayer(nearbyCircle);
        nearbyMarkersGroup.forEach(m => lakeMap.removeLayer(m));
        nearbyMarkersGroup = [];

        nearbyCircle = L.circle([lat, lng], {
            color: '#0d9488',
            fillColor: '#0d9488',
            fillOpacity: 0.08,
            radius: 3218.68
        }).addTo(lakeMap);

        fetch(`/api/v1/lakes/nearby?lat=${lat}&lng=${lng}&radius=2`, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        })
            .then(res => res.json())
            .then(resData => {
                if (resData && resData.data && resData.data.length > 0) {
                    resData.data.forEach(function (nLake) {
                        if (nLake.latitude && nLake.longitude) {
                            const nMarker = L.circleMarker([nLake.latitude, nLake.longitude], {
                                radius: 8,
                                fillColor: "#10b981",
                                color: "#ffffff",
                                weight: 2,
                                opacity: 1,
                                fillOpacity: 0.9
                            }).addTo(lakeMap);

                            nMarker.bindPopup(
                                "<b>🏞️ " + nLake.name + "</b><br>" +
                                "📍 " + nLake.distance + " miles away<br>" +
                                "<a href='/lake/" + nLake.id + "' target='_blank' class='btn btn-sm btn-outline-success mt-1'>View Lake ↗</a>"
                            );
                            nearbyMarkersGroup.push(nMarker);
                        }
                    });
                }
            })
            .catch(err => console.error('Error fetching nearby lakes:', err));
    }

    function useCurrentGPS() {
        if (!navigator.geolocation) {
            alert('Hardware GPS is not supported on this browser.');
            return;
        }

        const btn = document.getElementById('btn-use-gps');
        btn.innerText = '📡 Querying GPS...';
        btn.disabled = true;

        navigator.geolocation.getCurrentPosition(
            (position) => {
                const lat = position.coords.latitude.toFixed(6);
                const lng = position.coords.longitude.toFixed(6);

                document.getElementById('input-lat').value = lat;
                document.getElementById('input-lng').value = lng;

                const latLng = [lat, lng];
                lakeMap.setView(latLng, 13);

                if (marker) {
                    marker.setLatLng(latLng);
                } else {
                    marker = L.marker(latLng).addTo(lakeMap);
                }

                fetchNearbyLakes(lat, lng);

                btn.innerText = '✅ GPS Acquired!';
                setTimeout(() => {
                    btn.innerText = 'Use Current GPS Location';
                    btn.disabled = false;
                }, 2000);
            },
            (error) => {
                console.error(error);
                alert('Could not acquire GPS position. Ensure location services are enabled.');
                btn.innerText = 'Use Current GPS Location';
                btn.disabled = false;
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
    }
</script>
@endsection
