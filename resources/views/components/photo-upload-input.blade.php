@props([
    'name' => 'photos[]',
    'id' => 'photo-uploader-' . uniqid(),
    'multiple' => true,
    'label' => 'Optional Photos',
    'hint' => 'Take or upload photos. Automatically compressed for offline speed.',
    'directCamera' => true,
])

<div id="{{ $id }}" class="space-y-2.5">
    <div class="flex items-center justify-between">
        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">
            {{ $label }}
        </label>
        <span class="photo-status-text text-[11px] text-teal-600 dark:text-teal-400 font-medium hidden"></span>
    </div>

    <!-- Drop & Select Zone -->
    <div class="photo-drop-zone border-2 border-dashed border-slate-200 dark:border-slate-700 hover:border-teal-400 dark:hover:border-teal-500 bg-slate-50/50 dark:bg-slate-950/60 hover:bg-teal-50/20 dark:hover:bg-teal-950/30 rounded-2xl p-5 text-center transition-all cursor-pointer relative group">
        <input 
            type="file" 
            name="{{ $name }}" 
            accept="image/*" 
            {{ $multiple ? 'multiple' : '' }} 
            class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
        >

        <div class="space-y-2 pointer-events-none">
            <div class="w-10 h-10 rounded-xl bg-white dark:bg-slate-900 text-slate-400 group-hover:text-teal-600 dark:group-hover:text-teal-400 group-hover:bg-teal-50 dark:group-hover:bg-teal-950/50 shadow-xs border border-slate-200/80 dark:border-slate-700 group-hover:border-teal-200 dark:group-hover:border-teal-700 flex items-center justify-center mx-auto transition-colors">
                <x-lucide-camera class="w-5 h-5" />
            </div>
            <div>
                <p class="text-xs font-bold text-slate-700 dark:text-slate-200 group-hover:text-teal-900 dark:group-hover:text-teal-300">
                    Click to browse or take photo
                </p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">{{ $hint }}</p>
            </div>
        </div>
    </div>

    <!-- Live Preview Grid -->
    <div class="photo-preview-grid grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-2.5 hidden">
        <!-- Javascript renders preview cards here -->
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof window.initPhotoUploader === 'function') {
            window.initPhotoUploader('{{ $id }}', {
                maxWidth: 1600,
                maxHeight: 1600,
                quality: 0.82
            });
        }
    });
</script>
