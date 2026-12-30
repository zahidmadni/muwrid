<?php

use App\Http\Controllers\Admin\HomepageController;
use App\Http\Controllers\Admin\CatalogEntryController;
use App\Http\Controllers\Admin\CityController;
use App\Http\Controllers\Admin\BrandTransferController;
use App\Http\Controllers\Admin\BuyerDirectoryController;
use App\Http\Controllers\Admin\BuyerPriceController;
use App\Http\Controllers\Admin\CatalogStatusController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MarketplaceBannerController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PlatformRoleController;
use App\Http\Controllers\Admin\PricingController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\PromotionalOfferController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\Admin\ShippingCompanyController;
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
    Route::post('/account-settings/avatar', [SettingsController::class, 'avatar'])->name('account-settings.avatar');
    Route::delete('/account-settings/avatar', [SettingsController::class, 'removeAvatar'])->name('account-settings.avatar.remove');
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
        Route::get('/vendor-performance', [\App\Http\Controllers\Admin\VendorRankingController::class, 'index'])->name('vendor-rankings.index');
        Route::put('/vendor-performance/settings', [\App\Http\Controllers\Admin\VendorRankingController::class, 'settings'])->name('vendor-rankings.settings');
        Route::put('/vendors/{vendor}/performance', [\App\Http\Controllers\Admin\VendorPerformanceController::class, 'settings'])->name('vendors.performance');
        Route::put('/vendors/{vendor}/performance/review', [\App\Http\Controllers\Admin\VendorPerformanceController::class, 'review'])->name('vendors.performance.review');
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
        Route::get('/activity', 'activity')->name('activity');
        Route::post('/export', 'export')->name('export');
        Route::patch('/status', 'statusUpdates')->name('status');
        Route::delete('/selection', 'deleteSelected')->name('delete-selected');
        Route::put('/{buyer}/details', 'update')->whereNumber('buyer')->name('update-details');
        Route::post('/{buyer}/reset-password', 'resetPassword')->whereNumber('buyer')->middleware('throttle:10,1')->name('reset-password');
        Route::post('/{buyer}/temporary-password', 'temporaryPassword')->whereNumber('buyer')->middleware('throttle:30,1')->name('temporary-password');
        Route::post('/{buyer}/resend-verification', 'resend')->whereNumber('buyer')->middleware('throttle:10,1')->name('resend-verification');
    });
    Route::prefix('buyers/{buyer}/my-list')->name('buyers.my-list')->whereNumber('buyer')->middleware('can:admin.users')
        ->controller(BuyerPriceController::class)->group(function () {
            Route::get('/', 'index');
            Route::patch('/prices', 'bulk')->middleware('can:catalogue.selling-price')->name('.prices');
            Route::put('/{product}/price', 'update')->whereNumber('product')->middleware('can:catalogue.selling-price')->name('.price');
        });
    Route::get('/buyers/create', [UserController::class, 'create'])->middleware('can:admin.users')->name('buyers.create');
    Route::get('/buyers/{user}', [UserController::class, 'showBuyer'])->middleware('can:admin.users')->name('buyers.show');
    Route::get('/buyers/{user}/edit', fn (\App\Models\User $user) => to_route('admin.buyers.show', $user))->middleware('can:admin.users');
    Route::middleware(['can:admin.users', 'can:permissions.manage'])->group(function () {
        Route::get('/users/staff/create', [UserController::class, 'createStaff'])->name('users.create-staff');
        Route::post('/users/staff', [UserController::class, 'storeStaff'])->name('users.store-staff');
    });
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
        Route::get('/{product}/details', 'detailsPage')->whereNumber('product')->middleware('can:catalog.products.view')->name('details');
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
    Route::prefix('inbound/receiving-notes')->name('inbound.receiving-notes')->middleware('can:receive-goods')
        ->controller(\App\Http\Controllers\Admin\ReceivingNoteController::class)->group(function () {
            Route::get('/', 'index');
            Route::post('/pickups/{pickup}', 'start')->whereNumber('pickup')->name('.start');
            Route::get('/{id}', 'show')->whereNumber('id')->name('.show');
            Route::put('/{id}', 'update')->whereNumber('id')->middleware('throttle:60,1')->name('.update');
            Route::get('/{id}/lines/{line}/photo', 'photo')->whereNumber(['id', 'line'])->name('.photo');
        });
    Route::prefix('inbound/vendor-returns')->name('returns.')->middleware('can:receive-goods')
        ->controller(\App\Http\Controllers\Admin\VendorReturnController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->middleware('throttle:30,1')->name('store');
            Route::get('/{id}', 'show')->whereNumber('id')->name('show');
            Route::post('/{id}/files', 'upload')->whereNumber('id')->middleware('throttle:30,1')->name('files.store');
            Route::get('/{id}/files/{file}', 'file')->whereNumber(['id', 'file'])->name('files.show');
            Route::post('/{id}/{action}', 'act')->whereNumber('id')
                ->whereIn('action', ['send', 'approve', 'pickup', 'replacement', 'replacement-received', 'close'])
                ->middleware('throttle:30,1')->name('act');
        });
    Route::get('/inbound/reverse-pickup', fn () => to_route('admin.returns.index'))->middleware('can:receive-goods')->name('inbound.reverse-pickup');
    Route::prefix('inbound')->name('inbound.')->middleware('can:admin.orders')->group(function () {
        Route::view('/put-away-batches', 'admin.inbound.index', ['section' => 'put_away_batches'])->name('put-away-batches');
    });
    Route::prefix('inventory')->name('inventory.')->middleware('can:catalog.products.view')->group(function () {
        Route::get('/', [ProductController::class, 'inventory'])->name('index');
        Route::view('/stock-adjustment', 'admin.inventory.index', ['section' => 'stock_adjustment'])->name('stock-adjustment');
        Route::get('/stock-movement', [\App\Http\Controllers\Admin\StockMovementController::class, 'index'])->name('stock-movement');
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
    Route::prefix('settings/marketplace-banners')->name('settings.marketplace-banners.')->middleware('can:homepage.manage')
        ->controller(MarketplaceBannerController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::patch('/order', 'reorder')->name('reorder');
            Route::put('/{banner}', 'update')->whereNumber('banner')->name('update');
            Route::patch('/{banner}/status', 'updateStatus')->whereNumber('banner')->name('status');
            Route::delete('/{banner}', 'destroy')->whereNumber('banner')->name('destroy');
        });
    Route::controller(\App\Http\Controllers\Admin\PaymentMethodController::class)->prefix('settings/payment-methods')
        ->name('settings.payment-methods.')->middleware('can:admin.subscriptions')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::put('/', 'update')->name('update');
        });
    Route::controller(\App\Http\Controllers\Admin\DiscountCodeController::class)->prefix('settings/discount-codes')
        ->name('settings.discount-codes.')->middleware('can:admin.subscriptions')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::patch('/{code}', 'update')->whereNumber('code')->name('update');
        });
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

        Route::get('/shipping-companies/options', [ShippingCompanyController::class, 'options'])->name('shipping-companies.options');
        Route::patch('/shipping-companies/{company}/status', [ShippingCompanyController::class, 'updateStatus'])
            ->middleware('can:permissions.manage')->name('shipping-companies.status');
        Route::resource('shipping-companies', ShippingCompanyController::class)->except('show')->parameters(['shipping-companies' => 'company'])
            ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'can:permissions.manage');

        foreach (array_diff(array_keys(AdminSidebarSections::SETTINGS), ['warehouse', 'locations', 'cities', 'shipping-companies']) as $page) {
            Route::view('/'.$page, 'admin.module-page', ['section' => 'settings', 'page' => $page])->name($page);
        }
    });
    Route::middleware('can:admin.orders')->controller(\App\Http\Controllers\ProcurementController::class)->group(function () {
        Route::get('/procurement-reminders', 'admin')->name('orders.reminders');
        Route::post('/procurement-reminders', 'settings')->name('orders.reminders.save');
        Route::post('/procurement-reminders/{id}/close', 'close')->whereNumber('id')->name('orders.reminders.close');
    });
    Route::middleware('can:admin.orders')->controller(\App\Http\Controllers\ProcurementActionController::class)->name('procurements.')->group(function () {
        Route::post('/order-fulfillment/sourcing-changes/{change}/decision', 'review')->whereNumber('change')->name('review');
        Route::post('/order-fulfillment/sourcing/{id}/reassign', 'reassign')->whereNumber('id')->name('reassign');
        Route::patch('/order-fulfillment/sourcing/{id}/due-date', 'dueDate')->whereNumber('id')->name('due-date');
        Route::post('/order-fulfillment/sourcing/{id}/comments', 'adminComment')->whereNumber('id')->middleware('throttle:30,1')->name('comment');
        Route::get('/order-fulfillment/sourcing/{id}/comments/{comment}/file', 'adminFile')->whereNumber(['id', 'comment'])->name('file');
    });
    Route::prefix('outbound')->name('outbound.')->controller(\App\Http\Controllers\Admin\FulfilmentController::class)->group(function () {
        Route::middleware('can:pick-orders')->group(function () {
            Route::get('/picking', 'picking')->name('picking');
            Route::post('/orders/{order}/picking', 'createPicking')->whereNumber('order')->name('picking.create');
            Route::get('/picking/{id}', 'showPicking')->whereNumber('id')->name('picking.show');
            Route::put('/picking/{id}', 'savePicking')->whereNumber('id')->name('picking.save');
            Route::get('/packing', 'packing')->name('packing');
            Route::get('/orders/{order}/packing', 'packForm')->whereNumber('order')->name('packing.create');
            Route::post('/orders/{order}/packing', 'pack')->whereNumber('order')->name('packing.store');
            Route::get('/packing/{id}/photo', 'packingPhoto')->whereNumber('id')->name('packing.photo');
        });
        Route::post('/picking/{id}/shortage', 'acceptShortage')->whereNumber('id')->middleware('can:admin.orders')->name('picking.shortage');
        Route::middleware('can:manage-deliveries')->group(function () {
            Route::get('/deliveries', 'deliveries')->name('deliveries');
            Route::post('/orders/{order}/delivery', 'createDelivery')->whereNumber('order')->name('deliveries.create');
            Route::post('/deliveries/{id}/{step}', 'carrierStep')->whereNumber('id')->whereIn('step', ['picked_up', 'delivered'])->name('deliveries.carrier');
        });
        Route::get('/orders/{order}/proforma', 'proforma')->whereNumber('order')->middleware('can:view-orders')->name('proforma');
        Route::get('/orders/{order}/delivery-note', 'deliveryNote')->whereNumber('order')->middleware('can:view-orders')->name('delivery-note');
    });
    Route::get('/order-fulfillment', [OrderController::class, 'index'])->middleware('can:view-orders')->name('orders.index');
    Route::get('/order-fulfillment/export', [OrderController::class, 'export'])->middleware('can:view-orders')->name('orders.export');
    Route::middleware('can:admin.orders')->group(function () {
        Route::get('/order-fulfillment/activity', [OrderController::class, 'activity'])->name('orders.activity');
        Route::get('/order-fulfillment/import/template', [OrderController::class, 'importTemplate'])->name('orders.import.template');
        Route::get('/order-fulfillment/import/reference', [OrderController::class, 'importReference'])->name('orders.import.reference');
        Route::get('/order-fulfillment/import/buyers', [OrderController::class, 'importBuyers'])->name('orders.import.buyers');
        Route::get('/order-fulfillment/import/products', [OrderController::class, 'importProducts'])->name('orders.import.products');
        Route::post('/order-fulfillment/import/preview', [OrderController::class, 'importPreview'])->name('orders.import.preview');
        Route::post('/order-fulfillment/import/validate', [OrderController::class, 'importValidate'])->name('orders.import.validate');
        Route::post('/order-fulfillment/import', [OrderController::class, 'import'])->name('orders.import');
        Route::put('/order-fulfillment/{order}', [OrderController::class, 'edit'])->whereNumber('order')->name('orders.edit');
    });
    Route::patch('/order-fulfillment/bulk', [OrderController::class, 'bulk'])->middleware('can:deliver-orders')->name('orders.bulk');
    Route::get('/order-fulfillment/{order}', [OrderController::class, 'show'])->middleware('can:view-orders')->name('orders.show');
    Route::patch('/order-fulfillment/{order}', [OrderController::class, 'update'])->middleware('can:deliver-orders')->name('orders.update');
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
    Route::get('/subscriptions/{company}/invoices/{invoice}', [SubscriptionController::class, 'invoice'])->middleware('can:view-platform-subscriptions')->whereNumber('invoice')->name('subscriptions.invoice');
    Route::get('/subscriptions/{company}/edit', [SubscriptionController::class, 'edit'])->middleware('can:view-platform-subscriptions')->name('subscriptions.edit');
    Route::post('/subscriptions/{company}/package/code', [SubscriptionController::class, 'sendPackageCode'])
        ->middleware('can:view-platform-subscriptions')->name('subscriptions.package-code');
    Route::patch('/subscriptions/{company}/package', [SubscriptionController::class, 'changePlan'])
        ->middleware(['can:view-platform-subscriptions', 'throttle:subscription-package-verification'])->name('subscriptions.change-plan');
    Route::patch('/subscriptions/{company}', [SubscriptionController::class, 'update'])->middleware('can:admin.subscriptions')->name('subscriptions.update');
    Route::post('/subscriptions/{company}/wallet', [SubscriptionController::class, 'wallet'])->middleware('can:admin.subscriptions')->name('subscriptions.wallet');
    Route::post('/subscriptions/{company}/portal', [SubscriptionController::class, 'portal'])->middleware('can:admin.subscriptions')->name('subscriptions.portal');
});
