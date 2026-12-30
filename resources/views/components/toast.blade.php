@php
    $initialToasts = [];
    if (session('success')) {
        $initialToasts[] = ['type' => 'success', 'message' => session('success')];
    }
    if (session('error')) {
        $initialToasts[] = ['type' => 'error', 'message' => session('error')];
    }
@endphp

<div
    x-data="{
        toasts: [],
        nextId: 1,
        init() {
            const initial = {{ \Illuminate\Support\Js::from($initialToasts) }};
            initial.forEach(item => this.add(item));
        },
        add(payload) {
            const data = Array.isArray(payload) ? (payload[0] ?? {}) : (payload ?? {});
            if (!data.message) return;

            const id = this.nextId++;
            const duration = data.type === 'error' ? 5500 : 4000;
            const toast = {
                id,
                type: data.type === 'error' ? 'error' : 'success',
                message: data.message,
                visible: false,
                progress: 100,
                duration,
            };

            this.toasts.push(toast);

            // Trigger smooth CSS enter transition on next animation frame
            requestAnimationFrame(() => {
                const current = this.toasts.find(t => t.id === id);
                if (current) {
                    current.visible = true;
                    requestAnimationFrame(() => {
                        current.progress = 0;
                    });
                }
            });

            setTimeout(() => this.dismiss(id), duration);
        },
        dismiss(id) {
            const target = this.toasts.find(t => t.id === id);
            if (!target) return;
            target.visible = false;
            setTimeout(() => {
                this.toasts = this.toasts.filter(t => t.id !== id);
            }, 220);
        }
    }"
    @toast.window="add($event.detail)"
    aria-live="polite"
    class="fixed top-4 right-4 z-[60] flex flex-col gap-2.5 w-[calc(100%-2rem)] max-w-sm pointer-events-none"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-show="toast.visible"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 -translate-y-2 sm:translate-y-0 sm:translate-x-6 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0 scale-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-x-0 scale-100"
            x-transition:leave-end="opacity-0 translate-x-6 scale-95"
            class="pointer-events-auto relative overflow-hidden bg-white border border-stone-200 rounded-lg shadow-xl shadow-stone-900/10 px-4 py-3.5 flex items-start gap-3"
        >
            <!-- Official Heroicons v2 Outline: check-circle / exclamation-circle -->
            <template x-if="toast.type === 'success'">
                <span class="w-8 h-8 rounded-full bg-emerald-50 border border-emerald-200/80 text-emerald-700 flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                </span>
            </template>

            <template x-if="toast.type === 'error'">
                <span class="w-8 h-8 rounded-full bg-rose-50 border border-rose-200/80 text-rose-700 flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008Z" />
                    </svg>
                </span>
            </template>

            <div class="flex-1 min-w-0 pt-0.5">
                <p
                    class="text-xs font-semibold"
                    :class="toast.type === 'error' ? 'text-rose-800' : 'text-emerald-900'"
                    x-text="toast.type === 'error' ? 'Gagal Diproses' : 'Berhasil'"
                ></p>
                <p class="text-[13px] text-stone-600 mt-0.5 leading-snug" x-text="toast.message"></p>
            </div>

            <!-- Official Heroicons v2 Outline: x-mark -->
            <button
                type="button"
                @click="dismiss(toast.id)"
                aria-label="Tutup notifikasi"
                class="shrink-0 p-1 -mr-1 -mt-1 rounded-md text-stone-400 hover:text-stone-700 hover:bg-stone-100 transition-colors"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>

            <!-- Smooth Auto-Dismiss Progress Line -->
            <div class="absolute bottom-0 inset-x-0 h-0.5 bg-stone-100">
                <div
                    class="h-full transition-all ease-linear"
                    :class="toast.type === 'error' ? 'bg-rose-600' : 'bg-emerald-700'"
                    :style="`width: ${toast.progress}%; transition-duration: ${toast.duration}ms;`"
                ></div>
            </div>
        </div>
    </template>
</div>
