<script setup lang="ts">
import Notice, { type NoticeData } from '@/components/admin/Notice.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { ApiError, api } from '@/lib/api';
import { errorMessage, imageUrl, ui } from '@/lib/admin';
import {
    LANGS,
    PLAIN_KEYS,
    TRANSLATABLE_KEYS,
    defaultIntroImage,
    defaultPlain,
    defaultProcessSteps,
    defaultTexts,
    defaultWhyChooseUs,
    type BilingualItem,
    type Lang,
} from '@/lib/siteDefaults';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, ExternalLink, Plus, Trash2 } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, reactive, ref } from 'vue';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Tampilan Website', href: '/admin/website' }];

/* ---------- Definisi form ---------- */
interface Field {
    key: string;
    label: string;
    kind?: 'text' | 'textarea';
    plain?: boolean; // sama untuk semua bahasa
    hint?: string;
}
type ImageKey = 'logo_image' | 'intro_image' | 'hero_media_file';
interface Group {
    title: string;
    description?: string;
    fields: Field[];
    image?: { key: 'logo_image' | 'intro_image'; label: string; hint: string };
    heroMedia?: boolean;
}
type TabId = 'brand' | 'stats' | 'intro' | 'why' | 'process';

const tabs: { id: TabId; label: string; groups: Group[] }[] = [
    {
        id: 'brand',
        label: 'Logo & Hero',
        groups: [
            {
                title: 'Logo & nama brand',
                description: 'Nama perusahaan diubah di menu Profil Perusahaan.',
                image: {
                    key: 'logo_image',
                    label: 'Gambar logo (opsional)',
                    hint: 'JPG, PNG, atau WebP, maks. 2 MB. PNG transparan akan tampil tanpa kotak latar. Jika diisi, menggantikan huruf logo.',
                },
                fields: [
                    { key: 'logo_text', label: 'Huruf logo', plain: true, hint: 'Dipakai bila tidak ada gambar logo. Cukup 1–2 huruf.' },
                    { key: 'brand_subtitle', label: 'Teks di bawah nama perusahaan' },
                    { key: 'nav_cta_label', label: 'Tulisan tombol di kanan atas' },
                ],
            },
            {
                title: 'Hero (bagian paling atas)',
                heroMedia: true,
                fields: [
                    { key: 'hero_tagline', label: 'Label kecil di atas judul' },
                    { key: 'hero_title', label: 'Judul utama', kind: 'textarea' },
                    { key: 'hero_description', label: 'Deskripsi', kind: 'textarea' },
                    { key: 'hero_primary_button', label: 'Tombol utama' },
                    { key: 'hero_secondary_button', label: 'Tombol kedua' },
                ],
            },
        ],
    },
    {
        id: 'stats',
        label: 'Statistik',
        groups: [
            {
                title: 'Judul bagian',
                fields: [
                    { key: 'stats_label', label: 'Label kecil' },
                    { key: 'stats_title', label: 'Judul' },
                    { key: 'stats_subtitle', label: 'Subjudul', kind: 'textarea' },
                ],
            },
            {
                title: 'Empat angka',
                description: 'Tulis angkanya saja, tanda + otomatis ditambahkan. Angka sama untuk semua bahasa, keterangannya per bahasa.',
                fields: [
                    { key: 'stat_buyers', label: 'Angka 1', plain: true },
                    { key: 'stat_buyers_label', label: 'Keterangan 1' },
                    { key: 'stat_distributors', label: 'Angka 2', plain: true },
                    { key: 'stat_distributors_label', label: 'Keterangan 2' },
                    { key: 'stat_commodities', label: 'Angka 3', plain: true, hint: 'Kosongkan agar otomatis menghitung jumlah produk yang terbit.' },
                    { key: 'stat_commodities_label', label: 'Keterangan 3' },
                    { key: 'stat_years', label: 'Angka 4', plain: true },
                    { key: 'stat_years_label', label: 'Keterangan 4' },
                ],
            },
        ],
    },
    {
        id: 'intro',
        label: 'Perkenalan & Footer',
        groups: [
            {
                title: 'Perkenalan perusahaan',
                description: 'Paragraf deskripsi di bagian ini diambil dari “Deskripsi singkat” di menu Profil Perusahaan.',
                image: { key: 'intro_image', label: 'Foto perkenalan', hint: 'JPG/PNG/WebP, maks. 2 MB. Kosongkan untuk memakai foto bawaan.' },
                fields: [
                    { key: 'intro_label', label: 'Label kecil' },
                    { key: 'intro_title', label: 'Judul', kind: 'textarea' },
                    { key: 'intro_button', label: 'Tulisan tombol' },
                    { key: 'intro_card_title', label: 'Judul kartu di atas foto' },
                    { key: 'intro_card_text', label: 'Isi kartu di atas foto', kind: 'textarea' },
                ],
            },
            {
                title: 'Produk unggulan',
                fields: [
                    { key: 'featured_label', label: 'Label kecil' },
                    { key: 'featured_title', label: 'Judul' },
                ],
            },
            {
                title: 'Footer',
                fields: [{ key: 'footer_tagline', label: 'Tulisan kecil di pojok kanan bawah' }],
            },
        ],
    },
    {
        id: 'why',
        label: 'Keunggulan',
        groups: [
            {
                title: 'Judul bagian',
                description: 'Di judul, tulis {company} untuk otomatis diganti nama perusahaan.',
                fields: [
                    { key: 'why_label', label: 'Label kecil' },
                    { key: 'why_title', label: 'Judul' },
                    { key: 'why_subtitle', label: 'Subjudul', kind: 'textarea' },
                ],
            },
        ],
    },
    {
        id: 'process',
        label: 'Proses',
        groups: [
            {
                title: 'Judul bagian',
                fields: [
                    { key: 'process_label', label: 'Label kecil' },
                    { key: 'process_title', label: 'Judul' },
                    { key: 'process_subtitle', label: 'Subjudul', kind: 'textarea' },
                ],
            },
        ],
    },
];

