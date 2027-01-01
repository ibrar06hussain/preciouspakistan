@once
    <link rel="stylesheet" href="{{ asset('vendor/jodit/jodit.min.css') }}">
    <script src="{{ asset('vendor/jodit/jodit.min.js') }}" defer></script>
@endonce

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        x-data="{
            state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$getStatePath()}')") }},
            editor: null,
            mediaOpen: false,
            mediaLoading: false,
            mediaFiles: [],
            uploadBusy: false,
            uploadError: '',
            csrfToken() {
                return document.querySelector('meta[name=\'csrf-token\']')?.getAttribute('content') || '';
            },
            insertImageHtml(url, alt) {
                if (!this.editor || !url) return;
                const safeAlt = (alt || '').replace(/&/g, '&amp;').replace(/\x22/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                const safeUrl = String(url).replace(/\x22/g, '%22');
                this.editor.selection.insertHTML('<figure class=\x22my-4\x22><img src=\x22' + safeUrl + '\x22 alt=\x22' + safeAlt + '\x22 loading=\x22lazy\x22 class=\x22rounded-xl max-w-full h-auto\x22 /></figure><p><br></p>');
                this.state = this.editor.value;
            },
            async openMediaLibrary() {
                this.mediaOpen = !this.mediaOpen;
                if (!this.mediaOpen) return;
                this.mediaLoading = true;
                try {
                    const res = await fetch('{{ route('admin.media.jodit-browse') }}', {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin',
                    });
                    const json = await res.json();
                    this.mediaFiles = Array.isArray(json.files) ? json.files : [];
                } catch (e) {
                    this.mediaFiles = [];
                } finally {
                    this.mediaLoading = false;
                }
            },
            async uploadDirectImage(event) {
                const file = event.target.files?.[0];
                if (!file) return;
                this.uploadBusy = true;
                this.uploadError = '';
                try {
                    const formData = new FormData();
                    formData.append('file', file);
                    const res = await fetch('{{ route('admin.media.jodit-upload') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': this.csrfToken(),
                            'Accept': 'application/json',
                        },
                        body: formData,
                        credentials: 'same-origin',
                    });
                    const json = await res.json();
                    if (!res.ok || !json.success || !json.url) {
                        this.uploadError = json.message || 'Image upload failed.';
                    } else {
                        this.insertImageHtml(json.url, json.alt_text || file.name);
                        if (this.mediaOpen) {
                            this.mediaFiles.unshift({ url: json.url, filename: file.name, alt_text: json.alt_text || file.name });
                        }
                    }
                } catch (e) {
                    this.uploadError = 'Network error while uploading image.';
                } finally {
                    this.uploadBusy = false;
                    event.target.value = '';
                }
            },
            init() {
                const mountEditor = () => {
                    if (typeof window.Jodit === 'undefined') {
                        setTimeout(mountEditor, 120);
                        return;
                    }
                    if (this.editor) {
                        return;
                    }
                    const self = this;
                    this.editor = window.Jodit.make(this.$refs.textarea, {
                        minHeight: {{ $getMinHeight() }},
                        toolbarAdaptive: false,
                        buttons: 'bold,italic,underline,|,paragraph,fontsize,brush,|,ul,ol,table,|,link,image,video,|,align,undo,redo,|,source,fullsize',
                        uploader: {
                            url: '{{ route('admin.media.jodit-upload') }}',
                            format: 'json',
                            method: 'POST',
                            insertImageAsBase64URI: false,
                            filesVariableName: () => 'files',
                            headers: {
                                'X-CSRF-TOKEN': self.csrfToken(),
                                'Accept': 'application/json',
                            },
                            isSuccess: (resp) => Boolean(resp && resp.success),
                            getMessage: (resp) => resp?.message || (resp?.data?.messages?.[0] ?? ''),
                            process: (resp) => ({
                                files: resp?.data?.files || (resp?.url ? [resp.url] : []),
                                path: '',
                                baseurl: resp?.data?.baseurl || '',
                                error: resp?.success ? 0 : 1,
                                msg: resp?.message || '',
                            }),
                            defaultHandlerSuccess(data) {
                                const files = Array.isArray(data.files) ? data.files : [];
                                files.forEach((src) => {
                                    if (src) {
                                        self.insertImageHtml(src, '');
                                    }
                                });
                            },
                        },
                        askBeforePasteHTML: false,
                        askBeforePasteFromWord: false,
                        defaultActionOnPaste: 'insert_clear_html',
                    });
                    this.editor.value = this.state ?? '';
                    this.editor.events.on('change', (newValue) => {
                        this.state = newValue;
                    });
                    this.$watch('state', (value) => {
                        if (this.editor && this.editor.value !== (value ?? '')) {
                            this.editor.value = value ?? '';
                        }
                    });
                };
                mountEditor();
            }
        }"
        wire:ignore
        class="space-y-2"
    >
        {{-- Quick Inline Image Toolbar --}}
        <div class="flex flex-wrap items-center gap-2">
            <label class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-1.5 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:border-amber-500 hover:text-amber-600 transition cursor-pointer">
                <x-filament::icon icon="heroicon-o-arrow-up-tray" class="h-4 w-4" />
                <span x-text="uploadBusy ? 'Uploading...' : 'Upload & Insert Image'">Upload &amp; Insert Image</span>
                <input type="file" accept="image/*" class="hidden" @change="uploadDirectImage($event)" :disabled="uploadBusy">
            </label>

            <button
                type="button"
                @click="openMediaLibrary()"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-1.5 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:border-amber-500 hover:text-amber-600 transition cursor-pointer"
            >
                <x-filament::icon icon="heroicon-o-photo" class="h-4 w-4" />
                <span x-text="mediaOpen ? 'Close Media Library' : 'Insert from Media Library'">Insert from Media Library</span>
            </button>

            <span x-show="uploadError" x-text="uploadError" class="text-xs font-semibold text-rose-600"></span>
        </div>

        {{-- Media Library Picker Drawer --}}
        <div x-show="mediaOpen" x-cloak class="rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 p-3 space-y-2">
            <p class="text-xs font-semibold text-gray-600 dark:text-gray-300">Click any image to insert into the article:</p>
            <div x-show="mediaLoading" class="text-xs text-gray-500 py-3">Loading media library...</div>
            <div x-show="!mediaLoading && mediaFiles.length === 0" class="text-xs text-gray-500 py-3">No media assets uploaded yet. Use "Upload &amp; Insert Image" above.</div>
            <div x-show="!mediaLoading && mediaFiles.length > 0" class="grid grid-cols-3 sm:grid-cols-6 gap-2 max-h-52 overflow-y-auto">
                <template x-for="item in mediaFiles" :key="item.url">
                    <button
                        type="button"
                        @click="insertImageHtml(item.url, item.alt_text || item.filename); mediaOpen = false;"
                        class="group relative aspect-[4/3] overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700 bg-white hover:border-amber-500 focus:outline-none cursor-pointer"
                        :title="item.filename || item.url"
                    >
                        <img :src="item.url" :alt="item.alt_text || item.filename || ''" loading="lazy" class="h-full w-full object-cover group-hover:scale-105 transition">
                    </button>
                </template>
            </div>
        </div>

        <div class="rounded-lg border border-gray-300 dark:border-gray-700 bg-white overflow-hidden">
            <textarea x-ref="textarea" class="w-full min-h-[220px] p-3 text-sm"></textarea>
        </div>
    </div>
    <p class="mt-1 text-xs text-gray-500">
        Self-hosted Jodit MIT editor with image uploads &amp; Media Library picker. All HTML is sanitized server-side on save.
    </p>
</x-dynamic-component>
