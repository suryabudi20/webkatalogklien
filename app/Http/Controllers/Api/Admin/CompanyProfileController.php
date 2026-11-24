<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyProfile;
use App\Models\Contact;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class CompanyProfileController extends Controller
{
    /** Teks profil yang bisa punya versi English (disimpan di website_settings: company_<field>_en). */
    private const TRANSLATED_FIELDS = ['short_description', 'full_history', 'vision', 'mission'];

    /** Profil perusahaan + info kontak (keduanya hanya 1 baris di database). */
    public function show(): JsonResponse
    {
        $translations = [];
        foreach (self::TRANSLATED_FIELDS as $field) {
            $translations[$field . '_en'] = DB::table('website_settings')->where('key', "company_{$field}_en")->value('value');
        }

        return response()->json([
            'success' => true,
            'data' => [
                'profile' => CompanyProfile::first(),
                'contact' => Contact::first(),
                'translations' => $translations,
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'short_description' => 'nullable|string',
            'full_history' => 'nullable|string',
            'vision' => 'nullable|string',
            'mission' => 'nullable|string',
            'company_values' => 'nullable|string',
            'short_description_en' => 'nullable|string',
            'full_history_en' => 'nullable|string',
            'vision_en' => 'nullable|string',
            'mission_en' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $profile = CompanyProfile::first() ?? new CompanyProfile();

        foreach (['company_name', 'short_description', 'full_history', 'vision', 'mission', 'company_values'] as $field) {
            $profile->{$field} = $validated[$field] ?? null;
        }

        if ($request->hasFile('image')) {
            // disimpan apa adanya (PNG transparan tetap transparan)
            $profile->image_path = $request->file('image')->store('company', 'public');
        }

        $profile->save();

        // Versi English disimpan di website_settings
        foreach (self::TRANSLATED_FIELDS as $field) {
            $this->putSetting("company_{$field}_en", $validated["{$field}_en"] ?? null);
        }

        ActivityLogService::log('UPDATE_COMPANY', 'Memperbarui profil perusahaan');

        return response()->json(['success' => true, 'message' => 'Profil perusahaan berhasil disimpan', 'data' => $profile]);
    }

    public function updateContact(Request $request): JsonResponse
    {
        // Admin boleh menempel kode <iframe ...> lengkap atau hanya link-nya
        $request->merge(['maps_embed_url' => $this->extractMapsSrc($request->input('maps_embed_url'))]);

        $validated = $request->validate([
            'office_address' => 'required|string',
            'phone_number' => 'required|string|max:50',
            'whatsapp_number' => 'required|string|max:50',
            'email' => 'required|email|max:255',
            'maps_embed_url' => [
                'nullable', 'string', 'max:2000',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $isGoogle = preg_match('#^https://(www\.)?(google\.com/maps|maps\.google\.com)#i', $value);
                    $isEmbed = str_contains($value, '/maps/embed') || str_contains($value, 'output=embed');

                    if (! $isGoogle || ! $isEmbed) {
                        $fail('Link harus berupa embed Google Maps: buka lokasi di Google Maps → Bagikan → Sematkan peta → salin kode HTML-nya. Link pendek (maps.app.goo.gl) tidak bisa ditampilkan.');
                    }
                },
            ],
        ]);

        $contact = Contact::first() ?? new Contact();

        foreach ($validated as $field => $value) {
            $contact->{$field} = $value;
        }

        $contact->save();

        ActivityLogService::log('UPDATE_CONTACT', 'Memperbarui informasi kontak');

        return response()->json(['success' => true, 'message' => 'Informasi kontak berhasil disimpan', 'data' => $contact]);
    }

    /** Ambil isi src="..." bila yang ditempel adalah kode <iframe>. */
    private function extractMapsSrc(?string $input): ?string
    {
        $input = trim((string) $input);

        if ($input === '') {
            return null;
        }

        if (preg_match('/src\s*=\s*["\']([^"\']+)["\']/i', $input, $m)) {
            return html_entity_decode($m[1]);
        }

        return $input;
    }

    private function putSetting(string $key, ?string $value): void
    {
        if (DB::table('website_settings')->where('key', $key)->exists()) {
            DB::table('website_settings')->where('key', $key)->update(['value' => $value, 'updated_at' => now()]);
        } else {
            DB::table('website_settings')->insert(['key' => $key, 'value' => $value, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
