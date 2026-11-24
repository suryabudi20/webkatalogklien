<script setup lang="ts">
import Modal from '@/components/admin/Modal.vue';
import { Button } from '@/components/ui/button';

defineProps<{ open: boolean; title: string; message: string; loading?: boolean }>();
const emit = defineEmits<{ (e: 'close'): void; (e: 'confirm'): void }>();
</script>

<template>
    <Modal :open="open" :title="title" @close="emit('close')">
        <p class="text-sm text-muted-foreground">{{ message }}</p>
        <template #footer>
            <Button variant="outline" :disabled="loading" @click="emit('close')">Batal</Button>
            <Button variant="destructive" :disabled="loading" @click="emit('confirm')">{{ loading ? 'Menghapus...' : 'Hapus' }}</Button>
        </template>
    </Modal>
</template>