const activeTab = ref<TabId>('brand');
const editLang = ref<Lang>('en');
const otherLangLabel = () => (editLang.value === 'en' ? 'Indonesia' : 'English');

/* ---------- State ---------- */
const loading = ref(true);
const saving = ref(false);
const notice = ref<NoticeData | null>(null);

const texts = reactive<Record<Lang, Record<string, string>>>({ en: { ...defaultTexts.en }, id: { ...defaultTexts.id } });
const plain = reactive<Record<string, string>>({ ...defaultPlain });

interface Item {
    title_en: string;
    description_en: string;
    title_id: string;
    description_id: string;
    is_active: boolean;
}
const whyItems = ref<Item[]>([]);
const steps = ref<Item[]>([]);

const previews = reactive<Record<ImageKey, string | null>>({ logo_image: null, intro_image: defaultIntroImage, hero_media_file: null });
const previewIsVideo = reactive<Record<ImageKey, boolean>>({ logo_image: false, intro_image: false, hero_media_file: false });
const files = reactive<Record<ImageKey, File | null>>({ logo_image: null, intro_image: null, hero_media_file: null });
const removed = reactive<Record<ImageKey, boolean>>({ logo_image: false, intro_image: false, hero_media_file: false });

const isVideoUrl = (url?: string | null) => !!url && /\.(mp4|webm|ogg)(\?.*)?$/i.test(url);

const normalize = (i: any): Item => ({
    title_en: i.title_en ?? i.title ?? '',
    description_en: i.description_en ?? i.description ?? '',
    title_id: i.title_id ?? i.title ?? '',
    description_id: i.description_id ?? i.description ?? '',
    is_active: ![false, 0, '0'].includes(i.is_active),
});

function parseList(raw?: string | null): BilingualItem[] | null {
    if (!raw) return null;
    try {
        const parsed = JSON.parse(String(raw));
        return Array.isArray(parsed) ? parsed : null;
    } catch {
        return null;
    }
}

