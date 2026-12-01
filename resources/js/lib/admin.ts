import { ApiError } from '@/lib/api';
import { nextTick } from 'vue';

/* ---------- Tipe data (sesuai tabel database) ---------- */
export interface Category {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    image_path: string | null;
    products_count?: number;
}

export interface ProductImage {
    id: number;
    image_path: string;
    is_primary: boolean;
}

export interface Specification {
    attribute_name: string;
    attribute_value: string;
    unit: string | null;
}

export interface Product {
    id: number;
    category_id: number;
    name: string;
    slug: string;
    origin: string | null;
    grade: string | null;
    packaging: string | null;
    moq: string | null;
    short_description: string | null;
    full_description: string | null;
    is_featured: boolean;
    status: 'draft' | 'published';
    seo_title: string | null;
    meta_description: string | null;
    category?: Category;
    primary_image?: ProductImage | null;
    images?: ProductImage[];
    specifications?: Specification[];
}

export interface ContactMessage {
    id: number;
    name: string;
    email: string;
    phone: string;
    subject: string;
    message: string;
    is_read: boolean;
    created_at: string;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
}

/* ---------- Helper ---------- */
export function imageUrl(path?: string | null): string | null {
    if (!path) return null;
    if (/^https?:\/\//.test(path) || path.startsWith('/')) return path;
    return `/storage/${path}`;
}

export function formatDate(value?: string | null): string {
    if (!value) return '-';
    return new Date(value).toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}

export function errorMessage(e: unknown): string {
    if (e instanceof ApiError) return e.message;
    return 'Terjadi kesalahan. Coba lagi.';
}

/** Pesan sukses yang dibawa antar halaman (mis. setelah simpan produk). */
export const flash = {
    set: (text: string) => sessionStorage.setItem('admin-flash', text),
    consume: (): string | null => {
        const text = sessionStorage.getItem('admin-flash');
        if (text) sessionStorage.removeItem('admin-flash');
        return text;
    },
};

/** Class Tailwind untuk elemen form & tabel, supaya seragam di semua halaman (ikut tema terang/gelap). */
export const ui = {
    input: 'w-full rounded-lg border border-input bg-card px-3 py-2 text-sm text-foreground shadow-xs outline-none transition placeholder:text-muted-foreground/70 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/25 disabled:cursor-not-allowed disabled:opacity-50',
    label: 'mb-1 block text-sm font-medium text-foreground',
    error: 'mt-1 text-xs text-destructive',
    invalid: 'border-destructive focus-visible:border-destructive focus-visible:ring-destructive/25',
    panel: 'rounded-2xl border border-border bg-card text-card-foreground shadow-sm',
    th: 'px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wide text-muted-foreground',
    td: 'px-4 py-3 align-middle',
};

/** Gulirkan & fokuskan kolom pertama yang bermasalah (kolom diberi aria-invalid="true"). */
export function focusFirstInvalid(): void {
    nextTick(() => {
        const el = document.querySelector<HTMLElement>('[aria-invalid="true"]');
        el?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        el?.focus({ preventScroll: true });
    });
}
