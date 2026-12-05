<?php

use App\Http\Controllers\Admin\HomepageController;
use App\Http\Controllers\Admin\CatalogEntryController;
use App\Http\Controllers\Admin\CityController;
use App\Http\Controllers\Admin\BrandTransferController;
use App\Http\Controllers\Admin\BuyerDirectoryController;
use App\Http\Controllers\Admin\CatalogStatusController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PlatformRoleController;
use App\Http\Controllers\Admin\PricingController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\PromotionalOfferController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Admin\SkuBarcodeController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VendorController;
use App\Http\Controllers\Admin\VendorDirectoryController;
use App\Http\Controllers\Admin\WarehouseController;
use App\Http\Controllers\Admin\WarehouseLocationController;
use App\Http\Controllers\SettingsController;
use App\Support\AdminSidebarSections;
use Illuminate\Support\Facades\Route;

Route::name('admin.')->middleware(['auth', 'platform.admin'])->group(function () {
    Route::view('/account-settings', 'admin.account-settings')->name('account-settings');
    Route::patch('/account-settings', [SettingsController::class, 'updateProfile'])->name('account-settings.update');
    Route::put('/account-settings/password', [SettingsController::class, 'password'])->name('account-settings.password');
    Route::get('/admin-search', SearchController::class)->name('search');
    Route::get('/admin-dashboard/data', [DashboardController::class, 'data'])->middleware('can:admin.view')->name('dashboard.data');
    Route::middleware('can:permissions.manage')->group(function () {
        Route::get('/permission-sets', [PlatformRoleController::class, 'index'])->name('platform-roles.index');
        Route::get('/permission-sets/create', [PlatformRoleController::class, 'create'])->name('platform-roles.create');
        Route::get('/permission-sets/{role}/edit', [PlatformRoleController::class, 'edit'])->middleware('can:manage-platform-role,role')->name('platform-roles.edit');
        Route::post('/permission-sets', [PlatformRoleController::class, 'store'])->name('platform-roles.store');
        Route::put('/permission-sets/{role}', [PlatformRoleController::class, 'update'])->middleware('can:manage-platform-role,role')->name('platform-roles.update');
        Route::put('/permission-sets/{role}/assignment', [PlatformRoleController::class, 'assign'])->middleware('can:manage-platform-role,role')->name('platform-roles.assign');
    });
    Route::get('/website-inquiries', [HomepageController::class, 'inquiries'])->middleware('can:inquiries.manage')->name('homepage.inquiries');
    Route::patch('/website-inquiries/{inquiry}', [HomepageController::class, 'updateInquiry'])->whereNumber('inquiry')->middleware('can:inquiries.manage')->name('homepage.inquiries.update');
    Route::middleware('can:admin.users')->group(function () {
        Route::post('/vendors/export', [VendorDirectoryController::class, 'export'])->name('vendors.export');
        Route::patch('/vendors/status', [VendorDirectoryController::class, 'status'])->name('vendors.status');
        Route::get('/vendor-locations', [VendorController::class, 'locations'])->name('vendors.locations');
        Route::get('/vendors/{vendor}/attachments/{attachment}', [VendorController::class, 'download'])->name('vendors.attachments.download');
        Route::post('/vendors/{vendor}/users', [VendorController::class, 'storeMember'])->name('vendors.members.store');
        Route::put('/vendors/{vendor}/users/{member}', [VendorController::class, 'updateMember'])->name('vendors.members.update');
    });
    Route::resource('vendors', VendorController::class)->except('destroy')->middleware('can:admin.users');
    Route::prefix('buyers')->name('buyers.')->middleware('can:admin.users')->controller(BuyerDirectoryController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/export', 'export')->name('export');
        Route::patch('/status', 'statusUpdates')->name('status');
        Route::delete('/selection', 'deleteSelected')->name('delete-selected');
        Route::put('/{buyer}/details', 'update')->whereNumber('buyer')->name('update-details');
        Route::post('/{buyer}/resend-verification', 'resend')->whereNumber('buyer')->middleware('throttle:10,1')->name('resend-verification');
    });
    Route::get('/buyers/{user}', [UserController::class, 'showBuyer'])->middleware('can:admin.users')->name('buyers.show');
    Route::get('/buyers/{user}/edit', fn (\App\Models\User $user) => to_route('admin.buyers.show', $user))->middleware('can:admin.users');
    Route::resource('users', UserController::class)->except('show')->middleware('can:admin.users');
    Route::patch('/products/bulk-status', CatalogStatusController::class)->defaults('kind', 'products')->middleware('can:catalog.products.edit')->name('products.bulk-status');
    Route::get('/catalog/brands/export', [BrandTransferController::class, 'export'])->middleware('can:catalog.brands.view')->name('brands.export');
    Route::post('/catalog/brands/import', [BrandTransferController::class, 'import'])->middleware('can:catalog.brands.create')->name('brands.import');
    Route::delete('/catalog/brands/selected', [BrandTransferController::class, 'destroy'])->middleware('can:catalog.brands.delete')->name('brands.destroy-selected');
    Route::patch('/catalog/brands/bulk-status', CatalogStatusController::class)->defaults('kind', 'brands')->middleware('can:catalog.brands.edit')->name('brands.bulk-status');
    Route::patch('/catalog/categories/bulk-status', CatalogStatusController::class)->defaults('kind', 'categories')->middleware('can:catalog.categories.edit')->name('categories.bulk-status');
    Route::patch('/catalog/units/bulk-status', CatalogStatusController::class)->defaults('kind', 'units')->middleware('can:catalog.units.edit')->name('units.bulk-status');
    Route::prefix('/catalog/sku-barcodes')->name('barcodes.')->middleware('can:catalog.products.view')->group(function () {
        Route::get('/', [SkuBarcodeController::class, 'index'])->name('index');
        Route::post('/print', [SkuBarcodeController::class, 'print'])->name('print');
        Route::post('/export', [SkuBarcodeController::class, 'export'])->name('export');
    });
    Route::prefix('/catalog/promotional-offers')->name('promotional-offers.')->controller(PromotionalOfferController::class)
        ->middleware('can:catalog.products.view')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/products', 'products')->name('products');
            Route::get('/options', 'options')->name('options');
            Route::post('/preview', 'preview')->name('preview');
            Route::get('/{offer}', 'show')->whereNumber('offer')->name('show');
            Route::post('/', 'store')->middleware('can:catalog.products.create')->name('store');
            Route::put('/{offer}', 'update')->middleware('can:catalog.products.edit')->name('update');
            Route::post('/{offer}/duplicate', 'duplicate')->middleware('can:catalog.products.create')->name('duplicate');
            Route::post('/{offer}/activate', 'activate')->middleware('can:catalogue.publish')->name('activate');
            Route::post('/{offer}/deactivate', 'deactivate')->middleware('can:catalogue.publish')->name('deactivate');
            Route::delete('/{offer}', 'destroy')->middleware('can:catalog.products.delete')->name('destroy');
        });
    Route::controller(ProductController::class)->prefix('products')->name('products.')->group(function () {
        Route::get('/', 'index')->middleware('can:catalog.products.view')->name('index');
        Route::get('/create', 'create')->middleware('can:catalog.products.create')->name('create');
        Route::post('/', 'store')->middleware('can:catalog.products.create')->name('store');
        Route::get('/{product}', 'show')->whereNumber('product')->middleware('can:catalog.products.view')->name('show');
        Route::get('/{product}/edit', 'edit')->whereNumber('product')->middleware('can:catalog.products.edit')->name('edit');
        Route::match(['put', 'patch'], '/{product}', 'update')->whereNumber('product')->middleware('can:catalog.products.edit')->name('update');
        Route::delete('/{product}', 'destroy')->whereNumber('product')->middleware('can:catalog.products.delete')->name('destroy');
    });
    foreach (['categories', 'brands', 'units'] as $kind) {
        Route::controller(CatalogEntryController::class)->prefix("catalog/{$kind}")->name("{$kind}.")->group(function () use ($kind) {
            Route::get('/', 'index')->defaults('kind', $kind)->middleware("can:catalog.{$kind}.view")->name('index');
            Route::get('/options', 'options')->defaults('kind', $kind)->middleware('can:catalog.lookup,kind')->name('options');
            Route::get('/create', 'create')->defaults('kind', $kind)->middleware("can:catalog.{$kind}.create")->name('create');
            Route::get('/{entry}/edit', 'edit')->defaults('kind', $kind)->whereNumber('entry')->middleware("can:catalog.{$kind}.edit")->name('edit');
            Route::get('/{entry}', 'show')->defaults('kind', $kind)->whereNumber('entry')->middleware("can:catalog.{$kind}.view")->name('show');
            Route::post('/', 'save')->defaults('kind', $kind)->middleware("can:catalog.{$kind}.create")->name('store');
            Route::put('/{entry}', 'save')->defaults('kind', $kind)->whereNumber('entry')->middleware("can:catalog.{$kind}.edit")->name('update');
            Route::delete('/{entry}', 'destroy')->defaults('kind', $kind)->whereNumber('entry')->middleware("can:catalog.{$kind}.delete")->name('destroy');
        });
    }
    Route::resource('access-roles', RoleController::class)->parameters(['access-roles' => 'role'])->names('roles')->except('show')->middleware('can:admin.roles');
    Route::prefix('inbound')->name('inbound.')->middleware('can:admin.orders')->group(function () {
        Route::view('/receiving-notes', 'admin.inbound.index', ['section' => 'receiving_notes'])->name('receiving-notes');
        Route::view('/put-away-batches', 'admin.inbound.index', ['section' => 'put_away_batches'])->name('put-away-batches');
        Route::view('/reverse-pickup', 'admin.inbound.index', ['section' => 'reverse_pickup'])->name('reverse-pickup');
    });
    Route::prefix('inventory')->name('inventory.')->middleware('can:catalog.products.view')->group(function () {
        Route::get('/', [ProductController::class, 'inventory'])->name('index');
        Route::view('/stock-adjustment', 'admin.inventory.index', ['section' => 'stock_adjustment'])->name('stock-adjustment');
        Route::view('/stock-movement', 'admin.inventory.index', ['section' => 'stock_movement'])->name('stock-movement');
        Route::view('/expiry-date', 'admin.inventory.index', ['section' => 'expiry_date'])->name('expiry-date');
    });
    foreach (AdminSidebarSections::MODULES as $section => [, $pages]) {
        if ($section === 'partners') {
            continue;
        }
        Route::prefix($section)->name($section.'.')->middleware('can:admin.view')->group(function () use ($section, $pages) {
            foreach (array_keys($pages) as $page) {
                if ($section === 'employee' && $page === 'employees') {
                    continue;
                }

                Route::view('/'.$page, 'admin.module-page', ['section' => $section, 'page' => $page])->name($page);
            }
        });
    }
    Route::prefix('settings')->name('settings.')->middleware('can:admin.view')->group(function () {
        Route::get('/warehouse/options', [WarehouseController::class, 'options'])->name('warehouse.options');
        Route::patch('/warehouse/{warehouse}/status', [WarehouseController::class, 'updateStatus'])
            ->middleware('can:permissions.manage')->name('warehouse.status');
        Route::resource('warehouse', WarehouseController::class)->except('show')
            ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'can:permissions.manage');
        Route::get('/locations/options', [WarehouseLocationController::class, 'options'])->name('locations.options');
        Route::patch('/locations/{location}/status', [WarehouseLocationController::class, 'updateStatus'])
            ->middleware('can:permissions.manage')->name('locations.status');
        Route::resource('locations', WarehouseLocationController::class)->except('show')
            ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'can:permissions.manage');

        Route::get('/cities/options', [CityController::class, 'options'])->name('cities.options');
        Route::patch('/cities/{city}/status', [CityController::class, 'updateStatus'])
            ->middleware('can:permissions.manage')->name('cities.status');
        Route::resource('cities', CityController::class)->except('show')
            ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'can:permissions.manage');

        foreach (array_diff(array_keys(AdminSidebarSections::SETTINGS), ['warehouse', 'locations', 'cities']) as $page) {
            Route::view('/'.$page, 'admin.module-page', ['section' => 'settings', 'page' => $page])->name($page);
        }
    });
    Route::get('/order-fulfillment', [OrderController::class, 'index'])->middleware('can:admin.orders')->name('orders.index');
    Route::get('/order-fulfillment/export', [OrderController::class, 'export'])->middleware('can:admin.orders')->name('orders.export');
    Route::patch('/order-fulfillment/bulk', [OrderController::class, 'bulk'])->middleware('can:admin.orders')->name('orders.bulk');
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
    Route::get('/subscriptions', [SubscriptionController::class, 'index'])->middleware('can:view-platform-subscriptions')->name('subscriptions.index');
    Route::get('/subscriptions/{company}/history', [SubscriptionController::class, 'history'])->middleware('can:view-platform-subscriptions')->name('subscriptions.history');
    Route::get('/subscriptions/{company}/edit', [SubscriptionController::class, 'edit'])->middleware('can:view-platform-subscriptions')->name('subscriptions.edit');
    Route::post('/subscriptions/{company}/package/code', [SubscriptionController::class, 'sendPackageCode'])
        ->middleware('can:view-platform-subscriptions')->name('subscriptions.package-code');
    Route::patch('/subscriptions/{company}/package', [SubscriptionController::class, 'changePlan'])
        ->middleware(['can:view-platform-subscriptions', 'throttle:subscription-package-verification'])->name('subscriptions.change-plan');
    Route::patch('/subscriptions/{company}', [SubscriptionController::class, 'update'])->middleware('can:admin.subscriptions')->name('subscriptions.update');
    Route::post('/subscriptions/{company}/portal', [SubscriptionController::class, 'portal'])->middleware('can:admin.subscriptions')->name('subscriptions.portal');
});
