<script setup lang="ts">
import { useNoticeToast } from '@/lib/notify';
import PageHeader from '@/components/admin/PageHeader.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { api } from '@/lib/api';
import { errorMessage, formatDate, imageUrl, ui, type Product } from '@/lib/admin';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, FileText, Globe, Mail, Package, Palette, Plus, Tags } from 'lucide-vue-next';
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

const page = usePage();
const userName = computed(() => ((page.props.auth as { user?: { name?: string } } | undefined)?.user?.name ?? 'Admin').split(' ')[0]);
const greeting = computed(() => {
    const h = new Date().getHours();
    return h < 11 ? 'Selamat pagi' : h < 15 ? 'Selamat siang' : h < 19 ? 'Selamat sore' : 'Selamat malam';
});

const loading = ref(true);
const data = ref<DashboardData | null>(null);
const notice = useNoticeToast();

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

const tone = 'bg-primary/10 text-primary';
const cards = computed(() => {
    const s = data.value?.stats;
    const unread = s?.unread_messages ?? 0;
    return [
        { label: 'Total produk', value: s?.total_products, icon: Package, href: '/admin/products', tone },
        { label: 'Produk terbit', value: s?.published_products, icon: Globe, href: '/admin/products', tone },
        { label: 'Produk draft', value: s?.draft_products, icon: FileText, href: '/admin/products', tone: 'bg-amber-500/15 text-amber-600 dark:text-amber-400' },
        { label: 'Kategori', value: s?.total_categories, icon: Tags, href: '/admin/categories', tone },
        {
            label: 'Pesan belum dibaca',
            value: s?.unread_messages,
            icon: Mail,
            href: '/admin/messages',
            tone: unread > 0 ? 'bg-amber-500/15 text-amber-600 dark:text-amber-400' : tone,
        },
    ];
});
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-5 p-4">
            <PageHeader title="Dashboard" description="Ringkasan katalog produk dan aktivitas terbaru." />

            <!-- Sambutan -->
            <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#153D2B] via-[#1c4d37] to-[#286B45] p-6 text-white shadow-sm sm:p-8">
                <div class="pointer-events-none absolute -right-12 -top-12 size-52 rounded-full bg-white/5" aria-hidden="true" />
                <div class="pointer-events-none absolute -bottom-16 right-24 size-40 rounded-full bg-white/5" aria-hidden="true" />
                <p class="text-sm text-[#cfe3d4]">{{ greeting }},</p>
                <h2 class="mt-0.5 text-2xl font-semibold tracking-tight sm:text-3xl">{{ userName }}</h2>
                <p class="mt-2 max-w-xl text-sm text-[#cfe3d4]">Kelola produk, pantau pesan masuk, dan atur tampilan website dari satu tempat.</p>
                <div class="mt-5 flex flex-wrap gap-2">
                    <Link href="/admin/products/create" class="inline-flex items-center gap-1.5 rounded-lg bg-white px-3.5 py-2 text-sm font-medium text-[#153D2B] transition hover:bg-[#eaf2e9] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/70">
                        <Plus class="size-4" /> Tambah produk
                    </Link>
                    <Link href="/admin/website" class="inline-flex items-center gap-1.5 rounded-lg border border-white/30 px-3.5 py-2 text-sm font-medium text-white transition hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/70">
                        <Palette class="size-4" /> Atur tampilan website
                    </Link>
                    <Link href="/admin/messages" class="inline-flex items-center gap-1.5 rounded-lg border border-white/30 px-3.5 py-2 text-sm font-medium text-white transition hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/70">
                        <Mail class="size-4" /> Pesan masuk
                    </Link>
                </div>
            </section>

            <!-- Statistik -->
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <Link
                    v-for="card in cards"
                    :key="card.label"
                    :href="card.href"
                    :class="[ui.panel, 'flex items-center gap-3.5 p-4 transition hover:border-primary/40 hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring']"
                >
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl" :class="card.tone">
                        <component :is="card.icon" class="size-5" />
                    </span>
                    <div class="min-w-0">
                        <div v-if="loading" class="h-7 w-10 animate-pulse rounded bg-muted" />
                        <div v-else class="text-2xl font-semibold leading-none tabular-nums">{{ card.value ?? 0 }}</div>
                        <div class="mt-1 truncate text-xs text-muted-foreground">{{ card.label }}</div>
                    </div>
                </Link>
            </div>

            <div class="grid gap-5 lg:grid-cols-5">
                <!-- Produk terbaru -->
                <section :class="[ui.panel, 'lg:col-span-3']">
                    <div class="flex items-center justify-between border-b border-border px-4 py-3">
                        <h2 class="font-medium">Produk terbaru</h2>
                        <Link href="/admin/products" class="inline-flex items-center gap-1 text-sm text-primary hover:underline">Lihat semua <ArrowRight class="size-3.5" /></Link>
                    </div>
                    <div v-if="loading" class="space-y-3 p-4">
                        <div v-for="i in 4" :key="i" class="h-12 animate-pulse rounded-lg bg-muted" />
                    </div>
                    <p v-else-if="!data?.recent_products.length" class="p-8 text-center text-sm text-muted-foreground">
                        Belum ada produk. <Link href="/admin/products/create" class="text-primary underline">Tambah produk pertama</Link>.
                    </p>
                    <ul v-else class="divide-y divide-border">
                        <li v-for="p in data.recent_products" :key="p.id" class="flex items-center gap-3 px-4 py-3">
                            <img v-if="imageUrl(p.primary_image?.image_path)" :src="imageUrl(p.primary_image?.image_path)!" :alt="p.name" class="size-11 rounded-lg object-cover" />
                            <div v-else class="size-11 rounded-lg bg-muted" />
                            <div class="min-w-0 flex-1">
                                <Link :href="`/admin/products/${p.id}/edit`" class="block truncate font-medium hover:text-primary hover:underline">{{ p.name }}</Link>
                                <p class="truncate text-xs text-muted-foreground">{{ p.category?.name ?? 'Tanpa kategori' }}</p>
                            </div>
                            <StatusBadge :status="p.status" />
                        </li>
                    </ul>
                </section>

                <!-- Aktivitas -->
                <section :class="[ui.panel, 'lg:col-span-2']">
                    <div class="border-b border-border px-4 py-3"><h2 class="font-medium">Aktivitas terakhir</h2></div>
                    <div v-if="loading" class="space-y-3 p-4">
                        <div v-for="i in 5" :key="i" class="h-9 animate-pulse rounded-lg bg-muted" />
                    </div>
                    <p v-else-if="!data?.recent_activity_logs.length" class="p-8 text-center text-sm text-muted-foreground">Belum ada aktivitas tercatat.</p>
                    <ul v-else class="divide-y divide-border">
                        <li v-for="log in data.recent_activity_logs" :key="log.id" class="flex gap-3 px-4 py-3 text-sm">
                            <span class="mt-1.5 size-2 shrink-0 rounded-full bg-primary" aria-hidden="true" />
                            <div class="min-w-0">
                                <p>{{ log.description }}</p>
                                <p class="mt-0.5 text-xs text-muted-foreground">{{ log.user?.name ?? 'Sistem' }} · {{ formatDate(log.created_at) }}</p>
                            </div>
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
