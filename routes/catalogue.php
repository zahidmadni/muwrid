<?php

use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\CatalogueWorkspaceController;
use App\Http\Controllers\CatalogueImportController;
use App\Http\Controllers\CatalogueImageController;
use Illuminate\Support\Facades\Route;

Route::get('/catalogue-image/{product}/{image}', [CatalogueImageController::class, 'published'])
    ->whereNumber(['product', 'image'])->name('catalogue.image');



Route::prefix('catalogue')
    ->name('admin.catalogue.')
    ->middleware(['auth', 'catalogue.access'])
    ->group(function () {
        Route::prefix('imports')->name('imports.')->controller(CatalogueImportController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/new', 'index')->defaults('mode', 'new')->name('new');
            Route::get('/bulk-update', 'index')->defaults('mode', 'bulk')->name('bulk');
            Route::get('/template', 'template')->name('template');
            Route::post('/', 'store')->middleware('throttle:10,1')->name('store');
            Route::get('/{batch}', 'show')->whereNumber('batch')->name('show');
            Route::post('/{batch}/confirm', 'confirm')->whereNumber('batch')->name('confirm');
            Route::post('/{batch}/rows/{row}', 'updateRow')->whereNumber(['batch', 'row'])->name('rows.update');
            Route::post('/{batch}/remove-rows', 'removeRows')->whereNumber('batch')->name('remove-rows');
            Route::post('/{batch}/cancel', 'cancel')->whereNumber('batch')->name('cancel');
            Route::get('/{batch}/{file}', 'download')->whereNumber('batch')
                ->whereIn('file', ['original', 'errors'])->name('download');
        });

        Route::controller(CatalogueWorkspaceController::class)->group(function () {
            Route::get('/products/export', 'export')->name('export');
            Route::get('/filter-options', 'options')->name('filter-options');
            Route::put('/display-preferences', 'preferences')->name('preferences');
            Route::patch('/products/bulk', 'bulk')->name('bulk');
        });

        Route::controller(CatalogueImageController::class)->group(function () {
            Route::post('/products/{product}/images', 'store')->whereNumber('product')->name('images.store');
            Route::get('/products/{product}/images/{image}', 'show')->whereNumber(['product', 'image'])->name('images.show');
        });

        Route::controller(CatalogueController::class)->group(function () {
            Route::get('/products', 'index')->name('products');
            Route::get('/products/create', 'form')->name('create');
            Route::get('/products/{product}/edit', 'form')->whereNumber('product')->name('edit');
            Route::post('/products', 'store')->name('store');
            Route::put('/products/{product}', 'update')->whereNumber('product')->name('update');
            Route::patch('/products/bulk-control', 'bulkControl')->name('bulk-control');
            Route::delete('/products/selected', 'bulkDestroy')->name('bulk-destroy');
            Route::patch('/products/{product}/control', 'control')->whereNumber('product')->name('control');
            Route::get('/products/{product}/activity', 'audit')->whereNumber('product')->middleware('can:catalogue.audit')->name('audit');
            Route::get('/pending-approvals', 'index')->defaults('catalogueMode', 'approvals')->name('approvals');
            Route::get('/change-requests', 'index')->defaults('catalogueMode', 'changes')->name('changes');
            Route::post('/review', 'review')->name('review');
            Route::get('/approval-policy', 'settings')->name('policy');
            Route::put('/approval-policy', 'saveSettings')->name('policy.save');
            Route::get('/options', 'options')->name('options');
            Route::get('/notifications', 'notifications')->name('notifications');
        });
    });
