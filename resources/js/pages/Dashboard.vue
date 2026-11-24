<script setup lang="ts">
import Notice, { type NoticeData } from '@/components/admin/Notice.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { api } from '@/lib/api';
import { errorMessage, formatDate, imageUrl, ui, type Product } from '@/lib/admin';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { FileText, Globe, Mail, Package, Tags } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];

interface ActivityLog {
    id: number;
    action: string;
    description: string;
    created_at: string;
    user?: { name: string } | null;
}
interface DashboardData {
    stats: {
        total_products: number;
        published_products: number;
        draft_products: number;
        total_categories: number;
        unread_messages: number;
    };
    recent_products: Product[];
    recent_activity_logs: ActivityLog[];
}

const loading = ref(true);
const data = ref<DashboardData | null>(null);
const notice = ref<NoticeData | null>(null);

onMounted(async () => {
    try {
        const res = await api.get<{ data: DashboardData }>('/dashboard');
        data.value = res.data;
    } catch (e) {
        notice.value = { type: 'error', text: errorMessage(e) };
    } finally {
        loading.value = false;
    }
});

const cards = computed(() => {
    const s = data.value?.stats;
    return [
        { label: 'Total produk', value: s?.total_products, icon: Package, href: '/admin/products' },
        { label: 'Produk terbit', value: s?.published_products, icon: Globe, href: '/admin/products' },
        { label: 'Produk draft', value: s?.draft_products, icon: FileText, href: '/admin/products' },
        { label: 'Kategori', value: s?.total_categories, icon: Tags, href: '/admin/categories' },
        { label: 'Pesan belum dibaca', value: s?.unread_messages, icon: Mail, href: '/admin/messages' },
    ];
});
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-5 p-4">
            <PageHeader title="Dashboard" description="Ringkasan katalog produk dan aktivitas terbaru." />
            <Notice :notice="notice" @dismiss="notice = null" />

            <!-- Statistik -->
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <Link v-for="card in cards" :key="card.label" :href="card.href" :class="[ui.panel, 'p-4 transition hover:bg-muted/50']">
                    <div class="flex items-center justify-between text-muted-foreground">
                        <span class="text-sm">{{ card.label }}</span>
                        <component :is="card.icon" class="size-4" />
                    </div>
                    <div v-if="loading" class="mt-3 h-8 w-12 animate-pulse rounded bg-muted" />
                    <div v-else class="mt-2 text-3xl font-semibold tabular-nums">{{ card.value ?? 0 }}</div>
                </Link>
            </div>

            <div class="grid gap-5 lg:grid-cols-5">
                <!-- Produk terbaru -->
                <section :class="[ui.panel, 'lg:col-span-3']">
                    <div class="flex items-center justify-between border-b px-4 py-3">
                        <h2 class="font-medium">Produk terbaru</h2>
                        <Link href="/admin/products" class="text-sm text-muted-foreground hover:text-foreground">Lihat semua</Link>
                    </div>
                    <div v-if="loading" class="space-y-3 p-4">
                        <div v-for="i in 4" :key="i" class="h-10 animate-pulse rounded bg-muted" />
                    </div>
                    <p v-else-if="!data?.recent_products.length" class="p-6 text-center text-sm text-muted-foreground">
                        Belum ada produk. <Link href="/admin/products/create" class="underline">Tambah produk pertama</Link>.
                    </p>
                    <ul v-else class="divide-y">
                        <li v-for="p in data.recent_products" :key="p.id" class="flex items-center gap-3 px-4 py-3">
                            <img
                                v-if="imageUrl(p.primary_image?.image_path)"
                                :src="imageUrl(p.primary_image?.image_path)!"
                                :alt="p.name"
                                class="size-10 rounded-md object-cover"
                            />
                            <div v-else class="size-10 rounded-md bg-muted" />
                            <div class="min-w-0 flex-1">
                                <Link :href="`/admin/products/${p.id}/edit`" class="block truncate font-medium hover:underline">{{ p.name }}</Link>
                                <p class="truncate text-xs text-muted-foreground">{{ p.category?.name ?? 'Tanpa kategori' }}</p>
                            </div>
                            <StatusBadge :status="p.status" />
                        </li>
                    </ul>
                </section>

                <!-- Aktivitas -->
                <section :class="[ui.panel, 'lg:col-span-2']">
                    <div class="border-b px-4 py-3"><h2 class="font-medium">Aktivitas terakhir</h2></div>
                    <div v-if="loading" class="space-y-3 p-4">
                        <div v-for="i in 5" :key="i" class="h-8 animate-pulse rounded bg-muted" />
                    </div>
                    <p v-else-if="!data?.recent_activity_logs.length" class="p-6 text-center text-sm text-muted-foreground">Belum ada aktivitas tercatat.</p>
                    <ul v-else class="divide-y">
                        <li v-for="log in data.recent_activity_logs" :key="log.id" class="px-4 py-3 text-sm">
                            <p>{{ log.description }}</p>
                            <p class="mt-0.5 text-xs text-muted-foreground">{{ log.user?.name ?? 'Sistem' }} · {{ formatDate(log.created_at) }}</p>
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
