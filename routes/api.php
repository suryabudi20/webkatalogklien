<?php

use App\Http\Controllers\Api\Admin\AuthController;
use App\Http\Controllers\Api\Admin\CompanyProfileController;
use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\Admin\ContactMessageController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Api\Admin\WebsiteSettingController;
use App\Http\Controllers\Api\Public\ContactController;
use App\Http\Controllers\Api\Public\HomeController;
use App\Http\Controllers\Api\Public\ProductCatalogController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. PUBLIC API ROUTES (No Auth Required)
|--------------------------------------------------------------------------
*/
Route::prefix('public')->group(function () {
    Route::get('/home', [HomeController::class, 'index']);
    Route::get('/products', [ProductCatalogController::class, 'index']);
    Route::get('/products/{slug}', [ProductCatalogController::class, 'show']);
    Route::get('/categories', [ProductCatalogController::class, 'categories']);
    Route::get('/contacts', [ContactController::class, 'getInfo']);
    Route::post('/contact-messages', [ContactController::class, 'storeMessage']);
});

/*
|--------------------------------------------------------------------------
| 2. ADMIN AUTHENTICATION ROUTES
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);

    /*
    | Protected Admin Routes (Sanctum Middleware)
    */
    // 'web' = session & cookie (login dari halaman Inertia), 'auth:sanctum' = cek user
    Route::middleware(['web', 'auth:sanctum'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::get('/dashboard', [DashboardController::class, 'index']);

        // Products Management
        Route::apiResource('products', AdminProductController::class);

        // Categories Management
        Route::apiResource('categories', AdminCategoryController::class);

        // Pesan masuk dari form kontak (update = tandai dibaca)
        Route::apiResource('contact-messages', ContactMessageController::class)
            ->only(['index', 'show', 'update', 'destroy']);

        // Profil perusahaan & info kontak
        Route::get('company-profile', [CompanyProfileController::class, 'show']);
        Route::post('company-profile', [CompanyProfileController::class, 'update']); // POST karena bisa upload gambar
        Route::put('contact-info', [CompanyProfileController::class, 'updateContact']);

        // Teks & gambar halaman depan (POST karena bisa upload gambar)
        Route::get('website-settings', [WebsiteSettingController::class, 'show']);
        Route::post('website-settings', [WebsiteSettingController::class, 'update']);
    });
});
