<?php

use App\Http\Controllers\AccountDashboardController;
use App\Http\Controllers\Admin\HelpController as HelpEditorController;
use App\Http\Controllers\Admin\HomepageController as HomepageEditorController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuyerRegistrationVerificationController;
use App\Http\Controllers\BuyerOrderComposerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\MyListController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PickupController;
use App\Http\Controllers\PricingPreviewController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TeamController;
use App\Http\Middleware\LegacyPublicUrl;
use Illuminate\Support\Facades\Route;

Route::match(['get', 'post'], '/whatsapp/webhook', [\App\Http\Controllers\ProcurementController::class, 'webhook']);
Route::post('/language/{locale}', LanguageController::class)->name('language.switch');
Route::prefix('{siteLocale}')->where(['siteLocale' => implode('|', config('localization.supported'))])
    ->group(function () {
        require __DIR__.'/public.php';
        // Opens one invoice without a login, only through a signed link from the Share button.
        Route::get('/shared-invoices/{invoice}', [SubscriptionController::class, 'sharedInvoice'])->middleware(['signed:relative', 'throttle:30,1,shared-invoice:'])->whereNumber('invoice')->name('invoice.shared');

        Route::middleware(['auth', 'platform.admin', 'can:homepage.manage'])->group(function () {
            Route::get('/website-settings/{section}', [HomepageEditorController::class, 'index'])
                ->whereIn('section', ['business', 'banners', 'categories', 'features', 'steps'])->name('admin.homepage.index');
            Route::put('/website-settings/{section}', [HomepageEditorController::class, 'update'])
                ->whereIn('section', ['business', 'banners', 'categories', 'features', 'steps'])->name('admin.homepage.update');
            Route::get('/homepage-editor', fn () => to_route('admin.homepage.index', ['section' => 'business']));
            Route::get('/help-editor', [HelpEditorController::class, 'edit'])->name('admin.help.edit');
            Route::put('/help-editor', [HelpEditorController::class, 'update'])->name('admin.help.update');
            Route::prefix('help-editor')->name('admin.help.')->group(function () {
                Route::get('/topics/create', [HelpEditorController::class, 'topicForm'])->name('topics.create');
                Route::post('/topics', [HelpEditorController::class, 'saveTopic'])->name('topics.store');
                Route::get('/topics/{topic}/edit', [HelpEditorController::class, 'topicForm'])->name('topics.edit');
                Route::put('/topics/{topic}', [HelpEditorController::class, 'saveTopic'])->name('topics.update');
                Route::delete('/topics/{topic}', [HelpEditorController::class, 'deleteTopic'])->name('topics.destroy');
                Route::get('/articles/create', [HelpEditorController::class, 'articleForm'])->name('articles.create');
                Route::post('/articles', [HelpEditorController::class, 'saveArticle'])->name('articles.store');
                Route::get('/articles/{article}/edit', [HelpEditorController::class, 'articleForm'])->name('articles.edit');
                Route::put('/articles/{article}', [HelpEditorController::class, 'saveArticle'])->name('articles.update');
                Route::delete('/articles/{article}', [HelpEditorController::class, 'deleteArticle'])->name('articles.destroy');
            });
        });

        Route::prefix('verify-registration')->name('buyer.verification.')->middleware('auth')->group(function () {
            Route::get('/', [BuyerRegistrationVerificationController::class, 'show'])->name('show');
            Route::post('/', [BuyerRegistrationVerificationController::class, 'verify'])->middleware('throttle:15,1,buyer-otp-verify:')->name('verify');
            Route::post('/resend', [BuyerRegistrationVerificationController::class, 'resend'])->middleware('throttle:8,1,buyer-otp-resend:')->name('resend');
        });

        Route::controller(\App\Http\Controllers\PasswordChangeController::class)->middleware('auth')->group(function () {
            Route::get('/change-password', 'show')->name('password.change');
            Route::put('/change-password', 'update')->middleware('throttle:15,1')->name('password.change.update');
        });

        Route::controller(PickupController::class)->middleware('auth')->group(function () {
            Route::post('/orders/{order}/pickups', 'store')->whereNumber('order')->middleware('catalogue.access')->name('pickups.store');
            Route::patch('/pickups/{id}/assignment', 'assign')->whereNumber('id')
                ->middleware('platform.admin')->name('pickups.assign');
            Route::middleware(\App\Http\Middleware\AccountContext::class)->group(function () {
                Route::get('/pickups', 'index')->name('pickups.index');
                Route::get('/pickups/{id}', 'show')->whereNumber('id')->name('pickups.show');
                Route::get('/pickups/{id}/photo', 'photo')->whereNumber('id')->name('pickups.photo');
            });
        });
        Route::controller(\App\Http\Controllers\CourierPickupController::class)
            ->middleware(['auth', \App\Http\Middleware\AccountContext::class])->group(function () {
            Route::middleware('throttle:30,1')->group(function () {
                foreach (['accept' => 'accept', 'reject' => 'reject', 'picked-up' => 'pickedUp', 'delivered' => 'delivered',
                    'problem' => 'problem', 'reassignment' => 'reassignment'] as $path => $action) {
                    Route::post('/pickups/{id}/'.$path, $action)->whereNumber('id')->name('pickups.'.$action);
                }
            });
            Route::get('/pickups/{id}/events/{event}/photo', 'photo')->whereNumber(['id', 'event'])->name('pickups.events.photo');
        });
        Route::get('/notifications', \App\Http\Controllers\NotificationController::class)
            ->middleware(['auth', \App\Http\Middleware\AccountContext::class])->name('notifications');
        Route::get('/notifications/{id}/open', [\App\Http\Controllers\NotificationController::class, 'open'])
            ->whereUuid('id')->middleware(['auth', \App\Http\Middleware\AccountContext::class])->name('notifications.open');
        Route::post('/notifications/{id}/read', [\App\Http\Controllers\NotificationController::class, 'read'])
            ->whereUuid('id')->middleware(['auth', \App\Http\Middleware\AccountContext::class])->name('notifications.read');
        Route::get('/vendor/notifications', fn () => to_route('notifications'))->middleware('auth');
        Route::post('/notifications/{id}/acknowledge', [\App\Http\Controllers\ProcurementController::class, 'acknowledge'])
            ->middleware(['auth', 'catalogue.access'])->whereNumber('id')->name('notifications.acknowledge');
        Route::controller(\App\Http\Controllers\VendorReturnPortalController::class)->prefix('vendor/returns')->name('vendor-returns.')
            ->middleware(['auth', 'catalogue.access'])->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/{id}', 'show')->whereNumber('id')->name('show');
                Route::post('/{id}/response', 'respond')->whereNumber('id')->middleware('throttle:30,1')->name('respond');
                Route::post('/{id}/replacement-ready', 'replacementReady')->whereNumber('id')->middleware('throttle:30,1')->name('replacement-ready');
                Route::post('/{id}/files', 'upload')->whereNumber('id')->middleware('throttle:30,1')->name('files.store');
                Route::get('/{id}/files/{file}', 'file')->whereNumber(['id', 'file'])->name('files.show');
            });
        Route::controller(\App\Http\Controllers\ProcurementActionController::class)->prefix('procurements/{id}')->name('procurements.')
            ->whereNumber('id')->middleware(['auth', 'catalogue.access'])->group(function () {
                Route::post('/cancel', 'cancel')->name('cancel');
                Route::post('/proposals', 'propose')->name('propose');
                Route::post('/comments', 'vendorComment')->middleware('throttle:30,1')->name('comment');
                Route::get('/comments/{comment}/file', 'vendorFile')->whereNumber('comment')->name('file');
            });
        Route::get('/orders/{order}', \App\Http\Controllers\AccountOrdersController::class)
            ->whereNumber('order')->middleware('auth')->name('orders.show');
        Route::get('/orders', \App\Http\Controllers\AccountOrdersController::class)->middleware('auth')->name('orders');
        Route::get('/vendor/orders/{queue?}', function (\Illuminate\Http\Request $request, ?string $queue = null) {
            abort_unless($request->attributes->has('catalogueVendor'), 403);

            return to_route('orders', ['queue' => $queue] + $request->except(['siteLocale', 'queue']));
        })->middleware(['auth', 'catalogue.access']);
        Route::get('/dashboard', AccountDashboardController::class)->middleware('auth')->name('dashboard');
        Route::get('/workspace-overview', DashboardController::class)
            ->middleware(['auth', 'workspace', 'subscribed', 'can:view dashboard'])->name('workspace.overview');

        require __DIR__.'/admin.php';
        require __DIR__.'/catalogue.php';

        Route::fallback(fn () => abort(404));
    });
