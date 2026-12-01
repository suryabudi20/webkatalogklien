/**
 * Mode terang / gelap / ikuti sistem.
 * Memakai kunci "appearance" (localStorage + cookie) yang sama dengan bawaan Laravel starter kit,
 * jadi pilihan tetap konsisten dengan halaman Settings → Appearance.
 */
import { onBeforeUnmount, onMounted, ref } from 'vue';

export type Appearance = 'light' | 'dark' | 'system';

const KEY = 'appearance';

export function getStoredAppearance(): Appearance {
    try {
        const v = localStorage.getItem(KEY);
        return v === 'light' || v === 'dark' || v === 'system' ? v : 'system';
    } catch {
        return 'system';
    }
}

const prefersDark = () => typeof window !== 'undefined' && window.matchMedia('(prefers-color-scheme: dark)').matches;

export function applyAppearance(mode: Appearance): void {
    const dark = mode === 'dark' || (mode === 'system' && prefersDark());
    const html = document.documentElement;
    html.classList.toggle('dark', dark);
    html.style.colorScheme = dark ? 'dark' : 'light';
}

export function setAppearance(mode: Appearance): void {
    try {
        localStorage.setItem(KEY, mode);
    } catch {
        /* abaikan */
    }
    document.cookie = `${KEY}=${mode};path=/;max-age=31536000;SameSite=Lax`;
    applyAppearance(mode);
}

/** Mode aktif, dibagi ke semua komponen (tombol tema, toast, dll). */
const sharedMode = ref<Appearance>('system');

/** Composable untuk tombol pengalih tema di admin. */
export function useAppearance() {
    const mode = sharedMode;
    let media: MediaQueryList | null = null;
    const onSystemChange = () => mode.value === 'system' && applyAppearance('system');

    onMounted(() => {
        mode.value = getStoredAppearance();
        media = window.matchMedia('(prefers-color-scheme: dark)');
        media.addEventListener('change', onSystemChange);
    });
    onBeforeUnmount(() => media?.removeEventListener('change', onSystemChange));

    const update = (next: Appearance) => {
        mode.value = next;
        setAppearance(next);
    };

    return { mode, update };
}

/**
 * Website publik dirancang terang saja. Tanpa ini, tema gelap sistem bocor ke halaman publik
 * (scrollbar gelap, kontrol form gelap, garis tepi aneh). Mengembalikan fungsi pemulih.
 */
export function forceLight(): () => void {
    const html = document.documentElement;
    html.classList.remove('dark');
    html.style.colorScheme = 'light';
    return () => applyAppearance(getStoredAppearance());
}
