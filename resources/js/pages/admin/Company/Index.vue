<script setup lang="ts">
import Notice, { type NoticeData } from '@/components/admin/Notice.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { ApiError, api } from '@/lib/api';
import { errorMessage, imageUrl, ui } from '@/lib/admin';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Profil Perusahaan', href: '/admin/company' }];

const loading = ref(true);
const notice = ref<NoticeData | null>(null);

/* ---------- Profil ---------- */
const profile = reactive<Record<string, string>>({
    company_name: '',
    short_description: '',
    full_history: '',
    vision: '',
    mission: '',
    company_values: '',
    short_description_en: '',
    full_history_en: '',
    vision_en: '',
    mission_en: '',
});
const currentImage = ref<string | null>(null);
const imageFile = ref<File | null>(null);
const profileErrors = ref<Record<string, string[]>>({});
const savingProfile = ref(false);

/* Teks yang punya versi Indonesia (kolom utama) dan English (opsional) */
const bilingual = [
    { key: 'short_description', label: 'Deskripsi singkat', rows: 2, where: 'Beranda (bagian perkenalan), halaman About, dan footer' },
    { key: 'full_history', label: 'Sejarah perusahaan', rows: 5, where: 'Halaman About → Company History & Track Record' },
    { key: 'vision', label: 'Visi', rows: 4, where: 'Halaman About → Our Vision' },
    { key: 'mission', label: 'Misi', rows: 4, where: 'Halaman About → Our Mission (satu poin per baris)' },
];

/* ---------- Kontak ---------- */
const contact = reactive<Record<string, string>>({
    office_address: '',
    phone_number: '',
    whatsapp_number: '',
    email: '',
    maps_embed_url: '',
});
const contactErrors = ref<Record<string, string[]>>({});
const savingContact = ref(false);

/** Sama dengan aturan di website: hanya link embed Google Maps yang bisa tampil. */
const mapsSrc = computed<string | null>(() => {
    let src = (contact.maps_embed_url || '').trim();
    if (!src) return null;
    const m = src.match(/src\s*=\s*["']([^"']+)["']/i);
    if (m) src = m[1].replace(/&amp;/g, '&');
    const ok = /^https:\/\/(www\.)?(google\.com\/maps|maps\.google\.com)/i.test(src) && (src.includes('/maps/embed') || src.includes('output=embed'));
    return ok ? src : null;
});

onMounted(async () => {
    try {
        const res = await api.get<{ data: { profile: any; contact: any; translations: Record<string, string | null> } }>('/company-profile');
        const { profile: p, contact: c, translations } = res.data;
        if (p) {
            ['company_name', 'short_description', 'full_history', 'vision', 'mission', 'company_values'].forEach((k) => (profile[k] = p[k] ?? ''));
            currentImage.value = imageUrl(p.image_path);
        }
        Object.entries(translations ?? {}).forEach(([k, v]) => (profile[k] = v ?? ''));
        if (c) Object.keys(contact).forEach((k) => (contact[k] = c[k] ?? ''));
    } catch (e) {
        notice.value = { type: 'error', text: errorMessage(e) };
    } finally {
        loading.value = false;
    }
});

onBeforeUnmount(() => {
    if (currentImage.value?.startsWith('blob:')) URL.revokeObjectURL(currentImage.value);
});

function onImageChange(e: Event) {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (!file) return;
    if (currentImage.value?.startsWith('blob:')) URL.revokeObjectURL(currentImage.value);
    imageFile.value = file;
    currentImage.value = URL.createObjectURL(file);
}

async function saveProfile() {
    savingProfile.value = true;
    profileErrors.value = {};

    const fd = new FormData();
    Object.entries(profile).forEach(([k, v]) => fd.append(k, v));
    if (imageFile.value) fd.append('image', imageFile.value);

    try {
        const res = await api.post<{ message: string; data: { image_path?: string } }>('/company-profile', fd);
        notice.value = { type: 'success', text: res.message };
        if (res.data.image_path) currentImage.value = imageUrl(res.data.image_path);
        imageFile.value = null;
    } catch (e) {
        if (e instanceof ApiError && e.status === 422) profileErrors.value = e.errors;
        else notice.value = { type: 'error', text: errorMessage(e) };
    } finally {
        savingProfile.value = false;
    }
}

async function saveContact() {
    savingContact.value = true;
    contactErrors.value = {};
    try {
        const res = await api.put<{ message: string; data: { maps_embed_url?: string } }>('/contact-info', { ...contact });
        // simpan hasil pembersihan dari server (kode <iframe> otomatis diambil link-nya)
        contact.maps_embed_url = res.data.maps_embed_url ?? '';
        notice.value = { type: 'success', text: res.message };
    } catch (e) {
        if (e instanceof ApiError && e.status === 422) contactErrors.value = e.errors;
        else notice.value = { type: 'error', text: errorMessage(e) };
    } finally {
        savingContact.value = false;
    }
}
</script>

