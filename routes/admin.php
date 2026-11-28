<?php

use App\Http\Controllers\Admin\HomepageController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PlatformRoleController;
use App\Http\Controllers\Admin\PricingController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::name('admin.')->middleware(['auth', 'platform.admin'])->group(function () {
    Route::get('/admin-search', SearchController::class)->name('search');
    Route::get('/admin-dashboard/data', [DashboardController::class, 'data'])->middleware('can:admin.view')->name('dashboard.data');
    Route::middleware('can:permissions.manage')->group(function () {
        Route::get('/permission-sets', [PlatformRoleController::class, 'index'])->name('platform-roles.index');
        Route::post('/permission-sets', [PlatformRoleController::class, 'store'])->name('platform-roles.store');
        Route::put('/permission-sets/{role}', [PlatformRoleController::class, 'update'])->name('platform-roles.update');
        Route::put('/permission-sets/{role}/assignment', [PlatformRoleController::class, 'assign'])->name('platform-roles.assign');
    });
    Route::get('/website-inquiries', [HomepageController::class, 'inquiries'])->middleware('can:inquiries.manage')->name('homepage.inquiries');
    Route::patch('/website-inquiries/{inquiry}', [HomepageController::class, 'updateInquiry'])->whereNumber('inquiry')->middleware('can:inquiries.manage')->name('homepage.inquiries.update');
    Route::resource('users', UserController::class)->except('show')->middleware('can:admin.users');
    Route::resource('products', ProductController::class)->except('show')->middleware('can:admin.products');
    Route::resource('access-roles', RoleController::class)->parameters(['access-roles' => 'role'])->names('roles')->except('show')->middleware('can:admin.roles');
    Route::get('/order-fulfillment', [OrderController::class, 'index'])->middleware('can:admin.orders')->name('orders.index');
    Route::get('/order-fulfillment/{order}', [OrderController::class, 'show'])->middleware('can:admin.orders')->name('orders.show');
    Route::patch('/order-fulfillment/{order}', [OrderController::class, 'update'])->middleware('can:admin.orders')->name('orders.update');
    Route::prefix('pricing-editor')->name('pricing.')->middleware('can:admin.subscriptions')->group(function () {
        Route::get('/', [PricingController::class, 'index'])->name('index');
        Route::get('/plans/create', [PricingController::class, 'planForm'])->name('plans.create');
        Route::post('/plans', [PricingController::class, 'savePlan'])->name('plans.store');
        Route::get('/plans/{plan}/edit', [PricingController::class, 'planForm'])->name('plans.edit');
        Route::put('/plans/{plan}', [PricingController::class, 'savePlan'])->name('plans.update');
        Route::delete('/plans/{plan}', [PricingController::class, 'deletePlan'])->name('plans.destroy');
        Route::get('/add-ons/create', [PricingController::class, 'addOnForm'])->name('add-ons.create');
        Route::post('/add-ons', [PricingController::class, 'saveAddOn'])->name('add-ons.store');
        Route::get('/add-ons/{addOn}/edit', [PricingController::class, 'addOnForm'])->name('add-ons.edit');
        Route::put('/add-ons/{addOn}', [PricingController::class, 'saveAddOn'])->name('add-ons.update');
        Route::delete('/add-ons/{addOn}', [PricingController::class, 'deleteAddOn'])->name('add-ons.destroy');
    });
    Route::get('/subscriptions', [SubscriptionController::class, 'index'])->middleware('can:admin.subscriptions')->name('subscriptions.index');
    Route::get('/subscriptions/{company}/edit', [SubscriptionController::class, 'edit'])->middleware('can:admin.subscriptions')->name('subscriptions.edit');
    Route::patch('/subscriptions/{company}', [SubscriptionController::class, 'update'])->middleware('can:admin.subscriptions')->name('subscriptions.update');
    Route::post('/subscriptions/{company}/portal', [SubscriptionController::class, 'portal'])->middleware('can:admin.subscriptions')->name('subscriptions.portal');
});