function applyPayload(data: { settings: Record<string, string | null> | []; why_choose_us: any[] }) {
    const s = (Array.isArray(data.settings) ? {} : data.settings) as Record<string, string | null>;

    // Teks per bahasa: nilai tersimpan -> format lama -> teks bawaan
    for (const lang of LANGS.map((l) => l.code)) {
        for (const key of TRANSLATABLE_KEYS) {
            texts[lang][key] = s[`${key}_${lang}`] || s[key] || defaultTexts[lang][key];
        }
    }
    for (const key of PLAIN_KEYS) plain[key] = s[key] ?? defaultPlain[key];
    if (!s.hero_media_url && s.hero_video_url) plain.hero_media_url = String(s.hero_video_url); // pengaturan versi lama

    // File
    previews.logo_image = imageUrl(s.logo_image);
    previews.intro_image = imageUrl(s.intro_image) ?? defaultIntroImage;
    previews.hero_media_file = imageUrl(s.hero_media_file);
    previewIsVideo.hero_media_file = isVideoUrl(s.hero_media_file);
    (Object.keys(files) as ImageKey[]).forEach((k) => {
        files[k] = null;
        removed[k] = false;
    });

    // Keunggulan: JSON dua bahasa -> tabel lama -> bawaan
    whyItems.value = (parseList(s.why_items) ?? (data.why_choose_us.length ? data.why_choose_us : defaultWhyChooseUs)).map(normalize);
    // Proses
    steps.value = (parseList(s.process_steps) ?? defaultProcessSteps).map(normalize);
}

onMounted(async () => {
    try {
        const res = await api.get<{ data: any }>('/website-settings');
        applyPayload(res.data);
    } catch (e) {
        notice.value = { type: 'error', text: errorMessage(e) };
        applyPayload({ settings: {}, why_choose_us: [] });
    } finally {
        loading.value = false;
    }
});

onBeforeUnmount(() => {
    Object.values(previews).forEach((p) => p?.startsWith('blob:') && URL.revokeObjectURL(p));
});

/* ---------- Isi field per bahasa ---------- */
const getVal = (f: Field): string => (f.plain ? (plain[f.key] ?? '') : (texts[editLang.value][f.key] ?? ''));
const setVal = (f: Field, value: string) => {
    if (f.plain) plain[f.key] = value;
    else texts[editLang.value][f.key] = value;
};

type ItemField = 'title' | 'description';
const getItem = (item: Item, field: ItemField, lang: Lang = editLang.value): string => (item as any)[`${field}_${lang}`] ?? '';
const setItem = (item: Item, field: ItemField, value: string) => {
    (item as any)[`${field}_${editLang.value}`] = value;
};
const otherEmpty = (item: Item) => {
    const other: Lang = editLang.value === 'en' ? 'id' : 'en';
    return !getItem(item, 'title', other);
};

/* ---------- File ---------- */
function onFile(key: ImageKey, e: Event) {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (!file) return;
    if (previews[key]?.startsWith('blob:')) URL.revokeObjectURL(previews[key]!);
    files[key] = file;
    removed[key] = false;
    previews[key] = URL.createObjectURL(file);
    previewIsVideo[key] = file.type.startsWith('video/');
}
function removeFile(key: ImageKey) {
    files[key] = null;
    removed[key] = true;
    previews[key] = key === 'intro_image' ? defaultIntroImage : null;
    previewIsVideo[key] = false;
}

const heroPreview = () => previews.hero_media_file || plain.hero_media_url || null;
const heroPreviewIsVideo = () => (previews.hero_media_file ? previewIsVideo.hero_media_file : isVideoUrl(plain.hero_media_url));

/* ---------- Daftar ---------- */
function move<T>(list: T[], from: number, to: number) {
    if (to < 0 || to >= list.length) return;
    const [item] = list.splice(from, 1);
    list.splice(to, 0, item);
}
const emptyItem = (): Item => ({ title_en: '', description_en: '', title_id: '', description_id: '', is_active: true });