<template>
    <Head title="Profil Perusahaan" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex max-w-4xl flex-col gap-5 p-4">
            <PageHeader title="Profil Perusahaan" description="Informasi ini tampil di halaman About, Kontak, dan footer website." />
            <Notice :notice="notice" @dismiss="notice = null" />

            <p v-if="loading" class="py-10 text-center text-muted-foreground">Memuat data...</p>

            <template v-else>
                <!-- Profil -->
                <form :class="[ui.panel, 'flex flex-col gap-5 p-4']" @submit.prevent="saveProfile">
                    <div>
                        <h2 class="font-medium">Tentang perusahaan</h2>
                        <p class="text-xs text-muted-foreground">Isi versi Indonesia sebagai teks utama. Versi English opsional; bila kosong, pengunjung English melihat teks Indonesia.</p>
                    </div>

                    <div>
                        <label for="company_name" :class="ui.label">Nama perusahaan</label>
                        <input id="company_name" v-model="profile.company_name" type="text" :class="ui.input" />
                        <p v-if="profileErrors.company_name" :class="ui.error">{{ profileErrors.company_name[0] }}</p>
                    </div>

                    <div v-for="f in bilingual" :key="f.key">
                        <p class="mb-1 text-sm font-medium">{{ f.label }}</p>
                        <p class="mb-2 text-xs text-muted-foreground">Tampil di: {{ f.where }}</p>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label :for="f.key" class="mb-1 block text-xs text-muted-foreground">Bahasa Indonesia</label>
                                <textarea :id="f.key" v-model="profile[f.key]" :rows="f.rows" :class="ui.input" />
                            </div>
                            <div>
                                <label :for="`${f.key}_en`" class="mb-1 block text-xs text-muted-foreground">English (opsional)</label>
                                <textarea :id="`${f.key}_en`" v-model="profile[`${f.key}_en`]" :rows="f.rows" :class="ui.input" />
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="company_values" :class="ui.label">Nilai perusahaan</label>
                        <textarea id="company_values" v-model="profile.company_values" rows="2" :class="ui.input" />
                    </div>

                    <div>
                        <label for="company_image" :class="ui.label">Foto perusahaan</label>
                        <p class="mb-2 text-xs text-muted-foreground">Foto ini tampil di halaman About, di samping teks “Company History &amp; Track Record”.</p>
                        <div class="flex items-center gap-4">
                            <img v-if="currentImage" :src="currentImage" alt="Foto perusahaan saat ini" class="h-20 w-28 rounded-lg border object-cover" />
                            <div v-else class="flex h-20 w-28 items-center justify-center rounded-lg border border-dashed text-xs text-muted-foreground">Belum ada</div>
                            <div class="text-sm">
                                <input id="company_image" type="file" accept="image/jpeg,image/png,image/webp" class="text-sm" @change="onImageChange" />
                                <p class="mt-1 text-xs text-muted-foreground">JPG, PNG, atau WebP, maks. 2 MB. Disarankan foto lanskap.</p>
                            </div>
                        </div>
                        <p v-if="profileErrors.image" :class="ui.error">{{ profileErrors.image[0] }}</p>
                    </div>

                    <div class="flex justify-end">
                        <Button type="submit" :disabled="savingProfile">{{ savingProfile ? 'Menyimpan...' : 'Simpan profil' }}</Button>
                    </div>
                </form>

                <!-- Kontak -->
                <form :class="[ui.panel, 'flex flex-col gap-4 p-4']" @submit.prevent="saveContact">
                    <h2 class="font-medium">Informasi kontak</h2>

                    <div>
                        <label for="office_address" :class="ui.label">Alamat kantor</label>
                        <textarea id="office_address" v-model="contact.office_address" rows="2" :class="ui.input" />
                        <p v-if="contactErrors.office_address" :class="ui.error">{{ contactErrors.office_address[0] }}</p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="phone_number" :class="ui.label">Telepon</label>
                            <input id="phone_number" v-model="contact.phone_number" type="text" :class="ui.input" />
                            <p v-if="contactErrors.phone_number" :class="ui.error">{{ contactErrors.phone_number[0] }}</p>
                        </div>
                        <div>
                            <label for="whatsapp_number" :class="ui.label">WhatsApp</label>
                            <input id="whatsapp_number" v-model="contact.whatsapp_number" type="text" :class="ui.input" placeholder="628123456789" />
                            <p v-if="contactErrors.whatsapp_number" :class="ui.error">{{ contactErrors.whatsapp_number[0] }}</p>
                        </div>
                    </div>
                    <div>
                        <label for="email" :class="ui.label">Email</label>
                        <input id="email" v-model="contact.email" type="email" :class="ui.input" />
                        <p v-if="contactErrors.email" :class="ui.error">{{ contactErrors.email[0] }}</p>
                    </div>

                    <div>
                        <label for="maps_embed_url" :class="ui.label">Peta Google Maps</label>
                        <textarea
                            id="maps_embed_url"
                            v-model="contact.maps_embed_url"
                            rows="3"
                            :class="ui.input"
                            placeholder='Tempel kode &lt;iframe ...&gt; dari Google Maps, atau link https://www.google.com/maps/embed?pb=...'
                        />
                        <p class="mt-1 text-xs text-muted-foreground">
                            Cara: buka lokasi di Google Maps → <strong>Bagikan</strong> → tab <strong>Sematkan peta</strong> → <strong>Salin HTML</strong>, lalu tempel di sini.
                            Link pendek (maps.app.goo.gl) tidak bisa ditampilkan.
                        </p>
                        <p v-if="contactErrors.maps_embed_url" :class="ui.error">{{ contactErrors.maps_embed_url[0] }}</p>

                        <p v-if="contact.maps_embed_url && !mapsSrc" class="mt-2 rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                            Ini bukan link embed Google Maps, jadi peta tidak akan tampil di website. Gunakan langkah “Sematkan peta” di atas.
                        </p>
                        <iframe
                            v-if="mapsSrc"
                            :src="mapsSrc"
                            title="Pratinjau peta"
                            class="mt-3 h-56 w-full rounded-lg border-0"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                        ></iframe>
                    </div>

                    <div class="flex justify-end">
                        <Button type="submit" :disabled="savingContact">{{ savingContact ? 'Menyimpan...' : 'Simpan kontak' }}</Button>
                    </div>
                </form>
            </template>
        </div>
    </AppLayout>
</template>
