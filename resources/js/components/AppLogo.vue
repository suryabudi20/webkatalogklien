<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Leaf } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage();
const name = computed(() => (page.props.name as string) || 'Admin');
</script>

<template>
    <div class="flex aspect-square size-9 items-center justify-center rounded-xl bg-sidebar-primary text-sidebar-primary-foreground shadow-sm">
        <Leaf class="size-5" />
    </div>
    <div class="ml-1 grid flex-1 text-left leading-tight">
        <span class="truncate text-sm font-semibold">{{ name }}</span>
        <span class="truncate text-[11px] text-sidebar-foreground/60">Admin Panel</span>
    </div>
</template>