/* ---------- Simpan ---------- */
async function save() {
    notice.value = null;

    const blank = (list: Item[]) => list.findIndex((i) => !i.title_en.trim() && !i.title_id.trim());
    const wi = blank(whyItems.value);
    const si = blank(steps.value);
    if (wi >= 0 || si >= 0) {
        notice.value = {
            type: 'error',
            text: wi >= 0 ? `Poin keunggulan ${wi + 1} belum punya judul. Isi judul atau hapus poinnya.` : `Langkah proses ${si + 1} belum punya judul. Isi judul atau hapus langkahnya.`,
        };
        window.scrollTo({ top: 0, behavior: 'smooth' });
        return;
    }

    saving.value = true;
    const fd = new FormData();

    TRANSLATABLE_KEYS.forEach((key) => {
        fd.append(`settings[${key}_en]`, texts.en[key] ?? '');
        fd.append(`settings[${key}_id]`, texts.id[key] ?? '');
    });
    PLAIN_KEYS.forEach((key) => fd.append(`settings[${key}]`, plain[key] ?? ''));

    (Object.keys(files) as ImageKey[]).forEach((key) => {
        if (files[key]) fd.append(key, files[key]!);
        else if (removed[key]) fd.append('remove_files[]', key);
    });

    const appendList = (name: string, list: Item[], withActive: boolean) =>
        list.forEach((item, i) => {
            fd.append(`${name}[${i}][title_en]`, item.title_en);
            fd.append(`${name}[${i}][description_en]`, item.description_en);
            fd.append(`${name}[${i}][title_id]`, item.title_id);
            fd.append(`${name}[${i}][description_id]`, item.description_id);
            if (withActive) fd.append(`${name}[${i}][is_active]`, item.is_active ? '1' : '0');
        });

    fd.append('sync_why_choose_us', '1');
    appendList('why_choose_us', whyItems.value, true);
    fd.append('sync_process_steps', '1');
    appendList('process_steps', steps.value, false);

    try {
        const res = await api.post<{ message: string; data: any }>('/website-settings', fd);
        applyPayload(res.data);
        notice.value = { type: 'success', text: res.message };
    } catch (e) {
        if (e instanceof ApiError && e.status === 422) {
            const first = Object.values(e.errors).flat().slice(0, 3).join(' ');
            notice.value = { type: 'error', text: `Data belum valid. ${first}` };
        } else {
            notice.value = { type: 'error', text: errorMessage(e) };
        }
    } finally {
        saving.value = false;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
}

const checker = 'background: repeating-conic-gradient(#e5e7eb 0% 25%, #ffffff 0% 50%) 50% / 14px 14px';
</script>

<template>
    <Head title="Tampilan Website" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex max-w-4xl flex-col gap-4 p-4">
            <PageHeader title="Tampilan Website" description="Ubah teks, logo, dan gambar di halaman depan, dalam bahasa English dan Indonesia.">
                <Button as-child variant="outline">
                    <a href="/" target="_blank" rel="noopener"><ExternalLink class="size-4" /> Lihat website</a>
                </Button>
            </PageHeader>

            <Notice :notice="notice" @dismiss="notice = null" />

            <p v-if="loading" class="py-10 text-center text-muted-foreground">Memuat data...</p>

            <template v-else>
                <!-- Bahasa yang diedit -->
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border bg-muted/30 px-4 py-3">
                    <div>
                        <p class="text-sm font-medium">Bahasa yang sedang diedit</p>
                        <p class="text-xs text-muted-foreground">Isi tiap bahasa secara terpisah. Kolom yang kosong memakai teks bawaan.</p>
                    </div>
                    <div class="flex overflow-hidden rounded-lg border" role="group" aria-label="Bahasa yang diedit">
                        <button
                            v-for="l in LANGS"
                            :key="l.code"
                            type="button"
                            :aria-pressed="editLang === l.code"
                            class="px-4 py-1.5 text-sm transition"
                            :class="editLang === l.code ? 'bg-primary font-medium text-primary-foreground' : 'bg-background hover:bg-muted'"
                            @click="editLang = l.code"
                        >
                            {{ l.label }}
                        </button>
                    </div>
                </div>

                <!-- Tab -->
                <div class="flex flex-wrap gap-1 border-b" role="tablist">
                    <button
                        v-for="tab in tabs"
                        :key="tab.id"
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === tab.id"
                        class="-mb-px border-b-2 px-3 py-2 text-sm transition"
                        :class="activeTab === tab.id ? 'border-primary font-medium' : 'border-transparent text-muted-foreground hover:text-foreground'"
                        @click="activeTab = tab.id"
                    >
                        {{ tab.label }}
                    </button>
                </div>

                <!-- Isi tab -->
                <template v-for="tab in tabs" :key="tab.id">
                    <div v-show="activeTab === tab.id" class="flex flex-col gap-4">
                        <section v-for="group in tab.groups" :key="group.title" :class="[ui.panel, 'p-4']">
                            <h2 class="font-medium">{{ group.title }}</h2>
                            <p v-if="group.description" class="mt-0.5 text-xs text-muted-foreground">{{ group.description }}</p>

                            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                                <!-- Gambar (logo / foto perkenalan) -->
                                <div v-if="group.image" class="sm:col-span-2">
                                    <span :class="ui.label">{{ group.image.label }}</span>
                                    <div class="flex items-center gap-4">
                                        <div
                                            class="flex size-20 items-center justify-center overflow-hidden rounded-lg border"
                                            :style="group.image.key === 'logo_image' ? checker : ''"
                                        >
                                            <img v-if="previews[group.image.key]" :src="previews[group.image.key]!" :alt="group.image.label" class="max-h-full max-w-full object-contain" />
                                            <span v-else class="text-xs text-muted-foreground">Belum ada</span>
                                        </div>
                                        <div class="text-sm">
                                            <input type="file" accept="image/jpeg,image/png,image/webp" class="text-sm" @change="onFile(group.image.key, $event)" />
                                            <p class="mt-1 text-xs text-muted-foreground">{{ group.image.hint }}</p>
                                            <button
                                                v-if="previews[group.image.key] && (group.image.key === 'logo_image' || previews[group.image.key] !== defaultIntroImage)"
                                                type="button"
                                                class="mt-1 text-xs text-red-600 underline"
                                                @click="removeFile(group.image.key)"
                                            >
                                                Hapus gambar
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Latar hero: unggah atau link, video atau gambar -->
                                <div v-if="group.heroMedia" class="rounded-lg border bg-muted/20 p-3 sm:col-span-2">
                                    <span :class="ui.label">Latar hero (video atau gambar)</span>
                                    <div class="flex flex-col gap-4 sm:flex-row">
                                        <div class="h-28 w-full shrink-0 overflow-hidden rounded-lg border bg-black/5 sm:w-48">
                                            <video v-if="heroPreview() && heroPreviewIsVideo()" :key="heroPreview()!" :src="heroPreview()!" muted loop autoplay playsinline class="h-full w-full object-cover" />
                                            <img v-else-if="heroPreview()" :src="heroPreview()!" alt="Pratinjau latar hero" class="h-full w-full object-cover" />
                                            <div v-else class="flex h-full items-center justify-center px-2 text-center text-xs text-muted-foreground">Memakai video bawaan</div>
                                        </div>
                                        <div class="flex-1 space-y-3 text-sm">
                                            <div>
                                                <label for="hero_media_file" class="mb-1 block text-xs font-medium">Unggah file</label>
                                                <input id="hero_media_file" type="file" accept="video/mp4,video/webm,image/jpeg,image/png,image/webp" class="text-sm" @change="onFile('hero_media_file', $event)" />
                                                <p class="mt-1 text-xs text-muted-foreground">Video MP4/WebM maks. 50 MB, atau gambar JPG/PNG/WebP. Video besar bisa ditolak server bila batas upload PHP kecil.</p>
                                                <button v-if="previews.hero_media_file" type="button" class="mt-1 text-xs text-red-600 underline" @click="removeFile('hero_media_file')">Hapus file unggahan</button>
                                            </div>
                                            <div>
                                                <label for="hero_media_url" class="mb-1 block text-xs font-medium">…atau tempel link</label>
                                                <input id="hero_media_url" v-model="plain.hero_media_url" type="url" placeholder="https://contoh.com/video.mp4 atau https://contoh.com/foto.jpg" :class="ui.input" />
                                                <p class="mt-1 text-xs text-muted-foreground">Link langsung ke file video (.mp4/.webm) atau gambar. Jika file diunggah, file itu yang dipakai. Kosongkan keduanya untuk video bawaan.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Teks -->
                                <div v-for="f in group.fields" :key="f.key" :class="f.kind === 'textarea' ? 'sm:col-span-2' : ''">
                                    <label :for="f.key" :class="ui.label">
                                        {{ f.label }}
                                        <span v-if="f.plain" class="ml-1 rounded bg-muted px-1.5 py-0.5 text-[10px] font-normal text-muted-foreground">semua bahasa</span>
                                        <span v-else class="ml-1 rounded bg-muted px-1.5 py-0.5 text-[10px] font-normal uppercase text-muted-foreground">{{ editLang }}</span>
                                    </label>
                                    <textarea v-if="f.kind === 'textarea'" :id="f.key" :value="getVal(f)" rows="3" :class="ui.input" @input="setVal(f, ($event.target as HTMLTextAreaElement).value)" />
                                    <input v-else :id="f.key" :value="getVal(f)" type="text" :class="ui.input" @input="setVal(f, ($event.target as HTMLInputElement).value)" />
                                    <p v-if="f.hint" class="mt-1 text-xs text-muted-foreground">{{ f.hint }}</p>
                                </div>
                            </div>
                        </section>

                        <!-- Daftar keunggulan -->
                        <section v-if="tab.id === 'why'" :class="[ui.panel, 'p-4']">
                            <div class="mb-3 flex items-center justify-between">
                                <div>
                                    <h2 class="font-medium">Poin keunggulan <span class="ml-1 rounded bg-muted px-1.5 py-0.5 text-[10px] font-normal uppercase text-muted-foreground">{{ editLang }}</span></h2>
                                    <p class="text-xs text-muted-foreground">Maksimal 12 poin. Urutan di sini = urutan di website. Ganti bahasa di atas untuk mengisi terjemahannya.</p>
                                </div>
                                <Button type="button" variant="outline" size="sm" :disabled="whyItems.length >= 12" @click="whyItems.push(emptyItem())">
                                    <Plus class="size-4" /> Tambah poin
                                </Button>
                            </div>

                            <p v-if="!whyItems.length" class="rounded-md border border-dashed p-4 text-center text-sm text-muted-foreground">Belum ada poin. Bagian ini tidak akan tampil di website.</p>

                            <div v-for="(item, i) in whyItems" :key="i" class="mb-3 flex flex-col gap-2 rounded-lg border p-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-medium text-muted-foreground">Poin {{ i + 1 }}</span>
                                    <div class="flex gap-1">
                                        <Button type="button" variant="ghost" size="sm" :disabled="i === 0" aria-label="Naikkan" @click="move(whyItems, i, i - 1)"><ArrowUp class="size-4" /></Button>
                                        <Button type="button" variant="ghost" size="sm" :disabled="i === whyItems.length - 1" aria-label="Turunkan" @click="move(whyItems, i, i + 1)"><ArrowDown class="size-4" /></Button>
                                        <Button type="button" variant="ghost" size="sm" aria-label="Hapus poin" @click="whyItems.splice(i, 1)"><Trash2 class="size-4 text-red-600" /></Button>
                                    </div>
                                </div>
                                <input :value="getItem(item, 'title')" type="text" placeholder="Judul poin" :class="ui.input" :aria-label="`Judul poin ${i + 1}`" @input="setItem(item, 'title', ($event.target as HTMLInputElement).value)" />
                                <textarea :value="getItem(item, 'description')" rows="2" placeholder="Penjelasan singkat" :class="ui.input" :aria-label="`Penjelasan poin ${i + 1}`" @input="setItem(item, 'description', ($event.target as HTMLTextAreaElement).value)" />
                                <p v-if="otherEmpty(item)" class="text-xs text-amber-600">Versi {{ otherLangLabel() }} belum diisi, website akan memakai versi {{ editLang === 'en' ? 'English' : 'Indonesia' }} sebagai gantinya.</p>
                                <label class="flex items-center gap-2 text-sm"><input v-model="item.is_active" type="checkbox" class="size-4 rounded border-input" /> Tampilkan di website</label>
                            </div>
                        </section>

                        <!-- Daftar langkah proses -->
                        <section v-if="tab.id === 'process'" :class="[ui.panel, 'p-4']">
                            <div class="mb-3 flex items-center justify-between">
                                <div>
                                    <h2 class="font-medium">Langkah proses <span class="ml-1 rounded bg-muted px-1.5 py-0.5 text-[10px] font-normal uppercase text-muted-foreground">{{ editLang }}</span></h2>
                                    <p class="text-xs text-muted-foreground">Maksimal 8 langkah. Nomor 01, 02, dst. dibuat otomatis. Ganti bahasa di atas untuk mengisi terjemahannya.</p>
                                </div>
                                <Button type="button" variant="outline" size="sm" :disabled="steps.length >= 8" @click="steps.push(emptyItem())">
                                    <Plus class="size-4" /> Tambah langkah
                                </Button>
                            </div>

                            <p v-if="!steps.length" class="rounded-md border border-dashed p-4 text-center text-sm text-muted-foreground">Belum ada langkah. Bagian ini tidak akan tampil di website.</p>

                            <div v-for="(step, i) in steps" :key="i" class="mb-3 flex flex-col gap-2 rounded-lg border p-3">
                                <div class="flex items-center justify-between">
                                    <span class="font-mono text-sm font-semibold text-muted-foreground">{{ String(i + 1).padStart(2, '0') }}</span>
                                    <div class="flex gap-1">
                                        <Button type="button" variant="ghost" size="sm" :disabled="i === 0" aria-label="Naikkan" @click="move(steps, i, i - 1)"><ArrowUp class="size-4" /></Button>
                                        <Button type="button" variant="ghost" size="sm" :disabled="i === steps.length - 1" aria-label="Turunkan" @click="move(steps, i, i + 1)"><ArrowDown class="size-4" /></Button>
                                        <Button type="button" variant="ghost" size="sm" aria-label="Hapus langkah" @click="steps.splice(i, 1)"><Trash2 class="size-4 text-red-600" /></Button>
                                    </div>
                                </div>
                                <input :value="getItem(step, 'title')" type="text" placeholder="Judul langkah" :class="ui.input" :aria-label="`Judul langkah ${i + 1}`" @input="setItem(step, 'title', ($event.target as HTMLInputElement).value)" />
                                <textarea :value="getItem(step, 'description')" rows="2" placeholder="Penjelasan singkat" :class="ui.input" :aria-label="`Penjelasan langkah ${i + 1}`" @input="setItem(step, 'description', ($event.target as HTMLTextAreaElement).value)" />
                                <p v-if="otherEmpty(step)" class="text-xs text-amber-600">Versi {{ otherLangLabel() }} belum diisi, website akan memakai versi {{ editLang === 'en' ? 'English' : 'Indonesia' }} sebagai gantinya.</p>
                            </div>
                        </section>
                    </div>
                </template>

                <p class="text-xs text-muted-foreground">
                    Nama perusahaan, deskripsi, visi/misi, foto perusahaan, dan kontak (termasuk peta) diubah di <Link href="/admin/company" class="underline">Profil Perusahaan</Link>.
                </p>

                <!-- Bar simpan -->
                <div class="sticky bottom-0 -mx-4 flex items-center justify-between gap-3 border-t bg-background/95 px-4 py-3 backdrop-blur">
                    <span class="text-xs text-muted-foreground">Semua tab dan kedua bahasa disimpan sekaligus.</span>
                    <Button :disabled="saving" @click="save">{{ saving ? 'Menyimpan...' : 'Simpan perubahan' }}</Button>
                </div>
            </template>
        </div>
    </AppLayout>
</template>
