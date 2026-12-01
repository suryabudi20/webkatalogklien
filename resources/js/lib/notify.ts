/**
 * Notifikasi admin:
 *  - Toast (vue-sonner)       -> kabar singkat: berhasil / gagal
 *  - SweetAlert2              -> dialog konfirmasi & modal peringatan
 *  - Validasi inline          -> ditampilkan di bawah kolom form (di masing-masing halaman)
 */
import Swal from 'sweetalert2';
import { customRef, type Ref } from 'vue';
import { toast } from 'vue-sonner';

export interface Notice {
    type: 'success' | 'error' | 'info';
    text: string;
}

export function notify(n: Notice): void {
    if (n.type === 'success') toast.success(n.text);
    else if (n.type === 'error') toast.error(n.text, { duration: 7000 });
    else toast(n.text);
}

/**
 * Pengganti `ref<Notice | null>(null)`: mengisi `.value` otomatis memunculkan toast.
 * Jadi kode lama `notice.value = { type, text }` tetap jalan tanpa diubah.
 */
export function useNoticeToast(): Ref<Notice | null> {
    return customRef<Notice | null>(() => ({
        get: () => null,
        set: (value) => {
            if (value) notify(value);
        },
    }));
}

/* ---------- SweetAlert2, gaya mengikuti tema (terang/gelap) ---------- */
const base = {
    popup: '!rounded-2xl !border !border-border !bg-card !text-card-foreground !shadow-xl',
    title: '!text-lg !font-semibold !text-foreground',
    htmlContainer: '!text-sm !text-muted-foreground',
    actions: '!gap-2',
    cancelButton:
        'rounded-lg border border-input bg-card px-4 py-2 text-sm font-medium text-foreground transition hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
};
const confirmPrimary =
    'rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2';
const confirmDanger =
    'rounded-lg bg-destructive px-4 py-2 text-sm font-medium text-white transition hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-destructive focus-visible:ring-offset-2';

/** Dialog konfirmasi. Mengembalikan true bila pengguna menekan tombol konfirmasi. */
export async function confirmAction(opts: { title: string; text?: string; confirmText?: string; cancelText?: string; danger?: boolean }): Promise<boolean> {
    const result = await Swal.fire({
        icon: opts.danger ? 'warning' : 'question',
        title: opts.title,
        text: opts.text,
        showCancelButton: true,
        confirmButtonText: opts.confirmText ?? 'Ya, lanjutkan',
        cancelButtonText: opts.cancelText ?? 'Batal',
        reverseButtons: true,
        focusCancel: !!opts.danger, // aksi berbahaya: fokus awal di "Batal"
        buttonsStyling: false,
        heightAuto: false,
        customClass: { ...base, confirmButton: opts.danger ? confirmDanger : confirmPrimary },
    });
    return result.isConfirmed;
}

/** Modal peringatan untuk hal penting yang tidak boleh terlewat (mis. gagal memuat data). */
export function modalAlert(opts: { icon?: 'error' | 'warning' | 'info' | 'success'; title: string; text?: string; confirmText?: string }) {
    return Swal.fire({
        icon: opts.icon ?? 'error',
        title: opts.title,
        text: opts.text,
        confirmButtonText: opts.confirmText ?? 'Mengerti',
        buttonsStyling: false,
        heightAuto: false,
        customClass: { ...base, confirmButton: confirmPrimary },
    });
}
