<script setup lang="ts">
defineProps<{ status: 'draft' | 'published' }>();
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset"
        :class="
            status === 'published'
                ? 'bg-primary/10 text-primary ring-primary/25'
                : 'bg-amber-500/10 text-amber-700 ring-amber-500/25 dark:text-amber-300'
        "
    >
        <span class="size-1.5 rounded-full" :class="status === 'published' ? 'bg-primary' : 'bg-amber-500'" aria-hidden="true" />
        {{ status === 'published' ? 'Terbit' : 'Draft' }}
    </span>
</template>
