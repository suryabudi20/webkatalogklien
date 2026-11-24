<script setup lang="ts">
import { CheckCircle2, AlertCircle, X } from 'lucide-vue-next';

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
        role="status"
        class="flex items-start gap-2 rounded-lg border px-3 py-2.5 text-sm"
        :class="
            notice.type === 'success'
                ? 'border-green-200 bg-green-50 text-green-800 dark:border-green-900 dark:bg-green-950/40 dark:text-green-300'
                : 'border-red-200 bg-red-50 text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300'
        "
    >
        <CheckCircle2 v-if="notice.type === 'success'" class="mt-0.5 size-4 shrink-0" />
        <AlertCircle v-else class="mt-0.5 size-4 shrink-0" />
        <span class="flex-1">{{ notice.text }}</span>
        <button type="button" class="opacity-60 hover:opacity-100" aria-label="Tutup" @click="emit('dismiss')">
            <X class="size-4" />
        </button>
    </div>
</template>