Route::name('legacy.')->middleware(LegacyPublicUrl::class)->group(__DIR__.'/public.php');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.index');
Route::get('/sitemap-{locale}.xml', [SitemapController::class, 'show'])
    ->whereIn('locale', config('localization.supported'))->name('sitemap.locale');

if (app()->environment('local', 'testing')) {
    Route::get('/pricing-preview/{concept}', PricingPreviewController::class)
        ->whereIn('concept', ['premium', 'comparison', 'explorer'])
        ->name('pricing.preview');
}
Route::post('/stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');
// Outside the web group: a cross-site POST carries no session cookie, and starting a new session would sign the customer out.
Route::controller(\App\Http\Controllers\PaymentCallbackController::class)->prefix('payments/{reference}/{token}')->name('payments.')
    ->withoutMiddleware('web')->middleware('throttle:120,1')->whereUuid('reference')->whereAlphaNumeric('token')->group(function () {
        Route::match(['get', 'post'], '/return', 'returned')->name('return');
        Route::post('/notify', 'notify')->name('notify');
    });
Route::get('/dashboard', fn () => to_route('dashboard'));
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::prefix('{siteLocale}')->where(['siteLocale' => implode('|', config('localization.supported'))])
    ->middleware(['auth', 'workspace'])->group(function () {
    Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscription');
    Route::get('/wallet', [SubscriptionController::class, 'wallet'])->middleware('can:manage subscription')->name('wallet');
    Route::get('/invoices', [SubscriptionController::class, 'invoices'])->middleware('can:manage subscription')->name('invoices');
    Route::get('/subscription/checkout/{plan}', [SubscriptionController::class, 'show'])->middleware('can:manage subscription')->name('subscription.show');
    Route::post('/subscription/checkout', [SubscriptionController::class, 'checkout'])->middleware(['can:manage subscription', 'throttle:5,1,subscription-checkout:'])->name('subscription.checkout');
    Route::post('/subscription/discount', [SubscriptionController::class, 'discount'])->middleware(['can:manage subscription', 'throttle:10,1,subscription-discount:'])->name('subscription.discount');
    Route::post('/subscription/wallet', [SubscriptionController::class, 'recharge'])->middleware(['can:manage subscription', 'throttle:5,1,wallet-recharge:'])->name('subscription.recharge');
    Route::get('/subscription/invoices/{invoice}', [SubscriptionController::class, 'invoice'])->middleware('can:manage subscription')->whereNumber('invoice')->name('subscription.invoice');
    Route::post('/subscription/portal', [SubscriptionController::class, 'portal'])->middleware('can:manage subscription')->name('subscription.portal');
    Route::view('/settings', 'dashboard.settings')->name('settings');
    Route::patch('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::put('/settings/password', [SettingsController::class, 'password'])->name('settings.password');
    Route::post('/settings/avatar', [SettingsController::class, 'avatar'])->name('settings.avatar');
    Route::delete('/settings/avatar', [SettingsController::class, 'removeAvatar'])->name('settings.avatar.remove');
    Route::middleware('subscribed')->group(function () {
        Route::get('/marketplace', [MarketplaceController::class, 'index'])->middleware('can:browse marketplace')->name('marketplace')->block();
        Route::get('/marketplace/products/{product}', [MarketplaceController::class, 'show'])
            ->whereNumber('product')->middleware('can:browse marketplace')->name('marketplace.show')->block();
        Route::put('/marketplace/products/{product}/wishlist', [MarketplaceController::class, 'saveWishlist'])
            ->whereNumber('product')->middleware('can:browse marketplace')->name('marketplace.wishlist')->block();
        Route::prefix('my-list')->name('my-list')->middleware('can:browse marketplace')->controller(MyListController::class)->group(function () {
            Route::get('/', 'index');
            Route::put('/{product}', 'add')->whereNumber('product')->name('.add');
            Route::delete('/', 'remove')->name('.remove');
        });
        Route::get('/cart', [MarketplaceController::class, 'cart'])->middleware('can:place orders')->name('cart')->block();
        Route::delete('/cart', [MarketplaceController::class, 'removeCartItems'])->middleware('can:place orders')->name('cart.remove-items')->block();
        Route::post('/cart/{product}', [MarketplaceController::class, 'add'])->middleware('can:place orders')->name('cart.add')->block();
        Route::patch('/cart/{product}', [MarketplaceController::class, 'update'])->whereNumber('product')->middleware('can:place orders')->name('cart.update')->block();
        Route::post('/orders', [OrderController::class, 'store'])->middleware('can:place orders')->name('orders.store')->block();
        Route::prefix('orders/create')->name('buyer.orders.')->middleware(['can:place orders', 'can:browse marketplace', 'can:view dashboard'])
            ->controller(BuyerOrderComposerController::class)->group(function () {
                Route::get('/', 'create')->name('create');
                Route::get('/products', 'products')->name('products');
                Route::post('/quote', 'quote')->name('quote');
                Route::put('/draft', 'saveDraft')->name('draft');
                Route::get('/template', 'template')->name('template');
                Route::get('/reference', 'reference')->name('reference');
                Route::post('/import', 'import')->middleware('throttle:10,1')->name('import');
                Route::post('/', 'submit')->name('submit');
            });
        Route::patch('/orders/{order}', [OrderController::class, 'update'])->middleware('can:approve orders')->name('orders.update');
        Route::get('/orders/{order}/proforma', [\App\Http\Controllers\BuyerOrderDocumentController::class, 'proforma'])
            ->whereNumber('order')->middleware('can:view dashboard')->name('orders.proforma');
        Route::get('/team', [TeamController::class, 'index'])->middleware('can:manage team')->name('team');
        Route::post('/team', [TeamController::class, 'store'])->middleware('can:manage team')->name('team.store');
        Route::patch('/team/{member}', [TeamController::class, 'update'])->middleware('can:manage team')->name('team.update');
        Route::get('/roles', [RoleController::class, 'index'])->middleware('can:manage roles')->name('roles');
        Route::post('/roles', [RoleController::class, 'store'])->middleware('can:manage roles')->name('roles.store');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->middleware('can:manage roles')->name('roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->middleware('can:manage roles')->name('roles.destroy');
    });
});

// Keep old workspace bookmarks working while all generated workspace URLs use the selected locale.
Route::middleware(['auth', 'workspace'])->group(function () {
    Route::get('/subscription', fn () => to_route('subscription'))->name('workspace.legacy.subscription');
    Route::get('/settings', fn () => to_route('settings'))->name('workspace.legacy.settings');
    Route::get('/marketplace', fn () => to_route('marketplace'))->name('workspace.legacy.marketplace');
    Route::get('/cart', fn () => to_route('cart'))->name('workspace.legacy.cart');
    Route::get('/orders', fn () => to_route('orders'))->name('workspace.legacy.orders');
    Route::get('/orders/{order}', fn (\App\Models\Order $order) => to_route('orders.show', $order))->name('workspace.legacy.orders.show');
    Route::get('/team', fn () => to_route('team'))->name('workspace.legacy.team');
    Route::get('/roles', fn () => to_route('roles'))->name('workspace.legacy.roles');
});
