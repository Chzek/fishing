<div x-data="mediaLightbox()"
     x-init="init()"
     @open-media-lightbox.window="open($event.detail)"
     @keydown.window="handleKeydown($event)"
     x-show="isOpen"
     x-cloak
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     data-testid="media-lightbox-overlay"
     role="dialog"
     aria-modal="true"
     aria-label="Media Lightbox"
     class="fixed inset-0 z-[2000] flex flex-col select-none overflow-hidden bg-slate-100/95 dark:bg-slate-950/95 text-slate-900 dark:text-slate-100 backdrop-blur-md">

    <!-- Top Theater Bar -->
    <div class="shrink-0 px-3 sm:px-4 py-2.5 bg-white/95 dark:bg-slate-950/95 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2 z-20">
        <!-- Left: Counter & Context Badge -->
        <div class="flex items-center gap-2 min-w-0">
            <span data-testid="media-lightbox-counter"
                  x-text="items.length > 0 ? (activeIndex + 1) + ' / ' + items.length : '0 / 0'"
                  class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-700/80 font-mono text-xs font-bold text-slate-800 dark:text-slate-100 tabular-nums shrink-0"></span>
            <span x-text="context"
                  :class="contextPillClass()"
                  class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold border shrink-0"></span>
        </div>

        <!-- Right: Zoom, Reset, HUD Toggle, Download & Close -->
        <div class="flex items-center gap-1.5 shrink-0">
            <div class="inline-flex items-center rounded-xl bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-0.5">
                <button type="button"
                        data-testid="media-lightbox-zoom-out"
                        @click="zoomOut()"
                        :disabled="zoom <= 1"
                        title="Zoom out (-)"
                        aria-label="Zoom out"
                        class="w-8 h-8 flex items-center justify-center rounded-lg text-slate-700 dark:text-slate-300 hover:text-slate-950 dark:hover:text-white hover:bg-white dark:hover:bg-slate-800 transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                    <x-lucide-zoom-out class="w-4 h-4" />
                </button>
                <button type="button"
                        data-testid="media-lightbox-zoom-level"
                        @click="cycleZoom()"
                        x-text="zoomLabel"
                        title="Cycle zoom (1× / 2× / 3×)"
                        aria-label="Cycle zoom level"
                        class="px-2 h-8 flex items-center justify-center rounded-lg font-mono text-xs font-bold text-teal-700 dark:text-teal-300 hover:bg-white dark:hover:bg-slate-800 transition-colors cursor-pointer tabular-nums min-w-[44px]"></button>
                <button type="button"
                        data-testid="media-lightbox-zoom-in"
                        @click="zoomIn()"
                        :disabled="zoom >= 3"
                        title="Zoom in (+)"
                        aria-label="Zoom in"
                        class="w-8 h-8 flex items-center justify-center rounded-lg text-slate-700 dark:text-slate-300 hover:text-slate-950 dark:hover:text-white hover:bg-white dark:hover:bg-slate-800 transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                    <x-lucide-zoom-in class="w-4 h-4" />
                </button>
            </div>

            <button type="button"
                    data-testid="media-lightbox-zoom-reset"
                    x-show="zoom > 1"
                    @click="resetZoom()"
                    title="Reset zoom (0)"
                    class="px-2.5 h-9 rounded-xl bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-800 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer">
                Reset
            </button>

            <button type="button"
                    data-testid="media-lightbox-hud-toggle"
                    @click="hudVisible = !hudVisible"
                    :aria-pressed="hudVisible ? 'true' : 'false'"
                    title="Toggle info overlay (I)"
                    aria-label="Toggle info overlay"
                    :class="hudVisible
                        ? 'bg-teal-500/15 dark:bg-teal-500/20 border-teal-500/50 text-teal-700 dark:text-teal-300'
                        : 'bg-white dark:bg-slate-900 border-slate-300 dark:border-slate-800 text-slate-600 dark:text-slate-400 hover:text-slate-950 dark:hover:text-white'"
                    class="w-9 h-9 flex items-center justify-center rounded-xl border transition-colors cursor-pointer">
                <x-lucide-info class="w-4 h-4" />
            </button>

            <a :href="currentItem?.src || '#'"
               download
               target="_blank"
               rel="noopener"
               title="Download / open full-resolution image"
               aria-label="Download full-resolution image"
               class="hidden sm:flex w-9 h-9 items-center justify-center rounded-xl bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-800 text-slate-700 dark:text-slate-300 hover:text-slate-950 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                <x-lucide-download class="w-4 h-4" />
            </a>

            <button type="button"
                    data-testid="media-lightbox-close"
                    @click="close()"
                    title="Close (Esc)"
                    aria-label="Close lightbox"
                    class="w-9 h-9 flex items-center justify-center rounded-xl bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-800 dark:text-slate-200 hover:text-white hover:bg-rose-600 dark:hover:bg-rose-600/90 hover:border-rose-600 transition-colors cursor-pointer">
                <x-lucide-x class="w-4 h-4" />
            </button>
        </div>
    </div>

    <!-- Center Interactive Media Stage -->
    <div x-ref="stage"
         @dblclick="handleDoubleClick($event)"
         @wheel.prevent="handleWheel($event)"
         @pointerdown="handlePointerDown($event)"
         @pointermove="handlePointerMove($event)"
         @pointerup="handlePointerUp($event)"
         @pointercancel="handlePointerCancel()"
         :class="zoom > 1 ? (dragging ? 'cursor-grabbing' : 'cursor-grab') : 'cursor-zoom-in'"
         class="relative flex-1 min-h-0 flex items-center justify-center overflow-hidden bg-slate-200/75 dark:bg-slate-950 touch-none">

        <!-- Zoom & Pan Wrapper -->
        <div :style="panTransformStyle"
             class="flex items-center justify-center w-full h-full p-3 sm:p-6 will-change-transform">
            <img data-testid="media-lightbox-image"
                 :src="currentItem?.src || ''"
                 :alt="currentItem?.title || 'Media preview'"
                 draggable="false"
                 class="max-w-full max-h-full object-contain rounded-xl shadow-2xl ring-1 ring-slate-900/10 dark:ring-white/10 select-none pointer-events-none" />
        </div>

        <!-- Previous / Next Carousel Chevrons -->
        <button type="button"
                data-testid="media-lightbox-prev"
                x-show="items.length > 1"
                @click.stop="prev()"
                aria-label="Previous photo"
                class="absolute left-2.5 sm:left-4 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-white/90 hover:bg-white dark:bg-slate-900/90 dark:hover:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-800 dark:text-slate-100 flex items-center justify-center shadow-xl backdrop-blur-sm transition-colors cursor-pointer z-10">
            <x-lucide-chevron-left class="w-5 h-5" />
        </button>

        <button type="button"
                data-testid="media-lightbox-next"
                x-show="items.length > 1"
                @click.stop="next()"
                aria-label="Next photo"
                class="absolute right-2.5 sm:right-4 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-white/90 hover:bg-white dark:bg-slate-900/90 dark:hover:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-800 dark:text-slate-100 flex items-center justify-center shadow-xl backdrop-blur-sm transition-colors cursor-pointer z-10">
            <x-lucide-chevron-right class="w-5 h-5" />
        </button>

        <!-- Zoom / Gesture Hint Chip -->
        <div :class="hudVisible ? 'opacity-100' : 'opacity-0 pointer-events-none'"
             x-text="zoom > 1 ? 'Zoomed ' + zoomLabel + ' · Drag to pan · Double-click to reset' : 'Double-click to zoom · Swipe or ← → to browse'"
             class="transition-opacity duration-200 pointer-events-none absolute top-3 left-1/2 -translate-x-1/2 px-3 py-1 rounded-full bg-white/90 dark:bg-slate-900/85 border border-slate-200 dark:border-slate-700/80 text-xs font-medium text-slate-700 dark:text-slate-300 shadow-sm backdrop-blur-sm whitespace-nowrap z-10"></div>

        <!-- Floating Telemetry HUD -->
        <div data-testid="media-lightbox-hud"
             :class="hudVisible ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-4 pointer-events-none'"
             class="transition-all duration-200 absolute bottom-3 inset-x-3 sm:inset-x-5 z-10">
            <div class="max-w-4xl mx-auto rounded-2xl bg-white/90 dark:bg-slate-900/90 backdrop-blur-md border border-slate-200/90 dark:border-slate-700/80 shadow-2xl px-4 py-3 space-y-2">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 x-text="currentItem?.title || ''" class="text-sm font-bold text-slate-900 dark:text-white leading-snug"></h3>
                            <span x-show="currentItem?.badge"
                                  x-text="currentItem?.badge || ''"
                                  :class="badgeClass(currentItem?.badgeVariant)"
                                  class="px-2 py-0.5 rounded-full text-xs font-bold border"></span>
                        </div>
                        <p x-show="currentItem?.caption"
                           x-text="currentItem?.caption || ''"
                           class="text-xs text-slate-600 dark:text-slate-300 mt-0.5"></p>
                    </div>
                    <a x-show="currentItem?.ctaUrl"
                       :href="currentItem?.ctaUrl || '#'"
                       x-text="currentItem?.ctaLabel || 'Open →'"
                       class="shrink-0 px-3 py-1.5 rounded-xl text-xs font-bold bg-teal-500/15 hover:bg-teal-500/25 dark:bg-teal-500/20 dark:hover:bg-teal-500/30 border border-teal-500/40 text-teal-800 dark:text-teal-200 transition-colors"></a>
                </div>

                <div x-show="currentItem?.pills && currentItem.pills.length > 0" class="flex flex-wrap items-center gap-1.5">
                    <template x-for="(pill, pIdx) in (currentItem?.pills || [])" :key="pIdx">
                        <span x-text="pill"
                              class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-950/80 border border-slate-200 dark:border-slate-700/80 text-xs font-medium text-slate-700 dark:text-slate-200 whitespace-nowrap"></span>
                    </template>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Thumbnail Strip -->
    <div data-testid="media-lightbox-thumbs"
         x-show="items.length > 1"
         :class="hudVisible ? 'opacity-100' : 'opacity-0 pointer-events-none'"
         class="transition-opacity duration-200 shrink-0 bg-white/95 dark:bg-slate-950/95 border-t border-slate-200 dark:border-slate-800 px-3 py-2.5 z-20">
        <div class="flex items-center justify-center gap-2 overflow-x-auto py-0.5">
            <template x-for="(item, idx) in items" :key="idx">
                <button type="button"
                        :data-testid="'media-lightbox-thumb-' + idx"
                        @click="goTo(idx)"
                        :aria-label="'View photo ' + (idx + 1)"
                        :class="idx === activeIndex ? activeThumbClass() : 'border-slate-300 dark:border-slate-700 opacity-60 hover:opacity-100'"
                        class="relative w-16 h-12 rounded-lg overflow-hidden border transition-all shrink-0 cursor-pointer bg-slate-200 dark:bg-slate-900 focus:outline-none">
                    <img :src="item.src" :alt="item.title || 'Thumbnail'" class="w-full h-full object-cover" />
                </button>
            </template>
        </div>
    </div>
