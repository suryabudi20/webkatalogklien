<script setup lang="ts">
import { AlertCircle, CheckCircle2, X } from 'lucide-vue-next';

export interface NoticeData {
    type: 'success' | 'error';
    text: string;
}

defineProps<{ notice: NoticeData | null }>();
const emit = defineEmits<{ (e: 'dismiss'): void }>();
</script>

<template>
    <div
        v-if="notice"
        :role="notice.type === 'error' ? 'alert' : 'status'"
        class="flex items-start gap-2.5 rounded-xl border px-3.5 py-3 text-sm"
        :class="
            notice.type === 'success'
                ? 'border-primary/30 bg-primary/10 text-foreground'
                : 'border-destructive/30 bg-destructive/10 text-foreground'
        "
    >
        <CheckCircle2 v-if="notice.type === 'success'" class="mt-0.5 size-4 shrink-0 text-primary" />
        <AlertCircle v-else class="mt-0.5 size-4 shrink-0 text-destructive" />
        <span class="flex-1">{{ notice.text }}</span>
        <button type="button" class="rounded p-0.5 opacity-60 transition hover:opacity-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" aria-label="Tutup" @click="emit('dismiss')">
            <X class="size-4" />
        </button>
    </div>
</template>
