<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\ActivityLogService;
use App\Services\FileStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Category::withCount('products');

        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        return response()->json([
            'success' => true,
            'data' => $query->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $category = new Category();
        $category->name = $validated['name'];
        $category->slug = $this->uniqueSlug($validated['name']);
        $category->description = $validated['description'] ?? null;

        if ($request->hasFile('image')) {
            $category->image_path = FileStorageService::upload($request->file('image'), 'categories');
        }

        $category->save();

        ActivityLogService::log('CREATE_CATEGORY', "Menambahkan kategori baru: {$category->name}");

        return response()->json(['success' => true, 'message' => 'Kategori berhasil dibuat', 'data' => $category], 201);
    }

    public function show(int $id): JsonResponse
    {
        $category = Category::withCount('products')->findOrFail($id);

        return response()->json(['success' => true, 'data' => $category]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $category = Category::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name,' . $category->id,
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        if ($category->name !== $validated['name']) {
            $category->slug = $this->uniqueSlug($validated['name'], $category->id);
        }

        $category->name = $validated['name'];
        $category->description = $validated['description'] ?? null;

        if ($request->hasFile('image')) {
            $category->image_path = FileStorageService::upload($request->file('image'), 'categories');
        }

        $category->save();

        ActivityLogService::log('UPDATE_CATEGORY', "Mengubah kategori: {$category->name}");

        return response()->json(['success' => true, 'message' => 'Kategori berhasil diperbarui', 'data' => $category]);
    }

    public function destroy(int $id): JsonResponse
    {
        $category = Category::findOrFail($id);

        // Hitung langsung dari tabel supaya produk yang di-soft-delete ikut terhitung
        $used = DB::table('products')->where('category_id', $category->id)->count();

        if ($used > 0) {
            return response()->json([
                'success' => false,
                'message' => "Kategori masih dipakai oleh {$used} produk. Pindahkan atau hapus produknya terlebih dahulu.",
            ], 422);
        }

        $name = $category->name;
        $category->delete();

        ActivityLogService::log('DELETE_CATEGORY', "Menghapus kategori: {$name}");

        return response()->json(['success' => true, 'message' => 'Kategori berhasil dihapus']);
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $slug = Str::slug($name);

        $exists = Category::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        return $exists ? $slug . '-' . Str::random(4) : $slug;
    }
}
