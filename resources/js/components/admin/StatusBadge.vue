<script setup lang="ts">
defineProps<{ status: 'draft' | 'published' }>();
</script>

<template>
    <span
        class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
        :class="
            status === 'published'
                ? 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300'
                : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'
        "
    >
        {{ status === 'published' ? 'Terbit' : 'Draft' }}
    </span>
</template>
