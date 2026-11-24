<script setup lang="ts">
import { X } from 'lucide-vue-next';
import { computed, onUnmounted, watch } from 'vue';

const props = defineProps<{ open: boolean; title: string; size?: 'md' | 'lg' }>();
const emit = defineEmits<{ (e: 'close'): void }>();

const sizeClass = computed(() => (props.size === 'lg' ? 'max-w-2xl' : 'max-w-md'));

function onKey(e: KeyboardEvent) {
    if (e.key === 'Escape') emit('close');
}

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) window.addEventListener('keydown', onKey);
        else window.removeEventListener('keydown', onKey);
    },
);
onUnmounted(() => window.removeEventListener('keydown', onKey));
</script>

<template>
    <Teleport to="body">
        <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/50" @click="emit('close')" />
            <div
                role="dialog"
                aria-modal="true"
                class="relative z-10 flex max-h-[90vh] w-full flex-col rounded-xl border bg-background shadow-lg"
                :class="sizeClass"
            >
                <header class="flex items-center justify-between border-b px-4 py-3">
                    <h2 class="font-semibold">{{ title }}</h2>
                    <button type="button" class="rounded p-1 text-muted-foreground hover:bg-muted" aria-label="Tutup" @click="emit('close')">
                        <X class="size-4" />
                    </button>
                </header>
                <div class="overflow-y-auto p-4"><slot /></div>
                <footer v-if="$slots.footer" class="flex justify-end gap-2 border-t px-4 py-3">
                    <slot name="footer" />
                </footer>
            </div>
        </div>
    </Teleport>
</template>
