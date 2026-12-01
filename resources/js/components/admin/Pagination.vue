<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';

defineProps<{ page: number; lastPage: number; total: number }>();
const emit = defineEmits<{ (e: 'change', page: number): void }>();
</script>

<template>
    <div v-if="total > 0" class="flex items-center justify-between border-t border-border px-4 py-3 text-sm">
        <span class="text-muted-foreground">{{ total }} data · halaman {{ page }} dari {{ lastPage }}</span>
        <div class="flex gap-1">
            <Button variant="outline" size="sm" :disabled="page <= 1" aria-label="Sebelumnya" @click="emit('change', page - 1)">
                <ChevronLeft class="size-4" />
            </Button>
            <Button variant="outline" size="sm" :disabled="page >= lastPage" aria-label="Berikutnya" @click="emit('change', page + 1)">
                <ChevronRight class="size-4" />
            </Button>
        </div>
    </div>
</template>
