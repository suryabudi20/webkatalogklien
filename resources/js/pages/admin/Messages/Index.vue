<script setup lang="ts">
import ConfirmDelete from '@/components/admin/ConfirmDelete.vue';
import Modal from '@/components/admin/Modal.vue';
import Notice, { type NoticeData } from '@/components/admin/Notice.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Pagination from '@/components/admin/Pagination.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { api } from '@/lib/api';
import { errorMessage, formatDate, ui, type ContactMessage, type Paginated } from '@/lib/admin';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import { Mail, MessageCircle, Search, Trash2 } from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Pesan Masuk', href: '/admin/messages' }];

const items = ref<ContactMessage[]>([]);
const loading = ref(true);
const page = ref(1);
const lastPage = ref(1);
const total = ref(0);
const unread = ref(0);
const search = ref('');
const filter = ref(''); // '' | '0' (belum dibaca) | '1' (sudah dibaca)
const notice = ref<NoticeData | null>(null);

const selected = ref<ContactMessage | null>(null);
const toDelete = ref<ContactMessage | null>(null);
const deleting = ref(false);

async function load() {
    loading.value = true;
    try {
        const res = await api.get<{ data: Paginated<ContactMessage>; unread_count: number }>('/contact-messages', {
            page: page.value,
            search: search.value,
            is_read: filter.value,
        });
        items.value = res.data.data;
        lastPage.value = res.data.last_page;
        total.value = res.data.total;
        unread.value = res.unread_count;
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
watch(filter, () => {
    page.value = 1;
    load();
});

function goTo(p: number) {
    page.value = p;
    load();
}

async function open(message: ContactMessage) {
    selected.value = message;
    if (!message.is_read) {
        try {
            await api.put(`/contact-messages/${message.id}`, { is_read: true });
            message.is_read = true;
            unread.value = Math.max(0, unread.value - 1);
        } catch (e) {
            notice.value = { type: 'error', text: errorMessage(e) };
        }
    }
}

async function markUnread(message: ContactMessage) {
    try {
        await api.put(`/contact-messages/${message.id}`, { is_read: false });
        message.is_read = false;
        unread.value++;
        selected.value = null;
    } catch (e) {
        notice.value = { type: 'error', text: errorMessage(e) };
    }
}

async function confirmDelete() {
    if (!toDelete.value) return;
    deleting.value = true;
    try {
        const res = await api.delete<{ message: string }>(`/contact-messages/${toDelete.value.id}`);
        notice.value = { type: 'success', text: res.message };
        selected.value = null;
        if (items.value.length === 1 && page.value > 1) page.value--;
        await load();
    } catch (e) {
        notice.value = { type: 'error', text: errorMessage(e) };
    } finally {
        toDelete.value = null;
        deleting.value = false;
    }
}

// Nomor lokal (08xx) diubah ke format internasional untuk link WhatsApp
const whatsappLink = computed(() => {
    if (!selected.value) return '#';
    let digits = selected.value.phone.replace(/\D/g, '');
    if (digits.startsWith('0')) digits = '62' + digits.slice(1);
    return `https://wa.me/${digits}`;
});

onMounted(load);
</script>

<template>
    <Head title="Pesan Masuk" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <PageHeader title="Pesan Masuk" :description="unread ? `${unread} pesan belum dibaca.` : 'Semua pesan sudah dibaca.'" />
            <Notice :notice="notice" @dismiss="notice = null" />

            <div :class="ui.panel">
                <div class="flex flex-wrap gap-2 border-b p-3">
                    <div class="relative min-w-52 flex-1">
                        <Search class="pointer-events-none absolute left-3 top-2.5 size-4 text-muted-foreground" />
                        <input v-model="search" type="search" placeholder="Cari nama, email, atau subjek" :class="[ui.input, 'pl-9']" />
                    </div>
                    <select v-model="filter" :class="[ui.input, 'w-auto']" aria-label="Filter pesan">
                        <option value="">Semua pesan</option>
                        <option value="0">Belum dibaca</option>
                        <option value="1">Sudah dibaca</option>
                    </select>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b bg-muted/40">
                            <tr>
                                <th :class="ui.th">Pengirim</th>
                                <th :class="ui.th">Subjek</th>
                                <th :class="ui.th">Diterima</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-if="loading">
                                <td colspan="3" class="p-8 text-center text-muted-foreground">Memuat data...</td>
                            </tr>
                            <tr v-else-if="!items.length">
                                <td colspan="3" class="p-8 text-center text-muted-foreground">
                                    {{ search || filter ? 'Tidak ada pesan yang cocok.' : 'Belum ada pesan dari pengunjung.' }}
                                </td>
                            </tr>
                            <template v-else>
                                <tr v-for="m in items" :key="m.id" class="cursor-pointer hover:bg-muted/30" @click="open(m)">
                                    <td :class="ui.td">
                                        <div class="flex items-center gap-2">
                                            <span v-if="!m.is_read" class="size-2 shrink-0 rounded-full bg-blue-500" title="Belum dibaca" />
                                            <span v-else class="size-2 shrink-0" />
                                            <div>
                                                <p :class="m.is_read ? '' : 'font-semibold'">{{ m.name }}</p>
                                                <p class="text-xs text-muted-foreground">{{ m.email }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td :class="[ui.td, m.is_read ? '' : 'font-semibold']">{{ m.subject }}</td>
                                    <td :class="[ui.td, 'whitespace-nowrap text-muted-foreground']">{{ formatDate(m.created_at) }}</td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <Pagination :page="page" :last-page="lastPage" :total="total" @change="goTo" />
            </div>
        </div>

        <Modal :open="!!selected" :title="selected?.subject ?? ''" size="lg" @close="selected = null">
            <div v-if="selected" class="flex flex-col gap-4 text-sm">
                <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1">
                    <dt class="text-muted-foreground">Nama</dt>
                    <dd>{{ selected.name }}</dd>
                    <dt class="text-muted-foreground">Email</dt>
                    <dd>{{ selected.email }}</dd>
                    <dt class="text-muted-foreground">Telepon</dt>
                    <dd>{{ selected.phone }}</dd>
                    <dt class="text-muted-foreground">Diterima</dt>
                    <dd>{{ formatDate(selected.created_at) }}</dd>
                </dl>
                <p class="whitespace-pre-line rounded-lg bg-muted/50 p-3 leading-relaxed">{{ selected.message }}</p>
            </div>
            <template #footer>
                <Button variant="ghost" class="mr-auto" @click="selected && (toDelete = selected)"><Trash2 class="size-4 text-red-600" /> Hapus</Button>
                <Button variant="outline" @click="selected && markUnread(selected)">Tandai belum dibaca</Button>
                <Button as-child variant="outline">
                    <a :href="whatsappLink" target="_blank" rel="noopener"><MessageCircle class="size-4" /> WhatsApp</a>
                </Button>
                <Button as-child>
                    <a :href="`mailto:${selected?.email}?subject=Re: ${encodeURIComponent(selected?.subject ?? '')}`"><Mail class="size-4" /> Balas email</a>
                </Button>
            </template>
        </Modal>

        <ConfirmDelete
            :open="!!toDelete"
            title="Hapus pesan"
            :message="`Pesan dari ${toDelete?.name} akan dihapus permanen.`"
            :loading="deleting"
            @close="toDelete = null"
            @confirm="confirmDelete"
        />
    </AppLayout>
</template>
