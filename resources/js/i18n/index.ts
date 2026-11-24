import { createI18n } from 'vue-i18n';
import en from './en';
import id from './id';

export type Lang = 'en' | 'id';

const STORAGE_KEY = 'site-lang';

function initialLocale(): Lang {
    try {
        const saved = localStorage.getItem(STORAGE_KEY);
        if (saved === 'en' || saved === 'id') return saved;
    } catch {
        /* localStorage tidak tersedia */
    }
    // pertama kali: ikuti bahasa browser pengunjung
    return typeof navigator !== 'undefined' && navigator.language?.toLowerCase().startsWith('id') ? 'id' : 'en';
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
        localStorage.setItem(STORAGE_KEY, lang);
    } catch {
        /* abaikan */
    }
    document.documentElement.lang = lang;
}
