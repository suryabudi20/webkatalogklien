<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

/*
|--------------------------------------------------------------------------
| Admin pages (Inertia). Data diambil dari /api/admin/* oleh halamannya.
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('products', fn () => Inertia::render('admin/Products/Index'))->name('products');
        Route::get('products/create', fn () => Inertia::render('admin/Products/Form'))->name('products.create');
        Route::get('products/{id}/edit', fn (int $id) => Inertia::render('admin/Products/Form', ['productId' => $id]))
            ->whereNumber('id')
            ->name('products.edit');

        Route::get('categories', fn () => Inertia::render('admin/Categories/Index'))->name('categories');
        Route::get('messages', fn () => Inertia::render('admin/Messages/Index'))->name('messages');
        Route::get('company', fn () => Inertia::render('admin/Company/Index'))->name('company');
        Route::get('website', fn () => Inertia::render('admin/Website/Index'))->name('website');
    });

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
