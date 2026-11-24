<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebsiteSetting;
use App\Models\WhyChooseUs;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Teks & gambar halaman depan. Semuanya disimpan di tabel yang sudah ada
 * (website_settings dan why_choose_us), tanpa migrasi baru.
 *
 * Teks dua bahasa disimpan sebagai "<kunci>_en" dan "<kunci>_id".
 */
class WebsiteSettingController extends Controller
{
    /** Teks yang punya versi English & Indonesia. */
    private const TRANSLATABLE_KEYS = [
        'brand_subtitle', 'nav_cta_label',
        'hero_tagline', 'hero_title', 'hero_description', 'hero_primary_button', 'hero_secondary_button',
        'stats_label', 'stats_title', 'stats_subtitle',
        'stat_buyers_label', 'stat_distributors_label', 'stat_commodities_label', 'stat_years_label',
        'intro_label', 'intro_title', 'intro_button', 'intro_card_title', 'intro_card_text',
        'featured_label', 'featured_title', 'footer_tagline',
        'why_label', 'why_title', 'why_subtitle',
        'process_label', 'process_title', 'process_subtitle',
    ];

    /** Pengaturan yang sama untuk semua bahasa. */
    private const PLAIN_KEYS = [
        'logo_text', 'hero_media_url',
        'stat_buyers', 'stat_distributors', 'stat_commodities', 'stat_years',
    ];

    /** Gambar/video yang bisa diunggah. */
    private const FILE_KEYS = ['logo_image', 'intro_image', 'hero_media_file'];

    public function show(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->payload()]);
    }

    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'settings' => 'sometimes|array',
            'settings.*' => 'nullable|string|max:3000',
            'settings.hero_media_url' => 'nullable|url|max:2000',

            'logo_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'intro_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            // video maks. 50 MB (batas PHP upload_max_filesize & post_max_size juga berlaku)
            'hero_media_file' => 'nullable|file|mimetypes:video/mp4,video/webm,image/jpeg,image/png,image/webp|max:51200',
            'remove_files' => 'sometimes|array',
            'remove_files.*' => [Rule::in(self::FILE_KEYS)],

            'process_steps' => 'sometimes|array|max:8',
            'process_steps.*.title_en' => 'nullable|string|max:255|required_without:process_steps.*.title_id',
            'process_steps.*.title_id' => 'nullable|string|max:255|required_without:process_steps.*.title_en',
            'process_steps.*.description_en' => 'nullable|string|max:1000',
            'process_steps.*.description_id' => 'nullable|string|max:1000',

            'why_choose_us' => 'sometimes|array|max:12',
            'why_choose_us.*.title_en' => 'nullable|string|max:255|required_without:why_choose_us.*.title_id',
            'why_choose_us.*.title_id' => 'nullable|string|max:255|required_without:why_choose_us.*.title_en',
            'why_choose_us.*.description_en' => 'nullable|string|max:1000',
            'why_choose_us.*.description_id' => 'nullable|string|max:1000',
            'why_choose_us.*.is_active' => 'nullable|boolean',
        ], [
            'hero_media_file.uploaded' => 'File hero gagal diunggah. Ukuran kemungkinan melebihi batas server (upload_max_filesize / post_max_size di php.ini).',
            'hero_media_file.max' => 'File hero maksimal 50 MB.',
            'hero_media_file.mimetypes' => 'File hero harus berformat MP4, WebM, JPG, PNG, atau WebP.',
            'settings.hero_media_url.url' => 'Link media hero harus berupa URL lengkap (diawali https://).',
        ]);

        DB::transaction(function () use ($request) {
            // 1) Teks
            foreach ((array) $request->input('settings', []) as $key => $value) {
                if ($this->isAllowedTextKey($key)) {
                    $this->put($key, $value);
                }
            }

            // 2) File (ganti / hapus). Disimpan apa adanya supaya PNG transparan tetap transparan.
            foreach (self::FILE_KEYS as $key) {
                if ($request->hasFile($key)) {
                    $this->put($key, $this->storeFile($request->file($key)));
                } elseif (in_array($key, (array) $request->input('remove_files', []), true)) {
                    $this->put($key, null);
                }
            }

            // 3) Langkah proses (JSON dua bahasa)
            if ($request->boolean('sync_process_steps')) {
                $steps = collect($request->input('process_steps', []))
                    ->map(fn ($s) => [
                        'title_en' => $s['title_en'] ?? '',
                        'description_en' => $s['description_en'] ?? '',
                        'title_id' => $s['title_id'] ?? '',
                        'description_id' => $s['description_id'] ?? '',
                    ])
                    ->values()
                    ->all();

                $this->put('process_steps', json_encode($steps, JSON_UNESCAPED_UNICODE));
            }

            // 4) Keunggulan: JSON dua bahasa (dipakai website) + tabel why_choose_us diisi versi pertama
            if ($request->boolean('sync_why_choose_us')) {
                $items = collect($request->input('why_choose_us', []))
                    ->map(fn ($w) => [
                        'title_en' => $w['title_en'] ?? '',
                        'description_en' => $w['description_en'] ?? '',
                        'title_id' => $w['title_id'] ?? '',
                        'description_id' => $w['description_id'] ?? '',
                        'is_active' => filter_var($w['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN),
                    ])
                    ->values();

                $this->put('why_items', json_encode($items->all(), JSON_UNESCAPED_UNICODE));

                DB::table('why_choose_us')->delete();
                foreach ($items as $i => $w) {
                    DB::table('why_choose_us')->insert([
                        'title' => $w['title_en'] ?: $w['title_id'],
                        'description' => $w['description_en'] ?: $w['description_id'],
                        'icon' => null,
                        'sort_order' => $i + 1,
                        'is_active' => $w['is_active'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        ActivityLogService::log('UPDATE_WEBSITE', 'Memperbarui tampilan website');

        return response()->json([
            'success' => true,
            'message' => 'Tampilan website berhasil disimpan',
            'data' => $this->payload(),
        ]);
    }

    private function isAllowedTextKey(string $key): bool
    {
        if (in_array($key, self::PLAIN_KEYS, true)) {
            return true;
        }

        foreach (self::TRANSLATABLE_KEYS as $base) {
            if ($key === $base . '_en' || $key === $base . '_id') {
                return true;
            }
        }

        return false;
    }

    private function storeFile(UploadedFile $file): string
    {
        return $file->store('website', 'public');
    }

    private function payload(): array
    {
        return [
            'settings' => WebsiteSetting::pluck('value', 'key'),
            'why_choose_us' => WhyChooseUs::orderBy('sort_order')->get(),
        ];
    }

    private function put(string $key, ?string $value): void
    {
        if (DB::table('website_settings')->where('key', $key)->exists()) {
            DB::table('website_settings')->where('key', $key)->update(['value' => $value, 'updated_at' => now()]);
        } else {
            DB::table('website_settings')->insert(['key' => $key, 'value' => $value, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
