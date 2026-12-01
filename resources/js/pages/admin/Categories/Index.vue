<script setup lang="ts">
import Modal from '@/components/admin/Modal.vue';
import { confirmAction, useNoticeToast } from '@/lib/notify';
import PageHeader from '@/components/admin/PageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { ApiError, api } from '@/lib/api';
import { errorMessage, focusFirstInvalid, imageUrl, ui, type Category } from '@/lib/admin';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { onMounted, reactive, ref } from 'vue';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Kategori', href: '/admin/categories' }];

const items = ref<Category[]>([]);
const loading = ref(true);
const notice = useNoticeToast();

// Form (modal)
const formOpen = ref(false);
const editing = ref<Category | null>(null);
const saving = ref(false);
const errors = ref<Record<string, string[]>>({});
const form = reactive({ name: '', description: '' });
const imageFile = ref<File | null>(null);

// Hapus
const toDelete = ref<Category | null>(null);
const deleting = ref(false);

async function load() {
    loading.value = true;
    try {
        const res = await api.get<{ data: Category[] }>('/categories');
        items.value = res.data;
    } catch (e) {
        notice.value = { type: 'error', text: errorMessage(e) };
    } finally {
        loading.value = false;
    }
}

function openForm(category: Category | null) {
    editing.value = category;
    form.name = category?.name ?? '';
    form.description = category?.description ?? '';
    imageFile.value = null;
    errors.value = {};
    formOpen.value = true;
}

function onImageChange(e: Event) {
    imageFile.value = (e.target as HTMLInputElement).files?.[0] ?? null;
}

async function save() {
    errors.value = {};
    if (!form.name.trim()) {
        errors.value = { name: ['Nama kategori wajib diisi.'] };
        focusFirstInvalid();
        return;
    }
    saving.value = true;

    const fd = new FormData();
    fd.append('name', form.name);
    fd.append('description', form.description);
    if (imageFile.value) fd.append('image', imageFile.value);

    try {
        let res: { message: string };
        if (editing.value) {
            fd.append('_method', 'PUT');
            res = await api.post(`/categories/${editing.value.id}`, fd);
        } else {
            res = await api.post('/categories', fd);
        }
        notice.value = { type: 'success', text: res.message };
        formOpen.value = false;
        await load();
    } catch (e) {
        if (e instanceof ApiError && e.status === 422) {
            errors.value = e.errors;
            focusFirstInvalid();
        } else notice.value = { type: 'error', text: errorMessage(e) };
    } finally {
        saving.value = false;
    }
}

async function askDelete(c: Category) {
    const ok = await confirmAction({
        title: 'Hapus kategori?',
        text: `Kategori “${c.name}” akan dihapus. Kategori yang masih dipakai produk tidak bisa dihapus.`,
        confirmText: 'Ya, hapus',
        danger: true,
    });
    if (!ok) return;
    toDelete.value = c;
    await confirmDelete();
}

async function confirmDelete() {
    if (!toDelete.value) return;
    deleting.value = true;
    try {
        const res = await api.delete<{ message: string }>(`/categories/${toDelete.value.id}`);
        notice.value = { type: 'success', text: res.message };
        await load();
    } catch (e) {
        notice.value = { type: 'error', text: errorMessage(e) };
    } finally {
        toDelete.value = null;
        deleting.value = false;
    }
}

onMounted(load);
</script>

<template>
    <Head title="Kategori" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <PageHeader title="Kategori" description="Kelompokkan produk agar mudah dicari di katalog.">
                <Button @click="openForm(null)"><Plus class="size-4" /> Tambah kategori</Button>
            </PageHeader>


            <div :class="ui.panel">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b bg-muted/40">
                            <tr>
                                <th :class="ui.th">Kategori</th>
                                <th :class="ui.th">Deskripsi</th>
                                <th :class="[ui.th, 'text-right']">Produk</th>
                                <th :class="[ui.th, 'text-right']">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-if="loading">
                                <td colspan="4" class="p-8 text-center text-muted-foreground">Memuat data...</td>
                            </tr>
                            <tr v-else-if="!items.length">
                                <td colspan="4" class="p-8 text-center text-muted-foreground">Belum ada kategori. Klik "Tambah kategori" untuk memulai.</td>
                            </tr>
                            <template v-else>
                                <tr v-for="c in items" :key="c.id" class="hover:bg-muted/30">
                                    <td :class="ui.td">
                                        <div class="flex items-center gap-3">
                                            <img v-if="imageUrl(c.image_path)" :src="imageUrl(c.image_path)!" :alt="c.name" class="size-10 rounded-md object-cover" />
                                            <div v-else class="size-10 rounded-md bg-muted" />
                                            <div>
                                                <p class="font-medium">{{ c.name }}</p>
                                                <p class="text-xs text-muted-foreground">{{ c.slug }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td :class="[ui.td, 'max-w-xs truncate text-muted-foreground']">{{ c.description || '-' }}</td>
                                    <td :class="[ui.td, 'text-right tabular-nums']">{{ c.products_count ?? 0 }}</td>
                                    <td :class="[ui.td, 'text-right']">
                                        <div class="flex justify-end gap-1">
                                            <Button variant="ghost" size="sm" aria-label="Edit" @click="openForm(c)"><Pencil class="size-4" /></Button>
                                            <Button variant="ghost" size="sm" aria-label="Hapus" @click="askDelete(c)"><Trash2 class="size-4 text-destructive" /></Button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <Modal :open="formOpen" :title="editing ? 'Edit kategori' : 'Tambah kategori'" @close="formOpen = false">
            <form id="category-form" class="flex flex-col gap-4" @submit.prevent="save">
                <div>
                    <label for="cat-name" :class="ui.label">Nama kategori</label>
                    <input id="cat-name" v-model="form.name" type="text" :class="[ui.input, errors.name ? ui.invalid : '']" :aria-invalid="!!errors.name" placeholder="Contoh: Rempah & Herbal" />
                    <p v-if="errors.name" :class="ui.error">{{ errors.name[0] }}</p>
                </div>
                <div>
                    <label for="cat-desc" :class="ui.label">Deskripsi</label>
                    <textarea id="cat-desc" v-model="form.description" rows="3" :class="[ui.input, errors.description ? ui.invalid : '']" :aria-invalid="!!errors.description" />
                    <p v-if="errors.description" :class="ui.error" role="alert">{{ errors.description[0] }}</p>
                </div>
                <div>
                    <label for="cat-image" :class="ui.label">Gambar (opsional)</label>
                    <input id="cat-image" type="file" accept="image/jpeg,image/png,image/webp" class="text-sm" :aria-invalid="!!errors.image" @change="onImageChange" />
                    <p v-if="errors.image" :class="ui.error">{{ errors.image[0] }}</p>
                </div>
            </form>
            <template #footer>
                <Button variant="outline" type="button" @click="formOpen = false">Batal</Button>
                <Button type="submit" form="category-form" :disabled="saving">{{ saving ? 'Menyimpan...' : 'Simpan' }}</Button>
            </template>
        </Modal>
    </AppLayout>
</template>
