import { ApiError } from '@/lib/api';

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

/** Class Tailwind untuk elemen form & tabel, supaya seragam di semua halaman. */
export const ui = {
    input: 'w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none transition focus-visible:ring-2 focus-visible:ring-ring/50 disabled:opacity-50',
    label: 'mb-1 block text-sm font-medium',
    error: 'mt-1 text-xs text-red-600 dark:text-red-400',
    panel: 'rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border',
    th: 'px-4 py-2.5 text-left text-xs font-medium text-muted-foreground',
    td: 'px-4 py-3 align-middle',
};
