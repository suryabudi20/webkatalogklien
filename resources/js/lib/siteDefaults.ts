/**
 * Teks bawaan website dalam 2 bahasa (English / Indonesia).
 * Dipakai oleh halaman publik (Welcome.vue) dan halaman admin (Tampilan Website),
 * sehingga admin melihat isi yang sedang tampil, bukan kolom kosong.
 * Kolom yang dikosongkan admin kembali memakai teks bawaan ini.
 *
 * "{company}" otomatis diganti dengan nama perusahaan.
 */
export type Lang = 'en' | 'id';

export const LANGS: { code: Lang; label: string }[] = [
    { code: 'en', label: 'English' },
    { code: 'id', label: 'Indonesia' },
];

/** Teks yang punya versi per bahasa. Disimpan sebagai "<kunci>_en" dan "<kunci>_id". */
export const defaultTexts: Record<Lang, Record<string, string>> = {
    en: {
        brand_subtitle: 'DISTRIBUTOR & EXPORTER',
        nav_cta_label: 'Get In Touch',
        hero_tagline: 'TRUSTED AGRICULTURAL COMMODITY DISTRIBUTOR',
        hero_title: 'Rooted in Nature, Growing with Purpose.',
        hero_description:
            "Connecting Indonesia's finest agricultural commodities with businesses around the world through quality, trust, and sustainable partnerships.",
        hero_primary_button: 'Explore Our Products',
        hero_secondary_button: 'Discover Our Company',
        stats_label: 'MEASURABLE EXCELLENCE',
        stats_title: 'Built on Trust, Driven by Quality.',
        stats_subtitle: 'Numbers that reflect our commitment and growing global partnerships.',
        stat_buyers_label: 'Global Buyers',
        stat_distributors_label: 'Distributors',
        stat_commodities_label: 'Commodities',
        stat_years_label: 'Years Experience',
        intro_label: 'ABOUT OUR COMPANY',
        intro_title: 'Connecting Quality Products with Global Opportunities.',
        intro_button: 'Learn More About Us',
        intro_card_title: 'Sustainable Sourcing',
        intro_card_text: 'Direct collaboration with local farmers ensuring strict quality control from farm to port.',
        featured_label: 'CURATED COMMODITIES',
        featured_title: 'Featured Products Catalog',
        footer_tagline: 'Sustainable Agriculture & Export Catalog',
        why_label: 'OUR COMPETITIVE EDGE',
        why_title: 'Why Choose {company}?',
        why_subtitle: 'Uncompromising quality assurance, transparent supply chain, and dedicated commercial service.',
        process_label: 'OPERATIONAL TIMELINE',
        process_title: 'Our Supply Chain Process',
        process_subtitle: 'Strict quality checkpoints ensuring flawless delivery from plantation to destination.',
        about_logo_label: 'ABOUT OUR LOGO',
        about_logo_title: '', // kosong = bagian "Tentang Logo" tidak tampil
        about_logo_text: '',
    },
    id: {
        brand_subtitle: 'DISTRIBUTOR & EKSPORTIR',
        nav_cta_label: 'Hubungi Kami',
        hero_tagline: 'DISTRIBUTOR KOMODITAS PERTANIAN TERPERCAYA',
        hero_title: 'Berakar dari Alam, Tumbuh dengan Tujuan.',
        hero_description:
            'Menghubungkan komoditas pertanian terbaik Indonesia dengan bisnis di seluruh dunia melalui kualitas, kepercayaan, dan kemitraan yang berkelanjutan.',
        hero_primary_button: 'Lihat Produk Kami',
        hero_secondary_button: 'Kenali Perusahaan Kami',
        stats_label: 'KEUNGGULAN TERUKUR',
        stats_title: 'Dibangun di Atas Kepercayaan, Digerakkan oleh Kualitas.',
        stats_subtitle: 'Angka-angka yang mencerminkan komitmen kami dan kemitraan global yang terus tumbuh.',
        stat_buyers_label: 'Pembeli Global',
        stat_distributors_label: 'Distributor',
        stat_commodities_label: 'Komoditas',
        stat_years_label: 'Tahun Pengalaman',
        intro_label: 'TENTANG PERUSAHAAN KAMI',
        intro_title: 'Menghubungkan Produk Berkualitas dengan Peluang Global.',
        intro_button: 'Pelajari Lebih Lanjut',
        intro_card_title: 'Pengadaan Berkelanjutan',
        intro_card_text: 'Bekerja sama langsung dengan petani lokal untuk menjamin kontrol mutu yang ketat dari kebun hingga pelabuhan.',
        featured_label: 'KOMODITAS PILIHAN',
        featured_title: 'Katalog Produk Unggulan',
        footer_tagline: 'Katalog Pertanian Berkelanjutan & Ekspor',
        why_label: 'KEUNGGULAN KOMPETITIF KAMI',
        why_title: 'Mengapa Memilih {company}?',
        why_subtitle: 'Jaminan mutu tanpa kompromi, rantai pasok yang transparan, dan layanan komersial yang berdedikasi.',
        process_label: 'LINI WAKTU OPERASIONAL',
        process_title: 'Proses Rantai Pasok Kami',
        process_subtitle: 'Titik kontrol mutu yang ketat untuk memastikan pengiriman sempurna dari perkebunan hingga tujuan.',
        about_logo_label: 'TENTANG LOGO KAMI',
        about_logo_title: '',
        about_logo_text: '',
    },
};

