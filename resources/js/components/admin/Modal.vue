<script setup lang="ts">
import { X } from 'lucide-vue-next';
import { computed, nextTick, onUnmounted, ref, watch } from 'vue';

const props = defineProps<{ open: boolean; title: string; size?: 'md' | 'lg' }>();
const emit = defineEmits<{ (e: 'close'): void }>();

const panel = ref<HTMLElement | null>(null);
const sizeClass = computed(() => (props.size === 'lg' ? 'max-w-2xl' : 'max-w-md'));
const titleId = `modal-title-${Math.random().toString(36).slice(2, 8)}`;
let previouslyFocused: HTMLElement | null = null;

const FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])';

function onKey(e: KeyboardEvent) {
    if (document.querySelector('.swal2-container')) return; // dialog SweetAlert sedang tampil: biarkan dia yang menangani tombol
    if (e.key === 'Escape') {
        emit('close');
        return;
    }
    if (e.key !== 'Tab' || !panel.value) return;
    // perangkap fokus: Tab berputar di dalam dialog
    const items = Array.from(panel.value.querySelectorAll<HTMLElement>(FOCUSABLE));
    if (!items.length) return;
    const first = items[0];
    const last = items[items.length - 1];
    if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
    } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
    }
}

function release() {
    window.removeEventListener('keydown', onKey);
    document.body.style.overflow = '';
}

watch(
    () => props.open,
    async (isOpen) => {
        if (isOpen) {
            previouslyFocused = document.activeElement as HTMLElement | null;
            window.addEventListener('keydown', onKey);
            document.body.style.overflow = 'hidden';
            await nextTick();
            const target = panel.value?.querySelector<HTMLElement>('[data-modal-body] input, [data-modal-body] textarea, [data-modal-body] select') ?? panel.value?.querySelector<HTMLElement>(FOCUSABLE);
            target?.focus();
        } else {
            release();
            previouslyFocused?.focus?.();
        }
    },
);
onUnmounted(release);
</script>

<template>
    <Teleport to="body">
        <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" aria-hidden="true" @click="emit('close')" />
            <div
                ref="panel"
                role="dialog"
                aria-modal="true"
                :aria-labelledby="titleId"
                class="relative z-10 flex max-h-[90vh] w-full flex-col rounded-2xl border border-border bg-card text-card-foreground shadow-xl"
                :class="sizeClass"
            >
                <header class="flex items-center justify-between border-b border-border px-5 py-3.5">
                    <h2 :id="titleId" class="font-semibold">{{ title }}</h2>
                    <button type="button" class="rounded-md p-1 text-muted-foreground transition hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" aria-label="Tutup" @click="emit('close')">
                        <X class="size-4" />
                    </button>
                </header>
                <div data-modal-body class="overflow-y-auto p-5"><slot /></div>
                <footer v-if="$slots.footer" class="flex flex-wrap justify-end gap-2 border-t border-border px-5 py-3.5">
                    <slot name="footer" />
                </footer>
            </div>
        </div>
    </Teleport>
</template>
