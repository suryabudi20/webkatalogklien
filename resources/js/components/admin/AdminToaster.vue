<script setup lang="ts">
import { useAppearance } from '@/lib/theme';
import { Toaster } from 'vue-sonner';
import 'vue-sonner/style.css';

const { mode } = useAppearance();
</script>

<template>
    <Toaster position="top-right" :theme="mode" rich-colors close-button :duration="4500" :visible-toasts="4" />
</template>
