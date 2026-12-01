<script setup lang="ts">
import { useAppearance, type Appearance } from '@/lib/theme';
import { Monitor, Moon, Sun } from 'lucide-vue-next';

const { mode, update } = useAppearance();

const options: { value: Appearance; label: string; icon: typeof Sun }[] = [
    { value: 'light', label: 'Mode terang', icon: Sun },
    { value: 'dark', label: 'Mode gelap', icon: Moon },
    { value: 'system', label: 'Ikuti sistem', icon: Monitor },
];
</script>

<template>
    <div class="inline-flex items-center rounded-lg border border-border bg-card p-0.5" role="group" aria-label="Mode tampilan">
        <button
            v-for="o in options"
            :key="o.value"
            type="button"
            :title="o.label"
            :aria-label="o.label"
            :aria-pressed="mode === o.value"
            class="rounded-md p-1.5 text-muted-foreground transition hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
            :class="mode === o.value ? 'bg-primary text-primary-foreground hover:text-primary-foreground' : ''"
            @click="update(o.value)"
        >
            <component :is="o.icon" class="size-4" />
        </button>
    </div>
</template>
