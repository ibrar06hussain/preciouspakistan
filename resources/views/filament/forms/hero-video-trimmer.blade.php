@php
    $statePath = $getStatePath();
    $slidePrefix = preg_replace('/\.video_trimmer_preview$/', '', $statePath);
@endphp

<div
    x-data="{
        duration: 0,
        currentTime: 0,
        videoUrl() {
            const raw = $wire.get(@js($slidePrefix . '.video_url'));
            if (!raw) return null;
            const first = Array.isArray(raw) ? raw[0] : (typeof raw === 'object' ? Object.values(raw)[0] : raw);
            if (!first || typeof first !== 'string') return null;
            if (first.startsWith('http://') || first.startsWith('https://') || first.startsWith('/')) return first;
            return '/storage/uploads/' + first.replace(/^\/+/, '');
        },
        syncPlayback() {
            const v = this.$refs.previewVideo;
            if (!v) return;
            const muted = Boolean($wire.get(@js($slidePrefix . '.mute_audio')));
            const vol = Number($wire.get(@js($slidePrefix . '.volume')) ?? 0);
            v.muted = muted;
            v.volume = muted ? 0 : Math.max(0, Math.min(1, vol / 100));
        },
        onTimeUpdate() {
            const v = this.$refs.previewVideo;
            if (!v) return;
            this.currentTime = Number(v.currentTime.toFixed(1));
            const start = Number($wire.get(@js($slidePrefix . '.trim_start')) ?? 0);
            const end = Number($wire.get(@js($slidePrefix . '.trim_end')) ?? 0);
            if (end > start && v.currentTime >= end) {
                v.currentTime = start;
            }
        },
        setStartFromCurrent() {
            const v = this.$refs.previewVideo;
            if (!v) return;
            $wire.set(@js($slidePrefix . '.trim_start'), Number(v.currentTime.toFixed(1)));
        },
        setEndFromCurrent() {
            const v = this.$refs.previewVideo;
            if (!v) return;
            $wire.set(@js($slidePrefix . '.trim_end'), Number(v.currentTime.toFixed(1)));
        }
    }"
    x-init="$nextTick(() => syncPlayback())"
    class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-3"
>
    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-700">
        <span class="font-semibold">Interactive Video Trim &amp; Audio Preview</span>
        <span x-show="duration > 0" class="text-slate-500">
            Position: <strong x-text="currentTime + 's'"></strong> / <span x-text="duration + 's'"></span>
        </span>
    </div>

    <template x-if="videoUrl()">
        <div class="space-y-2">
            <video
                x-ref="previewVideo"
                :src="videoUrl()"
                controls
                playsinline
                preload="metadata"
                @loadedmetadata="duration = Number($refs.previewVideo.duration.toFixed(1)); syncPlayback()"
                @timeupdate="onTimeUpdate()"
                @play="syncPlayback()"
                class="w-full max-h-64 rounded-lg bg-black object-contain"
            ></video>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    @click="setStartFromCurrent()"
                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-800 hover:bg-slate-100"
                >
                    Set Start = Current (<span x-text="currentTime + 's'"></span>)
                </button>
                <button
                    type="button"
                    @click="setEndFromCurrent()"
                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-800 hover:bg-slate-100"
                >
                    Set End = Current (<span x-text="currentTime + 's'"></span>)
                </button>
                <button
                    type="button"
                    @click="syncPlayback()"
                    class="rounded-lg border border-emerald-300 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800 hover:bg-emerald-100"
                >
                    Apply Audio Preview
                </button>
            </div>
        </div>
    </template>

    <template x-if="!videoUrl()">
        <p class="text-xs text-slate-500">
            Upload an MP4/WebM video above (and save or wait for upload completion) to preview, trim start/end times, and test mute/volume.
        </p>
    </template>
</div>
