@props([
    'interval' => 3800,
    'label' => 'Featured items',
    'gapClass' => 'gap-5 sm:gap-6',
])

<div
    data-horizontal-slider
    role="region"
    aria-label="{{ $label }}"
    class="relative group/slider mt-8"
    x-data="{
        paused: false,
        inView: false,
        dragging: false,
        dragMoved: false,
        startX: 0,
        startScrollLeft: 0,
        canPrev: false,
        canNext: true,
        timer: null,
        observer: null,
        init() {
            const track = this.$refs.track;
            if (!track) return;

            this.updateEdges();

            if ('IntersectionObserver' in window) {
                this.observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        this.inView = entry.isIntersecting;
                    });
                }, { threshold: 0.15 });
                this.observer.observe(this.$el);
            } else {
                this.inView = true;
            }

            const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (!reduceMotion && {{ (int) $interval }} > 0) {
                this.timer = setInterval(() => {
                    if (!this.paused && this.inView && !this.dragging && !document.hidden) {
                        this.slideNext(true);
                    }
                }, {{ (int) $interval }});
            }
        },
        destroy() {
            if (this.timer) clearInterval(this.timer);
            if (this.observer) this.observer.disconnect();
        },
        stepSize() {
            const track = this.$refs.track;
            if (!track || !track.firstElementChild) return 320;
            const first = track.firstElementChild;
            const style = window.getComputedStyle(track);
            const gap = parseFloat(style.columnGap || style.gap || '20') || 20;
            return Math.max(200, first.getBoundingClientRect().width + gap);
        },
        updateEdges() {
            const track = this.$refs.track;
            if (!track) return;
            this.canPrev = track.scrollLeft > 4;
            this.canNext = (track.scrollLeft + track.clientWidth) < (track.scrollWidth - 8);
        },
        slideNext(loop = false) {
            const track = this.$refs.track;
            if (!track || track.scrollWidth <= track.clientWidth + 4) return;
            const atEnd = (track.scrollLeft + track.clientWidth) >= (track.scrollWidth - 8);
            if (atEnd) {
                if (loop) {
                    track.scrollTo({ left: 0, behavior: 'smooth' });
                }
            } else {
                track.scrollBy({ left: this.stepSize(), behavior: 'smooth' });
            }
        },
        slidePrev() {
            const track = this.$refs.track;
            if (!track || track.scrollWidth <= track.clientWidth + 4) return;
            if (track.scrollLeft <= 8) {
                track.scrollTo({ left: track.scrollWidth, behavior: 'smooth' });
            } else {
                track.scrollBy({ left: -this.stepSize(), behavior: 'smooth' });
            }
        },
        onMouseDown(e) {
            if (e.button !== 0) return;
            const track = this.$refs.track;
            if (!track) return;
            this.dragging = true;
            this.dragMoved = false;
            this.startX = e.pageX - track.offsetLeft;
            this.startScrollLeft = track.scrollLeft;
        },
        onMouseMove(e) {
            if (!this.dragging) return;
            const track = this.$refs.track;
            if (!track) return;
            const x = e.pageX - track.offsetLeft;
            const delta = x - this.startX;
            if (Math.abs(delta) > 6) {
                this.dragMoved = true;
                e.preventDefault();
                track.scrollLeft = this.startScrollLeft - delta;
            }
        },
        onMouseUp() {
            this.dragging = false;
            setTimeout(() => { this.dragMoved = false; }, 60);
        },
        onClickCapture(e) {
            if (this.dragMoved) {
                e.preventDefault();
                e.stopPropagation();
            }
        }
    }"
    @mouseenter="paused = true"
    @mouseleave="paused = false; onMouseUp()"
    @focusin="paused = true"
    @focusout="paused = false"
    @touchstart.passive="paused = true"
    @touchend.passive="setTimeout(() => { paused = false; }, 2500)"
>
    <div
        x-ref="track"
        @scroll.passive="updateEdges()"
        @mousedown="onMouseDown($event)"
        @mousemove="onMouseMove($event)"
        @mouseup="onMouseUp()"
        @click.capture="onClickCapture($event)"
        :class="dragging ? 'cursor-grabbing select-none' : 'cursor-grab sm:cursor-default'"
        class="flex {{ $gapClass }} overflow-x-auto scroll-smooth snap-x snap-mandatory pp-no-scrollbar pb-2"
    >
        {{ $slot }}
    </div>

    <button
        type="button"
        @click="slidePrev()"
        aria-label="Slide left — previous {{ $label }}"
        class="hidden sm:flex absolute left-0 top-1/2 -translate-y-1/2 -translate-x-3 lg:-translate-x-4 z-10 h-10 w-10 items-center justify-center rounded-full border border-emerald-900/15 bg-white/95 text-emerald-950 hover:bg-amber-600 hover:border-amber-600 hover:text-white shadow-md backdrop-blur-xs transition cursor-pointer"
    >
        &larr;
    </button>

    <button
        type="button"
        @click="slideNext(true)"
        aria-label="Slide right to left — next {{ $label }}"
        class="hidden sm:flex absolute right-0 top-1/2 -translate-y-1/2 translate-x-3 lg:translate-x-4 z-10 h-10 w-10 items-center justify-center rounded-full border border-emerald-900/15 bg-white/95 text-emerald-950 hover:bg-amber-600 hover:border-amber-600 hover:text-white shadow-md backdrop-blur-xs transition cursor-pointer"
    >
        &rarr;
    </button>
</div>
