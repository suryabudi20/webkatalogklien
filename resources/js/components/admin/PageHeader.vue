<script setup lang="ts">
import AdminToaster from '@/components/admin/AdminToaster.vue';
import ThemeToggle from '@/components/admin/ThemeToggle.vue';

defineProps<{ title: string; description?: string }>();
</script>

<template>
    <!-- Toast notifikasi untuk seluruh halaman admin -->
    <AdminToaster />
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="flex items-start gap-3">
            <span class="mt-1 h-8 w-1 shrink-0 rounded-full bg-primary" aria-hidden="true" />
            <div>
                <h1 class="text-xl font-semibold tracking-tight text-foreground sm:text-2xl">{{ title }}</h1>
                <p v-if="description" class="mt-0.5 max-w-2xl text-sm text-muted-foreground">{{ description }}</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <slot />
            <ThemeToggle />
        </div>
    </div>
</template>
