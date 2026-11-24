<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSpecification;
use App\Services\ActivityLogService;
use App\Services\FileStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['category', 'primaryImage']);

        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $products = $query->latest()->paginate($request->get('per_page', 10));

        return response()->json(['success' => true, 'data' => $products]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'origin' => 'nullable|string|max:255',
            'grade' => 'nullable|string|max:255',
            'packaging' => 'nullable|string|max:255',
            'moq' => 'nullable|string|max:255',
            'short_description' => 'nullable|string',
            'full_description' => 'nullable|string',
            'is_featured' => 'boolean',
            'status' => 'required|in:draft,published',
            'seo_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'primary_image' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
            'specifications' => 'nullable|array',
            'specifications.*.attribute_name' => 'required|string',
            'specifications.*.attribute_value' => 'required|string',
            'specifications.*.unit' => 'nullable|string',
        ]);

        $data = Arr::except($validated, ['primary_image', 'specifications']);
        $data['slug'] = Str::slug($request->name) . '-' . Str::random(5);
        $product = Product::create($data);

        // Handle Primary Image Upload
        if ($request->hasFile('primary_image')) {
            $imagePath = FileStorageService::upload($request->file('primary_image'), 'products');
            ProductImage::create([
                'product_id' => $product->id,
                'image_path' => $imagePath,
                'is_primary' => true,
                'sort_order' => 0,
            ]);
        }

        // Handle Dynamic Specifications
        $this->syncSpecifications($product, $request->input('specifications', []));

        ActivityLogService::log('CREATE_PRODUCT', "Menambahkan produk baru: {$product->name}");

        return response()->json(['success' => true, 'message' => 'Produk berhasil dibuat', 'data' => $product->load(['images', 'specifications'])], 201);
    }

    public function show(int $id): JsonResponse
    {
        $product = Product::with(['category', 'images', 'specifications'])->findOrFail($id);
        return response()->json(['success' => true, 'data' => $product]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'origin' => 'nullable|string|max:255',
            'grade' => 'nullable|string|max:255',
            'packaging' => 'nullable|string|max:255',
            'moq' => 'nullable|string|max:255',
            'short_description' => 'nullable|string',
            'full_description' => 'nullable|string',
            'is_featured' => 'boolean',
            'status' => 'required|in:draft,published',
            'seo_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'primary_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'specifications' => 'nullable|array',
            'specifications.*.attribute_name' => 'required|string',
            'specifications.*.attribute_value' => 'required|string',
            'specifications.*.unit' => 'nullable|string',
        ]);

        $data = Arr::except($validated, ['primary_image', 'specifications']);

        if ($product->name !== $request->name) {
            $data['slug'] = Str::slug($request->name) . '-' . Str::random(5);
        }

        $product->update($data);

        // Ganti gambar utama hanya kalau admin mengunggah gambar baru
        if ($request->hasFile('primary_image')) {
            $imagePath = FileStorageService::upload($request->file('primary_image'), 'products');
            ProductImage::updateOrCreate(
                ['product_id' => $product->id, 'is_primary' => true],
                ['image_path' => $imagePath, 'sort_order' => 0]
            );
        }

        // Spesifikasi: dikirim "sync_specifications" supaya daftar kosong (hapus semua) juga terbaca
        if ($request->boolean('sync_specifications') || $request->has('specifications')) {
            $this->syncSpecifications($product, $request->input('specifications', []));
        }

        ActivityLogService::log('UPDATE_PRODUCT', "Mengubah data produk: {$product->name}");

        return response()->json(['success' => true, 'message' => 'Produk berhasil diperbarui', 'data' => $product->load(['images', 'specifications'])]);
    }

    public function destroy(int $id): JsonResponse
    {
        $product = Product::findOrFail($id);
        $productName = $product->name;
        $product->delete();

        ActivityLogService::log('DELETE_PRODUCT', "Menghapus produk: {$productName}");

        return response()->json(['success' => true, 'message' => 'Produk berhasil dihapus']);
    }

    /** Hapus spesifikasi lama lalu buat ulang sesuai urutan input. */
    private function syncSpecifications(Product $product, array $specs): void
    {
        $product->specifications()->delete();

        foreach (array_values($specs) as $index => $spec) {
            ProductSpecification::create([
                'product_id' => $product->id,
                'attribute_name' => $spec['attribute_name'],
                'attribute_value' => $spec['attribute_value'],
                'unit' => $spec['unit'] ?? null,
                'sort_order' => $index + 1,
            ]);
        }
    }
}
