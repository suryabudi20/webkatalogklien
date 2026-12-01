import { createI18n } from 'vue-i18n';
import en from './en';
import id from './id';

export type Lang = 'en' | 'id';

const STORAGE_KEY = 'site-lang';

/**
 * Setiap kunjungan baru selalu dimulai dalam English.
 * Pilihan pengunjung hanya diingat selama kunjungan itu (sessionStorage), jadi
 * refresh halaman tidak mengubah bahasa, tetapi membuka lagi dari awal kembali ke English.
 */
function initialLocale(): Lang {
    try {
        localStorage.removeItem(STORAGE_KEY); // buang preferensi lama versi sebelumnya
        const saved = sessionStorage.getItem(STORAGE_KEY);
        if (saved === 'en' || saved === 'id') return saved;
    } catch {
        /* storage tidak tersedia */
    }
    return 'en';
}

export const i18n = createI18n({
    legacy: false,
    locale: initialLocale(),
    fallbackLocale: 'en',
    messages: { en, id },
});

export function setLocale(lang: Lang): void {
    i18n.global.locale.value = lang;
    try {
        sessionStorage.setItem(STORAGE_KEY, lang);
    } catch {
        /* abaikan */
    }
    document.documentElement.lang = lang;
}
