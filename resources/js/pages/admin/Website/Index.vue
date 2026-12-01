<script setup lang="ts">
import { confirmAction, modalAlert, useNoticeToast } from '@/lib/notify';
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
import { nextTick, onBeforeUnmount, onMounted, reactive, ref } from 'vue';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Tampilan Website', href: '/admin/website' }];

/* ---------- Definisi form ---------- */
interface Field {
    key: string;
    label: string;
    kind?: 'text' | 'textarea';
    plain?: boolean; // sama untuk semua bahasa
    hint?: string;
}
type ImageKey = 'logo_image' | 'intro_image' | 'hero_video_file' | 'hero_image_file';
interface Group {
    title: string;
    description?: string;
    fields: Field[];
    image?: { key: 'logo_image' | 'intro_image'; label: string; hint: string };
    heroMedia?: boolean;
}
type TabId = 'brand' | 'stats' | 'intro' | 'why' | 'process' | 'about';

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
        id: 'about',
        label: 'Halaman About',
        groups: [
            {
                title: 'Tentang logo',
                description:
                    'Tampil di halaman About, setelah Visi & Misi, bersama logo perusahaan. Kosongkan judul dan isi (serta makna logo) agar bagian ini tidak tampil.',
                fields: [
                    { key: 'about_logo_label', label: 'Label kecil' },
                    { key: 'about_logo_title', label: 'Judul', hint: 'Contoh: Filosofi di Balik Logo Kami' },
                    { key: 'about_logo_text', label: 'Filosofi / cerita logo', kind: 'textarea' },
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

/* ---------- Validasi inline ---------- */
const errors = ref<Record<string, string[]>>({});
const invalid = 'border-destructive focus-visible:border-destructive focus-visible:ring-destructive/25';
const firstErr = (...keys: string[]): string | undefined => keys.map((k) => errors.value[k]?.[0]).find(Boolean);
/** Pesan untuk satu kolom teks pada bahasa yang sedang diedit. */
const fieldErr = (f: { key: string; plain?: boolean }) => (f.plain ? firstErr(`settings.${f.key}`) : firstErr(`settings.${f.key}_${editLang.value}`, `settings.${f.key}`));
/** Pesan untuk satu baris daftar (keunggulan / proses / makna logo). */
const itemErr = (prefix: string, i: number): string | undefined => {
    const hit = Object.keys(errors.value).find((k) => k.startsWith(`${prefix}.${i}.`));
    return hit ? errors.value[hit][0] : undefined;
};
const tabForKey = (key: string): TabId => {
    if (key.startsWith('why_choose_us') || /settings\.why_/.test(key)) return 'why';
    if (key.startsWith('process_steps') || /settings\.process_/.test(key)) return 'process';
    if (key.startsWith('logo_meanings') || /settings\.about_logo/.test(key)) return 'about';
    if (/settings\.stat/.test(key)) return 'stats';
    if (/settings\.(intro|featured|footer)/.test(key) || key === 'intro_image') return 'intro';
    return 'brand';
};
async function showErrors(errs: Record<string, string[]>) {
    errors.value = errs;
    notice.value = { type: 'error', text: 'Ada isian yang belum benar. Periksa kolom yang ditandai merah.' };
    const first = Object.keys(errs)[0];
    if (first) {
        activeTab.value = tabForKey(first);
        const lang = first.match(/_(en|id)(\.|$)/);
        if (lang) editLang.value = lang[1] as Lang;
        await nextTick();
        document.querySelector('[aria-invalid="true"], [data-field-error]')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
}
const editLang = ref<Lang>('en');
const otherLangLabel = () => (editLang.value === 'en' ? 'Indonesia' : 'English');

/* ---------- State ---------- */
const loading = ref(true);
const loadFailed = ref(false);
const saving = ref(false);
const notice = useNoticeToast();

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
const logoMeanings = ref<Item[]>([]);

const NO_FILES = { logo_image: null, intro_image: null, hero_video_file: null, hero_image_file: null };
const previews = reactive<Record<ImageKey, string | null>>({ ...NO_FILES, intro_image: defaultIntroImage });
const previewIsVideo = reactive<Record<ImageKey, boolean>>({ logo_image: false, intro_image: false, hero_video_file: false, hero_image_file: false });
const files = reactive<Record<ImageKey, File | null>>({ ...NO_FILES });
const removed = reactive<Record<ImageKey, boolean>>({ logo_image: false, intro_image: false, hero_video_file: false, hero_image_file: false });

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

    // File
    previews.logo_image = imageUrl(s.logo_image);
    previews.intro_image = imageUrl(s.intro_image) ?? defaultIntroImage;
    // Hero: video & foto punya tempat sendiri. Format lama (satu tempat) dibaca ke tempat yang sesuai.
    const legacyFile = s.hero_media_file;
    const legacyUrl = s.hero_media_url;
    const videoFile = s.hero_video_file || (isVideoUrl(legacyFile) ? legacyFile : null);
    const imageFile = s.hero_image_file || (legacyFile && !isVideoUrl(legacyFile) ? legacyFile : null);
    previews.hero_video_file = imageUrl(videoFile);
    previews.hero_image_file = imageUrl(imageFile);
    previewIsVideo.hero_video_file = true;
    plain.hero_video_url = s.hero_video_url || (isVideoUrl(legacyUrl) ? String(legacyUrl) : '');
    plain.hero_image_url = s.hero_image_url || (legacyUrl && !isVideoUrl(legacyUrl) ? String(legacyUrl) : '');
    (Object.keys(files) as ImageKey[]).forEach((k) => {
        files[k] = null;
        removed[k] = false;
    });

    // Keunggulan: JSON dua bahasa -> tabel lama -> bawaan
    whyItems.value = (parseList(s.why_items) ?? (data.why_choose_us.length ? data.why_choose_us : defaultWhyChooseUs)).map(normalize);
    // Proses
    steps.value = (parseList(s.process_steps) ?? defaultProcessSteps).map(normalize);
    // Makna logo
    logoMeanings.value = (parseList(s.logo_meanings) ?? []).map(normalize);

    // Jenis yang tampil: pakai yang tersimpan, atau tebak dari media yang ada
    const hasVideo = !!(videoFile || plain.hero_video_url);
    const hasImage = !!(imageFile || plain.hero_image_url);
    plain.hero_media_type = s.hero_media_type === 'video' || s.hero_media_type === 'image' ? String(s.hero_media_type) : hasVideo && !hasImage ? 'video' : 'image';
}

async function load() {
    loading.value = true;
    loadFailed.value = false;
    try {
        const res = await api.get<{ data: any }>('/website-settings');
        applyPayload(res.data);
    } catch (e) {
        // Form tidak ditampilkan agar tidak ada teks bawaan yang tersimpan menimpa data asli.
        loadFailed.value = true;
        modalAlert({ icon: 'error', title: 'Data tidak dapat dimuat', text: `${errorMessage(e)} Pengaturan Anda aman, tidak ada yang diubah. Coba muat ulang.`, confirmText: 'Mengerti' });
    } finally {
        loading.value = false;
    }
}

onMounted(load);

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
async function removeFile(key: ImageKey) {
    const ok = await confirmAction({
        title: 'Hapus file ini?',
        text: 'File akan benar-benar dihapus setelah Anda menekan “Simpan perubahan”.',
        confirmText: 'Ya, hapus',
        danger: true,
    });
    if (!ok) return;
    if (previews[key]?.startsWith('blob:')) URL.revokeObjectURL(previews[key]!);
    files[key] = null;
    removed[key] = true;
    previews[key] = key === 'intro_image' ? defaultIntroImage : null;
    previewIsVideo[key] = false;
}

const heroSlot = () => (plain.hero_media_type === 'video' ? 'video' : 'image');
const heroFileKey = (): ImageKey => (heroSlot() === 'video' ? 'hero_video_file' : 'hero_image_file');
const heroUrlKey = () => (heroSlot() === 'video' ? 'hero_video_url' : 'hero_image_url');
const heroPreview = () => previews[heroFileKey()] || plain[heroUrlKey()] || null;
const heroAccept = () => (heroSlot() === 'video' ? 'video/mp4,video/webm' : 'image/jpeg,image/png,image/webp');
const heroHas = (slot: 'video' | 'image') => !!((slot === 'video' ? previews.hero_video_file || plain.hero_video_url : previews.hero_image_file || plain.hero_image_url));

/** Mengganti jenis HANYA mengubah yang tampil. Video dan foto yang sudah ada tidak dihapus. */
function setHeroType(type: 'video' | 'image') {
    plain.hero_media_type = type;
}

/* ---------- Daftar ---------- */
function move<T>(list: T[], from: number, to: number) {
    if (to < 0 || to >= list.length) return;
    const [item] = list.splice(from, 1);
    list.splice(to, 0, item);
}
const emptyItem = (): Item => ({ title_en: '', description_en: '', title_id: '', description_id: '', is_active: true });

/* ---------- Simpan ---------- */
async function save() {
    errors.value = {};

    const problems: Record<string, string[]> = {};
    const add = (key: string, message: string) => (problems[key] = [message]);

    const needTitle = (list: Item[], prefix: string, what: string) =>
        list.forEach((item, i) => {
            if (!item.title_en.trim() && !item.title_id.trim()) add(`${prefix}.${i}.title`, `Isi judul ${what} ini (minimal satu bahasa) atau hapus.`);
        });
    needTitle(whyItems.value, 'why_choose_us', 'poin');
    needTitle(steps.value, 'process_steps', 'langkah');
    needTitle(logoMeanings.value, 'logo_meanings', 'makna');

    // Hero: tiap tempat harus berisi jenis yang benar
    const videoLink = (plain.hero_video_url || '').trim();
    const imageLink = (plain.hero_image_url || '').trim();
    if (videoLink && !isVideoUrl(videoLink)) add('settings.hero_video_url', 'Link video harus berakhiran .mp4, .webm, atau .ogg.');
    if (imageLink && isVideoUrl(imageLink)) add('settings.hero_image_url', 'Ini link video. Tempel di bagian Video, bukan Foto.');
    const vf = files.hero_video_file;
    const pf = files.hero_image_file;
    if (vf && !vf.type.startsWith('video/')) add('hero_video_file', 'File harus berupa video (MP4 atau WebM).');
    else if (vf && vf.size > 50 * 1024 * 1024) add('hero_video_file', 'Ukuran video melebihi 50 MB.');
    if (pf && !pf.type.startsWith('image/')) add('hero_image_file', 'File harus berupa foto (JPG, PNG, atau WebP).');
    else if (pf && pf.size > 10 * 1024 * 1024) add('hero_image_file', 'Ukuran foto melebihi 10 MB.');

    if (Object.keys(problems).length) {
        await showErrors(problems);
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
    fd.append('sync_logo_meanings', '1');
    appendList('logo_meanings', logoMeanings.value, false);

    try {
        const res = await api.post<{ message: string; data: any }>('/website-settings', fd);
        applyPayload(res.data);
        notice.value = { type: 'success', text: res.message };
    } catch (e) {
        if (e instanceof ApiError && e.status === 422) {
            await showErrors(e.errors);
        } else {
            notice.value = { type: 'error', text: errorMessage(e) };
        }
    } finally {
        saving.value = false;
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


            <p v-if="loading" class="py-10 text-center text-muted-foreground">Memuat data...</p>

            <div v-else-if="loadFailed" class="rounded-2xl border border-destructive/30 bg-destructive/5 p-8 text-center">
                <p class="font-medium">Data tampilan website tidak dapat dimuat.</p>
                <p class="mt-1 text-sm text-muted-foreground">Pengaturan Anda aman dan tidak diubah. Form disembunyikan agar tidak menimpa data yang ada.</p>
                <Button class="mt-4" @click="load">Coba muat lagi</Button>
            </div>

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
                                            <p v-if="errors[group.image.key]" :class="ui.error" role="alert" data-field-error>{{ errors[group.image.key][0] }}</p>
                                            <button
                                                v-if="previews[group.image.key] && (group.image.key === 'logo_image' || previews[group.image.key] !== defaultIntroImage)"
                                                type="button"
                                                class="mt-1 text-xs text-destructive underline"
                                                @click="removeFile(group.image.key)"
                                            >
                                                Hapus gambar
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Latar hero: video & foto disimpan terpisah; yang tampil sesuai pilihan -->
                                <div v-if="group.heroMedia" class="rounded-lg border bg-muted/30 p-4 sm:col-span-2">
                                    <span :class="ui.label">Latar hero</span>

                                    <div class="mb-2 inline-flex overflow-hidden rounded-lg border" role="radiogroup" aria-label="Jenis latar yang tampil">
                                        <button
                                            v-for="opt in [{ v: 'image', l: 'Foto' }, { v: 'video', l: 'Video' }] as const"
                                            :key="opt.v"
                                            type="button"
                                            role="radio"
                                            :aria-checked="plain.hero_media_type === opt.v"
                                            class="px-5 py-1.5 text-sm transition"
                                            :class="plain.hero_media_type === opt.v ? 'bg-primary font-medium text-primary-foreground' : 'bg-card hover:bg-muted'"
                                            @click="setHeroType(opt.v)"
                                        >
                                            {{ opt.l }}
                                        </button>
                                    </div>
                                    <p class="text-xs text-muted-foreground">
                                        Pilih jenis yang <strong>tampil</strong> di website. Foto dan video disimpan terpisah, jadi berpindah pilihan tidak menghapus yang lain.
                                    </p>
                                    <p class="mb-3 mt-2 flex flex-wrap gap-1.5 text-[11px]">
                                        <span class="rounded-full px-2 py-0.5" :class="heroHas('image') ? 'bg-primary/10 text-primary' : 'bg-muted text-muted-foreground'">Foto: {{ heroHas('image') ? 'tersimpan' : 'belum ada' }}</span>
                                        <span class="rounded-full px-2 py-0.5" :class="heroHas('video') ? 'bg-primary/10 text-primary' : 'bg-muted text-muted-foreground'">Video: {{ heroHas('video') ? 'tersimpan' : 'belum ada' }}</span>
                                    </p>

                                    <div class="flex flex-col gap-4 sm:flex-row">
                                        <div class="h-28 w-full shrink-0 overflow-hidden rounded-lg border bg-muted sm:w-48">
                                            <video v-if="heroPreview() && heroSlot() === 'video'" :key="heroPreview()!" :src="heroPreview()!" muted loop autoplay playsinline class="h-full w-full object-cover" />
                                            <img v-else-if="heroPreview()" :src="heroPreview()!" alt="Pratinjau latar hero" class="h-full w-full object-cover" />
                                            <div v-else class="flex h-full items-center justify-center px-2 text-center text-xs text-muted-foreground">Memakai foto bawaan</div>
                                        </div>
                                        <div class="flex-1 space-y-3 text-sm">
                                            <div>
                                                <label :for="heroFileKey()" class="mb-1 block text-xs font-medium">Unggah {{ heroSlot() === 'video' ? 'video' : 'foto' }}</label>
                                                <input :id="heroFileKey()" type="file" :accept="heroAccept()" class="text-sm" :aria-invalid="!!errors[heroFileKey()]" @change="onFile(heroFileKey(), $event)" />
                                                <p class="mt-1 text-xs text-muted-foreground">
                                                    <template v-if="heroSlot() === 'video'">Video MP4 (H.264) atau WebM, maks. 50 MB.</template>
                                                    <template v-else>JPG, PNG, atau WebP, maks. 10 MB. Disarankan lebar minimal 1920 px.</template>
                                                </p>
                                                <p v-if="errors[heroFileKey()]" :class="ui.error" role="alert" data-field-error>{{ errors[heroFileKey()][0] }}</p>
                                                <button v-if="previews[heroFileKey()]" type="button" class="mt-1 text-xs text-destructive underline" @click="removeFile(heroFileKey())">
                                                    Hapus {{ heroSlot() === 'video' ? 'video' : 'foto' }} yang diunggah
                                                </button>
                                            </div>
                                            <div>
                                                <label :for="heroUrlKey()" class="mb-1 block text-xs font-medium">…atau tempel link {{ heroSlot() === 'video' ? 'video' : 'foto' }}</label>
                                                <input
                                                    :id="heroUrlKey()"
                                                    :value="plain[heroUrlKey()]"
                                                    type="url"
                                                    :placeholder="heroSlot() === 'video' ? 'https://contoh.com/video.mp4' : 'https://contoh.com/foto.jpg'"
                                                    :class="[ui.input, errors['settings.' + heroUrlKey()] ? invalid : '']"
                                                    :aria-invalid="!!errors['settings.' + heroUrlKey()]"
                                                    @input="plain[heroUrlKey()] = ($event.target as HTMLInputElement).value"
                                                />
                                                <p v-if="errors['settings.' + heroUrlKey()]" :class="ui.error" role="alert">{{ errors['settings.' + heroUrlKey()][0] }}</p>
                                                <p v-else class="mt-1 text-xs text-muted-foreground">Jika file diunggah, file itu yang dipakai.</p>
                                            </div>
                                        </div>
                                    </div>

                                    <p v-if="!heroHas(heroSlot())" class="mt-3 text-xs text-amber-700 dark:text-amber-400">
                                        Belum ada {{ heroSlot() === 'video' ? 'video' : 'foto' }} tersimpan. Website memakai foto bawaan sampai Anda mengunggah atau menempel link.
                                    </p>
                                </div>

                                <!-- Teks -->
                                <div v-for="f in group.fields" :key="f.key" :class="f.kind === 'textarea' ? 'sm:col-span-2' : ''">
                                    <label :for="f.key" :class="ui.label">
                                        {{ f.label }}
                                        <span v-if="f.plain" class="ml-1 rounded bg-muted px-1.5 py-0.5 text-[10px] font-normal text-muted-foreground">semua bahasa</span>
                                        <span v-else class="ml-1 rounded bg-muted px-1.5 py-0.5 text-[10px] font-normal uppercase text-muted-foreground">{{ editLang }}</span>
                                    </label>
                                    <textarea v-if="f.kind === 'textarea'" :id="f.key" :value="getVal(f)" rows="3" :class="[ui.input, fieldErr(f) ? invalid : '']" :aria-invalid="!!fieldErr(f)" @input="setVal(f, ($event.target as HTMLTextAreaElement).value)" />
                                    <input v-else :id="f.key" :value="getVal(f)" type="text" :class="[ui.input, fieldErr(f) ? invalid : '']" :aria-invalid="!!fieldErr(f)" @input="setVal(f, ($event.target as HTMLInputElement).value)" />
                                    <p v-if="fieldErr(f)" :class="ui.error" role="alert">{{ fieldErr(f) }}</p>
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
                                        <Button type="button" variant="ghost" size="sm" aria-label="Hapus poin" @click="whyItems.splice(i, 1)"><Trash2 class="size-4 text-destructive" /></Button>
                                    </div>
                                </div>
                                <input :value="getItem(item, 'title')" type="text" placeholder="Judul poin" :class="ui.input" :aria-label="`Judul poin ${i + 1}`" @input="setItem(item, 'title', ($event.target as HTMLInputElement).value)" />
                                <textarea :value="getItem(item, 'description')" rows="2" placeholder="Penjelasan singkat" :class="ui.input" :aria-label="`Penjelasan poin ${i + 1}`" @input="setItem(item, 'description', ($event.target as HTMLTextAreaElement).value)" />
                                <p v-if="itemErr('why_choose_us', i)" :class="ui.error" role="alert" data-field-error>{{ itemErr('why_choose_us', i) }}</p>
                                <p v-if="otherEmpty(item)" class="text-xs text-amber-600 dark:text-amber-400">Versi {{ otherLangLabel() }} belum diisi, website akan memakai versi {{ editLang === 'en' ? 'English' : 'Indonesia' }} sebagai gantinya.</p>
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
                                        <Button type="button" variant="ghost" size="sm" aria-label="Hapus langkah" @click="steps.splice(i, 1)"><Trash2 class="size-4 text-destructive" /></Button>
                                    </div>
                                </div>
                                <input :value="getItem(step, 'title')" type="text" placeholder="Judul langkah" :class="ui.input" :aria-label="`Judul langkah ${i + 1}`" @input="setItem(step, 'title', ($event.target as HTMLInputElement).value)" />
                                <textarea :value="getItem(step, 'description')" rows="2" placeholder="Penjelasan singkat" :class="ui.input" :aria-label="`Penjelasan langkah ${i + 1}`" @input="setItem(step, 'description', ($event.target as HTMLTextAreaElement).value)" />
                                <p v-if="itemErr('process_steps', i)" :class="ui.error" role="alert" data-field-error>{{ itemErr('process_steps', i) }}</p>
                                <p v-if="otherEmpty(step)" class="text-xs text-amber-600 dark:text-amber-400">Versi {{ otherLangLabel() }} belum diisi, website akan memakai versi {{ editLang === 'en' ? 'English' : 'Indonesia' }} sebagai gantinya.</p>
                            </div>
                        </section>

                        <!-- Daftar makna logo -->
                        <section v-if="tab.id === 'about'" :class="[ui.panel, 'p-4']">
                            <div class="mb-3 flex items-center justify-between">
                                <div>
                                    <h2 class="font-medium">Makna logo <span class="ml-1 rounded bg-muted px-1.5 py-0.5 text-[10px] font-normal uppercase text-muted-foreground">{{ editLang }}</span></h2>
                                    <p class="text-xs text-muted-foreground">Opsional, maks. 6. Contoh: arti warna, bentuk, atau simbol pada logo. Ganti bahasa di atas untuk mengisi terjemahannya.</p>
                                </div>
                                <Button type="button" variant="outline" size="sm" :disabled="logoMeanings.length >= 6" @click="logoMeanings.push(emptyItem())">
                                    <Plus class="size-4" /> Tambah makna
                                </Button>
                            </div>

                            <p v-if="!logoMeanings.length" class="rounded-md border border-dashed p-4 text-center text-sm text-muted-foreground">Belum ada makna logo. Bagian ini bersifat opsional.</p>

                            <div v-for="(step, i) in logoMeanings" :key="i" class="mb-3 flex flex-col gap-2 rounded-lg border p-3">
                                <div class="flex items-center justify-between">
                                    <span class="font-mono text-sm font-semibold text-muted-foreground">{{ String(i + 1).padStart(2, '0') }}</span>
                                    <div class="flex gap-1">
                                        <Button type="button" variant="ghost" size="sm" :disabled="i === 0" aria-label="Naikkan" @click="move(logoMeanings, i, i - 1)"><ArrowUp class="size-4" /></Button>
                                        <Button type="button" variant="ghost" size="sm" :disabled="i === logoMeanings.length - 1" aria-label="Turunkan" @click="move(logoMeanings, i, i + 1)"><ArrowDown class="size-4" /></Button>
                                        <Button type="button" variant="ghost" size="sm" aria-label="Hapus makna" @click="logoMeanings.splice(i, 1)"><Trash2 class="size-4 text-destructive" /></Button>
                                    </div>
                                </div>
                                <input :value="getItem(step, 'title')" type="text" placeholder="Judul makna" :class="ui.input" :aria-label="`Judul makna ${i + 1}`" @input="setItem(step, 'title', ($event.target as HTMLInputElement).value)" />
                                <textarea :value="getItem(step, 'description')" rows="2" placeholder="Penjelasan singkat" :class="ui.input" :aria-label="`Penjelasan makna ${i + 1}`" @input="setItem(step, 'description', ($event.target as HTMLTextAreaElement).value)" />
                                <p v-if="itemErr('logo_meanings', i)" :class="ui.error" role="alert" data-field-error>{{ itemErr('logo_meanings', i) }}</p>
                                <p v-if="otherEmpty(step)" class="text-xs text-amber-600 dark:text-amber-400">Versi {{ otherLangLabel() }} belum diisi, website akan memakai versi {{ editLang === 'en' ? 'English' : 'Indonesia' }} sebagai gantinya.</p>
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
