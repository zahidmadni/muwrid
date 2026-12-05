<?php

use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\CatalogueWorkspaceController;
use App\Http\Controllers\CatalogueImportController;
use App\Http\Controllers\CatalogueImageController;
use App\Http\Middleware\EnsureVendorCatalogue;
use Illuminate\Support\Facades\Route;

Route::get('/catalogue-image/{product}/{image}', [CatalogueImageController::class, 'published'])
    ->whereNumber(['product', 'image'])->name('catalogue.image');

$importRoutes = function () {
    Route::prefix('imports')->name('imports.')->group(function () {
        Route::get('/', [CatalogueImportController::class, 'index'])->name('index');
        Route::get('/new', [CatalogueImportController::class, 'index'])->defaults('mode', 'new')->name('new');
        Route::get('/bulk-update', [CatalogueImportController::class, 'index'])->defaults('mode', 'bulk')->name('bulk');
        Route::get('/template', [CatalogueImportController::class, 'template'])->name('template');
        Route::post('/', [CatalogueImportController::class, 'store'])->middleware('throttle:10,1')->name('store');
        Route::get('/{batch}', [CatalogueImportController::class, 'show'])->whereNumber('batch')->name('show');
        Route::post('/{batch}/confirm', [CatalogueImportController::class, 'confirm'])->whereNumber('batch')->name('confirm');
        Route::post('/{batch}/cancel', [CatalogueImportController::class, 'cancel'])->whereNumber('batch')->name('cancel');
        Route::get('/{batch}/{file}', [CatalogueImportController::class, 'download'])->whereNumber('batch')
            ->whereIn('file', ['original', 'errors'])->name('download');
    });
};

Route::prefix('catalogue')->name('admin.catalogue.')->middleware(['auth', 'platform.admin', 'can:catalog.products.view'])->group(function () use ($importRoutes) {
    $importRoutes();
    Route::get('/products', [CatalogueController::class, 'index'])->name('products');
    Route::get('/products/export', [CatalogueWorkspaceController::class, 'export'])->name('export');
    Route::get('/filter-options', [CatalogueWorkspaceController::class, 'options'])->name('filter-options');
    Route::put('/display-preferences', [CatalogueWorkspaceController::class, 'preferences'])->name('preferences');
    Route::get('/products/create', [CatalogueController::class, 'form'])->middleware('can:catalog.products.create')->name('create');
    Route::get('/products/{product}/edit', [CatalogueController::class, 'form'])->whereNumber('product')->middleware('can:catalog.products.edit')->name('edit');
    Route::post('/products', [CatalogueController::class, 'store'])->middleware('can:catalog.products.create')->name('store');
    Route::put('/products/{product}', [CatalogueController::class, 'update'])->whereNumber('product')->middleware('can:catalog.products.edit')->name('update');
    Route::patch('/products/bulk', [CatalogueWorkspaceController::class, 'bulk'])->name('bulk');
    Route::patch('/products/bulk-control', [CatalogueController::class, 'bulkControl'])->middleware('can:catalogue.suspend')->name('bulk-control');
    Route::delete('/products/selected', [CatalogueController::class, 'bulkDestroy'])->middleware('can:catalog.products.delete')->name('bulk-destroy');
    Route::patch('/products/{product}/control', [CatalogueController::class, 'control'])->whereNumber('product')->name('control');
    Route::post('/products/{product}/images', [CatalogueImageController::class, 'store'])->whereNumber('product')->middleware('can:catalog.products.edit')->name('images.store');
    Route::get('/products/{product}/images/{image}', [CatalogueImageController::class, 'show'])->whereNumber(['product', 'image'])->name('images.show');
    Route::get('/products/{product}/activity', [CatalogueController::class, 'audit'])->whereNumber('product')->middleware('can:catalogue.audit')->name('audit');
    Route::get('/pending-approvals', [CatalogueController::class, 'index'])->defaults('catalogueMode', 'approvals')->name('approvals');
    Route::get('/change-requests', [CatalogueController::class, 'index'])->defaults('catalogueMode', 'changes')->name('changes');
    Route::post('/review', [CatalogueController::class, 'review'])->name('review');
    Route::get('/approval-policy', [CatalogueController::class, 'settings'])->middleware('can:catalogue.settings')->name('policy');
    Route::put('/approval-policy', [CatalogueController::class, 'saveSettings'])->middleware('can:catalogue.settings')->name('policy.save');
    Route::get('/options', [CatalogueController::class, 'options'])->name('options');
    Route::get('/notifications', [CatalogueController::class, 'notifications'])->name('notifications');
});

Route::prefix('vendor/catalogue')->name('vendor.catalogue.')->middleware(['auth', EnsureVendorCatalogue::class])->group(function () use ($importRoutes) {
    $importRoutes();
    Route::get('/products', [CatalogueController::class, 'index'])->name('products');
    Route::get('/products/export', [CatalogueWorkspaceController::class, 'export'])->name('export');
    Route::get('/filter-options', [CatalogueWorkspaceController::class, 'options'])->name('filter-options');
    Route::put('/display-preferences', [CatalogueWorkspaceController::class, 'preferences'])->name('preferences');
    Route::get('/products/create', [CatalogueController::class, 'form'])->name('create');
    Route::get('/products/{product}/edit', [CatalogueController::class, 'form'])->whereNumber('product')->name('edit');
    Route::post('/products', [CatalogueController::class, 'store'])->name('store');
    Route::put('/products/{product}', [CatalogueController::class, 'update'])->whereNumber('product')->name('update');
    Route::post('/products/{product}/images', [CatalogueImageController::class, 'store'])->whereNumber('product')->name('images.store');
    Route::get('/products/{product}/images/{image}', [CatalogueImageController::class, 'show'])->whereNumber(['product', 'image'])->name('images.show');
    Route::get('/products/{product}/activity', [CatalogueController::class, 'audit'])->whereNumber('product')->name('audit');
    Route::get('/pending-approvals', [CatalogueController::class, 'index'])->defaults('catalogueMode', 'approvals')->name('approvals');
    Route::get('/change-requests', [CatalogueController::class, 'index'])->defaults('catalogueMode', 'changes')->name('changes');
    Route::get('/options', [CatalogueController::class, 'options'])->name('options');
    Route::get('/notifications', [CatalogueController::class, 'notifications'])->name('notifications');
});