export const TRANSLATABLE_KEYS = Object.keys(defaultTexts.en);

/** Pengaturan yang sama untuk semua bahasa (angka, link, dll). */
export const defaultPlain: Record<string, string> = {
    logo_text: 'N',
    hero_media_type: '', // jenis yang TAMPIL: 'video' atau 'image'
    hero_video_url: '', // link video (disimpan terpisah dari foto)
    hero_image_url: '', // link foto (disimpan terpisah dari video)
    stat_buyers: '100',
    stat_distributors: '100',
    stat_commodities: '', // kosong = otomatis dihitung dari jumlah produk terbit
    stat_years: '10',
};

export const PLAIN_KEYS = Object.keys(defaultPlain);

// Bawaan berupa foto (tautan video pihak ketiga sering gagal diputar)
export const defaultHeroMedia = 'https://images.unsplash.com/photo-1500937386664-56d1dfef3854?auto=format&fit=crop&w=1920&q=80';
export const defaultIntroImage = 'https://images.unsplash.com/photo-1592417817098-8f3d6ef23a81?auto=format&fit=crop&w=1000&q=80';
export const defaultHistoryImage = 'https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?auto=format&fit=crop&w=800&q=80';

/* ---------- Daftar dua bahasa (keunggulan & proses) ---------- */
export interface BilingualItem {
    title_en?: string;
    description_en?: string;
    title_id?: string;
    description_id?: string;
    // format lama (satu bahasa), tetap dibaca agar data lama tidak hilang
    title?: string;
    description?: string;
    is_active?: boolean | number | string;
}

/** Ambil teks sesuai bahasa; kalau kosong pakai bahasa lain agar tidak pernah blank. */
export function pick(item: BilingualItem, field: 'title' | 'description', lang: Lang): string {
    const other: Lang = lang === 'en' ? 'id' : 'en';
    return (item as any)[`${field}_${lang}`] || (item as any)[field] || (item as any)[`${field}_${other}`] || '';
}

export const defaultWhyChooseUs: BilingualItem[] = [
    {
        title_en: 'Proven Quality Standards',
        description_en: 'Every commodity batch goes through strict specification testing in our quality control laboratory.',
        title_id: 'Standardisasi Mutu Teruji',
        description_id: 'Setiap batch komoditas melalui pengujian spesifikasi ketat di laboratorium pengawasan mutu.',
        is_active: true,
    },
    {
        title_en: 'Direct Farmer Partnerships',
        description_en: 'We work directly with more than 50 trusted farmer groups to keep prices stable.',
        title_id: 'Kemitraan Petani Direct',
        description_id: 'Bekerja sama langsung dengan lebih dari 50 kelompok tani terpercaya untuk stabilitas harga.',
        is_active: true,
    },
    {
        title_en: 'Reliable Logistics Capacity',
        description_en: 'Temperature-controlled warehousing and an export-ready stock management system.',
        title_id: 'Kapasitas Logistik Handal',
        description_id: 'Fasilitas pergudangan bersuhu terkontrol dan sistem manajemen stok siap ekspor.',
        is_active: true,
    },
    {
        title_en: 'Proactive Commercial Service',
        description_en: 'Our professional team assists with custom specification requests through to sample delivery.',
        title_id: 'Layanan Komersial Proaktif',
        description_id: 'Tim profesional kami mendampingi permohonan spesifikasi khusus hingga pengiriman sampel.',
        is_active: true,
    },
];

export const defaultProcessSteps: BilingualItem[] = [
    {
        title_en: 'Sustainable Sourcing',
        description_en: 'Selecting commodities from carefully chosen partner plantations across the archipelago.',
        title_id: 'Pengadaan Berkelanjutan',
        description_id: 'Pemilahan komoditas dari perkebunan binaan terpilih di seluruh nusantara.',
    },
    {
        title_en: 'Quality Control',
        description_en: 'Moisture, cleanliness, and grading tests to strict laboratory standards.',
        title_id: 'Kontrol Kualitas',
        description_id: 'Pengujian kadar air, kebersihan, dan gradasi mutlak berstandar laboratorium.',
    },
    {
        title_en: 'Hygienic Processing',
        description_en: 'Drying, cleaning, and airtight packaging ready for distribution.',
        title_id: 'Pengolahan Higienis',
        description_id: 'Pengeringan, pembersihan, dan pengemasan kedap udara siap distribusi.',
    },
    {
        title_en: 'Global Distribution',
        description_en: "Safe, protected delivery to domestic buyers' warehouses and export markets.",
        title_id: 'Distribusi Global',
        description_id: 'Pengiriman aman terlindungi ke pergudangan pembeli domestik & pasar ekspor.',
    },
];
