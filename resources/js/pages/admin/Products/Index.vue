<script setup lang="ts">
import ConfirmDelete from '@/components/admin/ConfirmDelete.vue';
import Notice, { type NoticeData } from '@/components/admin/Notice.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Pagination from '@/components/admin/Pagination.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { api } from '@/lib/api';
import { errorMessage, flash, imageUrl, ui, type Paginated, type Product } from '@/lib/admin';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Star, Trash2 } from 'lucide-vue-next';
import { onMounted, ref, watch } from 'vue';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Produk', href: '/admin/products' }];

const items = ref<Product[]>([]);
const loading = ref(true);
const page = ref(1);
const lastPage = ref(1);
const total = ref(0);
const search = ref('');
const status = ref('');
const notice = ref<NoticeData | null>(null);

const toDelete = ref<Product | null>(null);
const deleting = ref(false);

async function load() {
    loading.value = true;
    try {
        const res = await api.get<{ data: Paginated<Product> }>('/products', {
            page: page.value,
            search: search.value,
            status: status.value,
        });
        items.value = res.data.data;
        lastPage.value = res.data.last_page;
        total.value = res.data.total;
    } catch (e) {
        notice.value = { type: 'error', text: errorMessage(e) };
    } finally {
        loading.value = false;
    }
}

let timer: ReturnType<typeof setTimeout>;
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        page.value = 1;
        load();
    }, 400);
});
watch(status, () => {
    page.value = 1;
    load();
});

function goTo(p: number) {
    page.value = p;
    load();
}

async function confirmDelete() {
    if (!toDelete.value) return;
    deleting.value = true;
    try {
        const res = await api.delete<{ message: string }>(`/products/${toDelete.value.id}`);
        notice.value = { type: 'success', text: res.message };
        toDelete.value = null;
        if (items.value.length === 1 && page.value > 1) page.value--;
        await load();
    } catch (e) {
        notice.value = { type: 'error', text: errorMessage(e) };
        toDelete.value = null;
    } finally {
        deleting.value = false;
    }
}

onMounted(() => {
    const message = flash.consume();
    if (message) notice.value = { type: 'success', text: message };
    load();
});
</script>

<template>
    <Head title="Produk" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <PageHeader title="Produk" description="Kelola produk yang tampil di katalog.">
                <Button as-child>
                    <Link href="/admin/products/create"><Plus class="size-4" /> Tambah produk</Link>
                </Button>
            </PageHeader>

            <Notice :notice="notice" @dismiss="notice = null" />

            <div :class="ui.panel">
                <div class="flex flex-wrap gap-2 border-b p-3">
                    <div class="relative min-w-52 flex-1">
                        <Search class="pointer-events-none absolute left-3 top-2.5 size-4 text-muted-foreground" />
                        <input v-model="search" type="search" placeholder="Cari nama produk" :class="[ui.input, 'pl-9']" />
                    </div>
                    <select v-model="status" :class="[ui.input, 'w-auto']" aria-label="Filter status">
                        <option value="">Semua status</option>
                        <option value="published">Terbit</option>
                        <option value="draft">Draft</option>
                    </select>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b bg-muted/40">
                            <tr>
                                <th :class="ui.th">Produk</th>
                                <th :class="ui.th">Kategori</th>
                                <th :class="ui.th">Status</th>
                                <th :class="[ui.th, 'text-right']">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-if="loading">
                                <td colspan="4" class="p-8 text-center text-muted-foreground">Memuat data...</td>
                            </tr>
                            <tr v-else-if="!items.length">
                                <td colspan="4" class="p-8 text-center text-muted-foreground">
                                    {{ search || status ? 'Tidak ada produk yang cocok dengan pencarian.' : 'Belum ada produk. Klik "Tambah produk" untuk memulai.' }}
                                </td>
                            </tr>
                            <template v-else>
                            <tr v-for="p in items" :key="p.id" class="hover:bg-muted/30">
                                <td :class="ui.td">
                                    <div class="flex items-center gap-3">
                                        <img
                                            v-if="imageUrl(p.primary_image?.image_path)"
                                            :src="imageUrl(p.primary_image?.image_path)!"
                                            :alt="p.name"
                                            class="size-11 rounded-md object-cover"
                                        />
                                        <div v-else class="size-11 rounded-md bg-muted" />
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5 font-medium">
                                                <span class="truncate">{{ p.name }}</span>
                                                <Star v-if="p.is_featured" class="size-3.5 shrink-0 fill-amber-400 text-amber-400" aria-label="Unggulan" />
                                            </div>
                                            <p class="truncate text-xs text-muted-foreground">
                                                {{ [p.grade, p.origin].filter(Boolean).join(' · ') || '-' }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td :class="ui.td">{{ p.category?.name ?? '-' }}</td>
                                <td :class="ui.td"><StatusBadge :status="p.status" /></td>
                                <td :class="[ui.td, 'text-right']">
                                    <div class="flex justify-end gap-1">
                                        <Button as-child variant="ghost" size="sm" aria-label="Edit">
                                            <Link :href="`/admin/products/${p.id}/edit`"><Pencil class="size-4" /></Link>
                                        </Button>
                                        <Button variant="ghost" size="sm" aria-label="Hapus" @click="toDelete = p">
                                            <Trash2 class="size-4 text-red-600" />
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <Pagination :page="page" :last-page="lastPage" :total="total" @change="goTo" />
            </div>
        </div>

        <ConfirmDelete
            :open="!!toDelete"
            title="Hapus produk"
            :message="`Produk “${toDelete?.name}” akan dihapus dari katalog. Lanjutkan?`"
            :loading="deleting"
            @close="toDelete = null"
            @confirm="confirmDelete"
        />
    </AppLayout>
</template>
