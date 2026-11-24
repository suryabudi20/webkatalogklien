<script setup lang="ts">
import Notice, { type NoticeData } from '@/components/admin/Notice.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { ApiError, api } from '@/lib/api';
import { errorMessage, flash, imageUrl, ui, type Category, type Product, type Specification } from '@/lib/admin';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { ImagePlus, Plus, Trash2 } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';

const props = defineProps<{ productId?: number }>();

const isEdit = computed(() => !!props.productId);
const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Produk', href: '/admin/products' },
    { title: isEdit.value ? 'Edit produk' : 'Tambah produk', href: isEdit.value ? `/admin/products/${props.productId}/edit` : '/admin/products/create' },
]);

const categories = ref<Category[]>([]);
const loading = ref(true);
const saving = ref(false);
const notice = ref<NoticeData | null>(null);
const errors = ref<Record<string, string[]>>({});

const form = reactive({
    category_id: '' as number | '',
    name: '',
    origin: '',
    grade: '',
    packaging: '',
    moq: '',
    short_description: '',
    full_description: '',
    status: 'draft' as 'draft' | 'published',
    is_featured: false,
    seo_title: '',
    meta_description: '',
    specifications: [] as Specification[],
});

const imageFile = ref<File | null>(null);
const previewUrl = ref<string | null>(null);

function firstError(key: string): string | undefined {
    return errors.value[key]?.[0];
}

const specErrors = computed(() =>
    Object.entries(errors.value)
        .filter(([key]) => key.startsWith('specifications'))
        .map(([, messages]) => messages[0]),
);

function onImageChange(e: Event) {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (!file) return;
    if (previewUrl.value?.startsWith('blob:')) URL.revokeObjectURL(previewUrl.value);
    imageFile.value = file;
    previewUrl.value = URL.createObjectURL(file);
}

function addSpec() {
    form.specifications.push({ attribute_name: '', attribute_value: '', unit: '' });
}
function removeSpec(index: number) {
    form.specifications.splice(index, 1);
}

onMounted(async () => {
    try {
        const catRes = await api.get<{ data: Category[] }>('/categories');
        categories.value = catRes.data;

        if (props.productId) {
            const res = await api.get<{ data: Product }>(`/products/${props.productId}`);
            const p = res.data;
            form.category_id = p.category_id;
            form.name = p.name;
            form.origin = p.origin ?? '';
            form.grade = p.grade ?? '';
            form.packaging = p.packaging ?? '';
            form.moq = p.moq ?? '';
            form.short_description = p.short_description ?? '';
            form.full_description = p.full_description ?? '';
            form.status = p.status;
            form.is_featured = !!p.is_featured;
            form.seo_title = p.seo_title ?? '';
            form.meta_description = p.meta_description ?? '';
            form.specifications = (p.specifications ?? []).map((s) => ({
                attribute_name: s.attribute_name,
                attribute_value: s.attribute_value,
                unit: s.unit ?? '',
            }));
            const primary = p.images?.find((i) => i.is_primary) ?? p.images?.[0];
            previewUrl.value = imageUrl(primary?.image_path);
        }
    } catch (e) {
        notice.value = { type: 'error', text: errorMessage(e) };
    } finally {
        loading.value = false;
    }
});

onBeforeUnmount(() => {
    if (previewUrl.value?.startsWith('blob:')) URL.revokeObjectURL(previewUrl.value);
});