</div>

@once
<script>
    window.__mediaLightboxOpen = window.__mediaLightboxOpen || false;

    window.openMediaLightbox = function (detail) {
        if (!detail || !Array.isArray(detail.items) || detail.items.length === 0) {
            return;
        }
        window.dispatchEvent(new CustomEvent('open-media-lightbox', { detail }));
    };

    window.openPhotoLightbox = function (src, caption = '') {
        if (!src) {
            return;
        }
        window.openMediaLightbox({
            items: [{
                src: src,
                title: caption || 'Photo',
                caption: '',
                pills: [],
            }],
            index: 0,
            context: 'Photo Viewer',
            theme: 'teal',
        });
    };

    function mediaLightbox() {
        const ZOOM_STEPS = [1, 2, 3];

        return {
            isOpen: false,
            items: [],
            activeIndex: 0,
            context: 'Media Gallery',
            theme: 'teal',
            onIndexChange: null,
            zoom: 1,
            panX: 0,
            panY: 0,
            hudVisible: true,
            dragging: false,
            pointerStartX: 0,
            pointerStartY: 0,
            panStartX: 0,
            panStartY: 0,

            init() {
                this.$watch('isOpen', (val) => {
                    window.__mediaLightboxOpen = !!val;
                    document.body.classList.toggle('overflow-hidden', !!val);
                });
            },

            get currentItem() {
                return this.items[this.activeIndex] || null;
            },

            get zoomLabel() {
                return `${Number.isInteger(this.zoom) ? this.zoom : this.zoom.toFixed(1)}×`;
            },

            get panTransformStyle() {
                const transition = this.dragging ? 'none' : 'transform 180ms ease-out';
                return `transition: ${transition}; transform: translate3d(${this.panX}px, ${this.panY}px, 0) scale(${this.zoom});`;
            },

            open(detail) {
                if (!detail || !Array.isArray(detail.items) || detail.items.length === 0) {
                    return;
                }
                this.items = detail.items;
                const requestedIndex = parseInt(detail.index ?? 0, 10);
                this.activeIndex = Number.isNaN(requestedIndex)
                    ? 0
                    : Math.max(0, Math.min(this.items.length - 1, requestedIndex));
                this.context = detail.context || 'Media Gallery';
                this.theme = detail.theme === 'amber' ? 'amber' : 'teal';
                this.onIndexChange = typeof detail.onIndexChange === 'function' ? detail.onIndexChange : null;
                this.hudVisible = true;
                this.resetZoom();
                this.isOpen = true;
            },

            close() {
                this.isOpen = false;
                this.dragging = false;
                this.resetZoom();
            },

            goTo(index) {
                if (this.items.length === 0) {
                    return;
                }
                this.activeIndex = (index + this.items.length) % this.items.length;
                this.resetZoom();
                if (this.onIndexChange) {
                    this.onIndexChange(this.activeIndex);
                }
            },

            next() {
                if (this.items.length > 1) {
                    this.goTo(this.activeIndex + 1);
                }
            },

            prev() {
                if (this.items.length > 1) {
                    this.goTo(this.activeIndex - 1);
                }
            },

            clampPan() {
                if (this.zoom <= 1) {
                    this.panX = 0;
                    this.panY = 0;
                    return;
                }
                const stage = this.$refs.stage;
                if (!stage) {
                    return;
                }
                const rect = stage.getBoundingClientRect();
                const maxX = Math.max(0, (rect.width * (this.zoom - 1)) / 2);
                const maxY = Math.max(0, (rect.height * (this.zoom - 1)) / 2);
                this.panX = Math.max(-maxX, Math.min(maxX, this.panX));
                this.panY = Math.max(-maxY, Math.min(maxY, this.panY));
            },

            setZoom(nextZoom) {
                this.zoom = Math.max(1, Math.min(3, Math.round(nextZoom * 10) / 10));
                if (this.zoom <= 1) {
                    this.panX = 0;
                    this.panY = 0;
                } else {
                    this.clampPan();
                }
            },

            zoomIn() {
                const next = ZOOM_STEPS.find((z) => z > this.zoom) ?? 3;
                this.setZoom(next);
            },

            zoomOut() {
                const prev = [...ZOOM_STEPS].reverse().find((z) => z < this.zoom) ?? 1;
                this.setZoom(prev);
            },

            cycleZoom() {
                const idx = ZOOM_STEPS.indexOf(this.zoom);
                this.setZoom(ZOOM_STEPS[(idx + 1) % ZOOM_STEPS.length]);
            },

            resetZoom() {
                this.zoom = 1;
                this.panX = 0;
                this.panY = 0;
            },

            handleDoubleClick(e) {
                if (e.target.closest('button') || e.target.closest('a') || e.target.closest('[data-testid="media-lightbox-hud"]')) {
                    return;
                }
                this.setZoom(this.zoom > 1 ? 1 : 2);
            },

            handleWheel(e) {
                if (!this.isOpen) {
                    return;
                }
                if (e.deltaY < 0) {
                    this.setZoom(this.zoom + 0.5);
                } else {
                    this.setZoom(this.zoom - 0.5);
                }
            },

            handlePointerDown(e) {
                if (e.target.closest('button') || e.target.closest('a') || e.target.closest('[data-testid="media-lightbox-hud"]')) {
                    return;
                }
                this.dragging = true;
                this.pointerStartX = e.clientX;
                this.pointerStartY = e.clientY;
                this.panStartX = this.panX;
                this.panStartY = this.panY;
                if (e.currentTarget && e.currentTarget.setPointerCapture) {
                    try {
                        e.currentTarget.setPointerCapture(e.pointerId);
                    } catch (_) {}
                }
            },

            handlePointerMove(e) {
                if (!this.dragging || this.zoom <= 1) {
                    return;
                }
                this.panX = this.panStartX + (e.clientX - this.pointerStartX);
                this.panY = this.panStartY + (e.clientY - this.pointerStartY);
                this.clampPan();
            },

            handlePointerUp(e) {
                if (!this.dragging) {
                    return;
                }
                const dx = e.clientX - this.pointerStartX;
                this.dragging = false;
                if (e.currentTarget && e.currentTarget.releasePointerCapture) {
                    try {
                        e.currentTarget.releasePointerCapture(e.pointerId);
                    } catch (_) {}
                }
                if (this.zoom <= 1 && Math.abs(dx) > 50 && this.items.length > 1) {
                    if (dx < 0) {
                        this.next();
                    } else {
                        this.prev();
                    }
                } else {
                    this.clampPan();
                }
            },

            handlePointerCancel() {
                this.dragging = false;
                this.clampPan();
            },

            handleKeydown(e) {
                if (!this.isOpen) {
                    return;
                }
                const tag = document.activeElement?.tagName;
                if (['INPUT', 'TEXTAREA', 'SELECT'].includes(tag)) {
                    return;
                }
                if (e.key === 'Escape') {
                    e.preventDefault();
                    this.close();
                } else if (e.key === 'ArrowRight') {
                    e.preventDefault();
                    this.next();
                } else if (e.key === 'ArrowLeft') {
                    e.preventDefault();
                    this.prev();
                } else if (e.key === 'i' || e.key === 'I') {
                    e.preventDefault();
                    this.hudVisible = !this.hudVisible;
                } else if (e.key === '+' || e.key === '=') {
                    e.preventDefault();
                    this.zoomIn();
                } else if (e.key === '-') {
                    e.preventDefault();
                    this.zoomOut();
                } else if (e.key === '0') {
                    e.preventDefault();
                    this.resetZoom();
                }
            },

            contextPillClass() {
                if (this.theme === 'amber') {
                    return 'bg-amber-50 dark:bg-amber-500/15 border-amber-200 dark:border-amber-400/40 text-amber-800 dark:text-amber-200';
                }
                return 'bg-teal-50 dark:bg-teal-500/15 border-teal-200 dark:border-teal-400/40 text-teal-800 dark:text-teal-200';
            },

            activeThumbClass() {
                if (this.theme === 'amber') {
                    return 'ring-2 ring-amber-500 dark:ring-amber-400 border-amber-500 dark:border-amber-400 opacity-100';
                }
                return 'ring-2 ring-teal-500 dark:ring-teal-400 border-teal-500 dark:border-teal-400 opacity-100';
            },

            badgeClass(variant) {
                switch (variant) {
                    case 'emerald':
                        return 'bg-emerald-50 dark:bg-emerald-500/20 border-emerald-200 dark:border-emerald-400/40 text-emerald-800 dark:text-emerald-200';
                    case 'amber':
                        return 'bg-amber-50 dark:bg-amber-500/20 border-amber-200 dark:border-amber-400/40 text-amber-800 dark:text-amber-200';
                    case 'teal':
                        return 'bg-teal-50 dark:bg-teal-500/20 border-teal-200 dark:border-teal-400/40 text-teal-800 dark:text-teal-200';
                    case 'sky':
                        return 'bg-sky-50 dark:bg-sky-500/20 border-sky-200 dark:border-sky-400/40 text-sky-800 dark:text-sky-200';
                    default:
                        return 'bg-slate-100 dark:bg-slate-800/80 border-slate-300 dark:border-slate-600/80 text-slate-700 dark:text-slate-200';
                }
            },
        };
    }
</script>
@endonce
