@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 sm:p-8 shadow-sm border border-slate-200/80 dark:border-slate-800 space-y-6">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-teal-500/10 dark:bg-teal-500/20 border border-teal-500/30 text-teal-600 dark:text-teal-400 flex items-center justify-center shrink-0">
                    <x-lucide-plus-circle class="w-5 h-5" />
                </div>
                <div>
                    <h1 class="text-xl font-bold text-slate-900 dark:text-white tracking-tight">Create Logbook Record</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Log a new catch entry</p>
                </div>
            </div>
            <a href="/record" class="text-xs font-semibold text-slate-500 dark:text-slate-300 hover:text-slate-700 dark:hover:text-white bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 transition-colors">Cancel</a>
        </div>

        @if($record->exists || request()->filled('record'))
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 bg-teal-50/90 dark:bg-teal-950/40 border border-teal-200/80 dark:border-teal-800/60 rounded-xl text-xs text-teal-900 dark:text-teal-200 shadow-sm">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-teal-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                        <x-lucide-clipboard-check class="w-4 h-4" />
                    </div>
                    <div>
                        <span class="font-bold">Paper Logbook Fast Mode:</span>
                        <span class="text-teal-700 dark:text-teal-300 ml-1">Retained Angler, Lake, Species, Lure & Date from previous entry.</span>
                    </div>
                </div>
                <a href="{{ url('/record/create') }}" class="px-3 py-1.5 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-[11px] rounded-lg border border-slate-200 dark:border-slate-700 shadow-sm transition-colors text-center shrink-0">
                    Clear Defaults
                </a>
            </div>
        @endif

        <form action="{{ url('/record') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="anglers_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Angler</label>
                    <select id="anglers_id" name="anglers_id" class="w-full h-11 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/80 text-slate-800 dark:text-slate-100 text-sm focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                        @foreach($anglers as $val => $label)
                            <option value="{{ $val }}" {{ (old('anglers_id', $record->anglers_id) == $val) ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label for="lakes_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Lake / Water</label>
                    <select id="lakes_id" name="lakes_id" class="w-full h-11 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/80 text-slate-800 dark:text-slate-100 text-sm focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                        @foreach($lakes as $val => $label)
                            <option value="{{ $val }}" {{ (old('lakes_id', $record->lakes_id) == $val) ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="fish_breeds_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Fish Species</label>
                    <select id="fish_breeds_id" name="fish_breeds_id" class="w-full h-11 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/80 text-slate-800 dark:text-slate-100 text-sm focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                        @foreach($fishes as $val => $label)
                            <option value="{{ $val }}" {{ (old('fish_breeds_id', $record->fish_breeds_id) == $val) ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                
                <div class="space-y-1.5">
                    <label for="lures_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Lure / Bait (Optional)</label>
                    <livewire:ui.lure-selector name="lures_id" :selected-id="old('lures_id', $record->lures_id)" />
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="caught" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Catch Date</label>
                    <input type="date" id="caught" name="caught" value="{{ old('caught', $record->caught ? ($record->caught instanceof \DateTimeInterface ? $record->caught->format('Y-m-d') : substr((string)$record->caught, 0, 10)) : date('Y-m-d')) }}" class="w-full h-11 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/80 text-slate-800 dark:text-slate-100 text-sm focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                </div>

                <div class="space-y-1.5">
                    <label for="weight" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Weight (lbs)</label>
                    <input type="text" id="weight" name="weight" value="{{ old('weight') }}" placeholder="e.g. 4.25" class="w-full h-11 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/80 text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 font-mono text-sm focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="length" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Length (in)</label>
                    <input type="text" id="length" name="length" value="{{ old('length') }}" placeholder="e.g. 19.5" class="w-full h-11 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/80 text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 font-mono text-sm focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                </div>

                <div class="space-y-1.5">
                    <label for="temperature" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Water Temp (°F)</label>
                    <input type="text" id="temperature" name="temperature" value="{{ old('temperature') }}" placeholder="e.g. 68" class="w-full h-11 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/80 text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 font-mono text-sm focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                </div>
            </div>

            <div class="space-y-2 pt-1 border-t border-slate-100 dark:border-slate-800">
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Exact Catch GPS Pinpoint (Optional)</label>
                    <button type="button" onclick="acquireDeviceGPS()" class="text-xs font-bold text-teal-600 dark:text-teal-300 hover:text-teal-700 dark:hover:text-teal-200 bg-teal-50 dark:bg-teal-950/50 px-2.5 py-1 rounded-lg border border-teal-200 dark:border-teal-800/80 transition-colors cursor-pointer">📡 Query Device GPS</button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="latitude" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Latitude (°N)</label>
                        <input type="text" id="latitude" name="latitude" value="{{ old('latitude') }}" placeholder="e.g. 48.012345" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/80 text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 font-mono text-xs focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                    </div>
                    <div class="space-y-1.5">
                        <label for="longitude" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Longitude (°W)</label>
                        <input type="text" id="longitude" name="longitude" value="{{ old('longitude') }}" placeholder="e.g. -84.821945" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/80 text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 font-mono text-xs focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                    </div>
                </div>
            </div>

            <div class="space-y-1.5 pt-1">
                <label for="released" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Released</label>
                <select id="released" name="released" class="w-full h-11 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/80 text-slate-800 dark:text-slate-100 text-sm focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500">
                    <option value="0" {{ old('released') == '0' ? 'selected' : '' }}>No (Kept)</option>
                    <option value="1" {{ old('released') == '1' ? 'selected' : '' }}>Yes (Released)</option>
                </select>
            </div>

            <!-- Optional Catch Photos Upload Component -->
            <div class="pt-2 border-t border-slate-100 dark:border-slate-800">
                <x-photo-upload-input 
                    name="photos[]" 
                    id="record-create-photos" 
                    label="Optional Catch Photos" 
                    hint="Take a picture on the boat or select from album. Auto-compressed for offline speed." 
                />
            </div>

            <div class="pt-4">
                <button type="submit" class="w-full py-3 bg-teal-600 hover:bg-teal-500 text-white font-bold text-sm rounded-xl shadow transition-colors cursor-pointer">Create Record</button>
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
    function acquireDeviceGPS() {
        if (!window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
            alert('🔒 Browsers block GPS on HTTP over LAN.\n\nTo enable GPS on your mobile device:\n1. Use HTTPS or localhost, OR\n2. In Chrome on mobile, visit chrome://flags/#unsafely-treat-insecure-origin-as-secure and add http://' + location.hostname);
            return;
        }

        if (!navigator.geolocation) {
            alert('Hardware GPS is not supported on this browser.');
            return;
        }
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                document.getElementById('latitude').value = pos.coords.latitude.toFixed(6);
                document.getElementById('longitude').value = pos.coords.longitude.toFixed(6);
            },
            (err) => {
                alert('Could not acquire GPS position: ' + (err.message || 'Permission denied. Ensure HTTPS or Chrome flags allow location.'));
            },
            { enableHighAccuracy: true, timeout: 8000, maximumAge: 0 }
        );
    }
</script>
@endsection