async function submit() {
    saving.value = true;
    errors.value = {};
    notice.value = null;

    if (!isEdit.value && !imageFile.value) {
        errors.value = { primary_image: ['Foto produk wajib diunggah.'] };
        saving.value = false;
        return;
    }

    const fd = new FormData();
    fd.append('category_id', String(form.category_id));
    fd.append('name', form.name);
    fd.append('origin', form.origin);
    fd.append('grade', form.grade);
    fd.append('packaging', form.packaging);
    fd.append('moq', form.moq);
    fd.append('short_description', form.short_description);
    fd.append('full_description', form.full_description);
    fd.append('status', form.status);
    fd.append('is_featured', form.is_featured ? '1' : '0');
    fd.append('seo_title', form.seo_title);
    fd.append('meta_description', form.meta_description);
    if (imageFile.value) fd.append('primary_image', imageFile.value);

    form.specifications
        .filter((s) => s.attribute_name.trim() || s.attribute_value.trim())
        .forEach((s, i) => {
            fd.append(`specifications[${i}][attribute_name]`, s.attribute_name);
            fd.append(`specifications[${i}][attribute_value]`, s.attribute_value);
            fd.append(`specifications[${i}][unit]`, s.unit ?? '');
        });

    try {
        if (isEdit.value) {
            fd.append('sync_specifications', '1');
            fd.append('_method', 'PUT'); // PHP tidak membaca file di request PUT, jadi dikirim sebagai POST
            await api.post(`/products/${props.productId}`, fd);
            flash.set('Produk berhasil diperbarui.');
        } else {
            await api.post('/products', fd);
            flash.set('Produk berhasil dibuat.');
        }
        router.visit('/admin/products');
    } catch (e) {
        if (e instanceof ApiError && e.status === 422) {
            errors.value = e.errors;
            notice.value = { type: 'error', text: 'Data belum lengkap. Periksa kolom yang ditandai.' };
        } else {
            notice.value = { type: 'error', text: errorMessage(e) };
        }
        window.scrollTo({ top: 0, behavior: 'smooth' });
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <Head :title="isEdit ? 'Edit produk' : 'Tambah produk'" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex max-w-4xl flex-col gap-4 p-4">
            <PageHeader
                :title="isEdit ? 'Edit produk' : 'Tambah produk'"
                :description="isEdit ? 'Ubah data produk, lalu simpan.' : 'Isi data produk yang akan tampil di katalog.'"
            />
            <Notice :notice="notice" @dismiss="notice = null" />

            <p v-if="loading" class="py-10 text-center text-muted-foreground">Memuat data...</p>

            <form v-else class="flex flex-col gap-5" @submit.prevent="submit">
                <!-- Informasi utama -->
                <section :class="[ui.panel, 'grid gap-4 p-4 sm:grid-cols-2']">
                    <div class="sm:col-span-2">
                        <label for="name" :class="ui.label">Nama produk</label>
                        <input id="name" v-model="form.name" type="text" :class="ui.input" placeholder="Contoh: Cengkeh Kering Grade AB6" />
                        <p v-if="firstError('name')" :class="ui.error">{{ firstError('name') }}</p>
                    </div>

                    <div>
                        <label for="category" :class="ui.label">Kategori</label>
                        <select id="category" v-model="form.category_id" :class="ui.input">
                            <option value="" disabled>Pilih kategori</option>
                            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                        </select>
                        <p v-if="firstError('category_id')" :class="ui.error">{{ firstError('category_id') }}</p>
                        <p v-if="!categories.length" class="mt-1 text-xs text-muted-foreground">
                            Belum ada kategori. <Link href="/admin/categories" class="underline">Buat kategori dulu</Link>.
                        </p>
                    </div>

                    <div>
                        <label for="status" :class="ui.label">Status</label>
                        <select id="status" v-model="form.status" :class="ui.input">
                            <option value="draft">Draft (belum tampil)</option>
                            <option value="published">Terbit (tampil di katalog)</option>
                        </select>
                        <p v-if="firstError('status')" :class="ui.error">{{ firstError('status') }}</p>
                    </div>

                    <div>
                        <label for="origin" :class="ui.label">Asal</label>
                        <input id="origin" v-model="form.origin" type="text" :class="ui.input" placeholder="Maluku, Indonesia" />
                    </div>
                    <div>
                        <label for="grade" :class="ui.label">Grade</label>
                        <input id="grade" v-model="form.grade" type="text" :class="ui.input" placeholder="Grade AB6 Premium" />
                    </div>
                    <div>
                        <label for="packaging" :class="ui.label">Kemasan</label>
                        <input id="packaging" v-model="form.packaging" type="text" :class="ui.input" placeholder="Sack 25 kg" />
                    </div>
                    <div>
                        <label for="moq" :class="ui.label">Minimum order (MOQ)</label>
                        <input id="moq" v-model="form.moq" type="text" :class="ui.input" placeholder="500 kg" />
                    </div>

                    <label class="flex items-center gap-2 text-sm sm:col-span-2">
                        <input v-model="form.is_featured" type="checkbox" class="size-4 rounded border-input" />
                        Tampilkan sebagai produk unggulan di beranda
                    </label>
                </section>

                <!-- Foto -->
                <section :class="[ui.panel, 'p-4']">
                    <h2 class="mb-3 font-medium">Foto produk</h2>
                    <div class="flex items-center gap-4">
                        <img v-if="previewUrl" :src="previewUrl" alt="Pratinjau foto produk" class="size-28 rounded-lg border object-cover" />
                        <div v-else class="flex size-28 items-center justify-center rounded-lg border border-dashed text-muted-foreground">
                            <ImagePlus class="size-7" />
                        </div>
                        <div class="text-sm">
                            <input id="primary_image" type="file" accept="image/jpeg,image/png,image/webp" class="text-sm" @change="onImageChange" />
                            <p class="mt-1 text-xs text-muted-foreground">
                                JPG, PNG, atau WebP, maksimal 2 MB.{{ isEdit ? ' Kosongkan jika tidak ingin mengganti foto.' : '' }}
                            </p>
                            <p v-if="firstError('primary_image')" :class="ui.error">{{ firstError('primary_image') }}</p>
                        </div>
                    </div>
                </section>

                <!-- Deskripsi -->
                <section :class="[ui.panel, 'flex flex-col gap-4 p-4']">
                    <div>
                        <label for="short_description" :class="ui.label">Deskripsi singkat</label>
                        <textarea id="short_description" v-model="form.short_description" rows="2" :class="ui.input" />
                    </div>
                    <div>
                        <label for="full_description" :class="ui.label">Deskripsi lengkap</label>
                        <textarea id="full_description" v-model="form.full_description" rows="5" :class="ui.input" />
                    </div>
                </section>

                <!-- Spesifikasi -->
                <section :class="[ui.panel, 'p-4']">
                    <div class="mb-3 flex items-center justify-between">
                        <div>
                            <h2 class="font-medium">Spesifikasi teknis</h2>
                            <p class="text-xs text-muted-foreground">Contoh: Kadar Air · 11.5 · %</p>
                        </div>
                        <Button type="button" variant="outline" size="sm" @click="addSpec"><Plus class="size-4" /> Tambah baris</Button>
                    </div>

                    <p v-if="!form.specifications.length" class="rounded-md border border-dashed p-4 text-center text-sm text-muted-foreground">
                        Belum ada spesifikasi.
                    </p>

                    <div v-for="(spec, i) in form.specifications" :key="i" class="mb-2 grid grid-cols-12 gap-2">
                        <input v-model="spec.attribute_name" type="text" placeholder="Nama (mis. Kadar Air)" :class="[ui.input, 'col-span-12 sm:col-span-5']" :aria-label="`Nama spesifikasi ${i + 1}`" />
                        <input v-model="spec.attribute_value" type="text" placeholder="Nilai" :class="[ui.input, 'col-span-7 sm:col-span-4']" :aria-label="`Nilai spesifikasi ${i + 1}`" />
                        <input v-model="spec.unit" type="text" placeholder="Satuan" :class="[ui.input, 'col-span-3 sm:col-span-2']" :aria-label="`Satuan spesifikasi ${i + 1}`" />
                        <Button type="button" variant="ghost" size="sm" class="col-span-2 sm:col-span-1" aria-label="Hapus baris" @click="removeSpec(i)">
                            <Trash2 class="size-4 text-red-600" />
                        </Button>
                    </div>
                    <p v-for="(msg, i) in specErrors" :key="i" :class="ui.error">{{ msg }}</p>
                </section>

                <!-- SEO -->
                <section :class="[ui.panel, 'flex flex-col gap-4 p-4']">
                    <div>
                        <h2 class="font-medium">SEO (opsional)</h2>
                        <p class="text-xs text-muted-foreground">Judul dan deskripsi yang muncul di hasil pencarian Google.</p>
                    </div>
                    <div>
                        <label for="seo_title" :class="ui.label">Judul SEO</label>
                        <input id="seo_title" v-model="form.seo_title" type="text" :class="ui.input" />
                    </div>
                    <div>
                        <label for="meta_description" :class="ui.label">Meta deskripsi</label>
                        <textarea id="meta_description" v-model="form.meta_description" rows="2" :class="ui.input" />
                    </div>
                </section>

                <div class="flex justify-end gap-2">
                    <Button as-child variant="outline"><Link href="/admin/products">Batal</Link></Button>
                    <Button type="submit" :disabled="saving">{{ saving ? 'Menyimpan...' : isEdit ? 'Simpan perubahan' : 'Simpan produk' }}</Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
