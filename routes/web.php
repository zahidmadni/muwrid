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
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PricingPreviewController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TeamController;
use App\Http\Middleware\LegacyPublicUrl;
use Illuminate\Support\Facades\Route;

Route::post('/language/{locale}', LanguageController::class)->name('language.switch');
Route::prefix('{siteLocale}')->where(['siteLocale' => implode('|', config('localization.supported'))])
    ->group(function () {
        require __DIR__.'/public.php';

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
Route::get('/dashboard', fn () => to_route('dashboard'));
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::prefix('{siteLocale}')->where(['siteLocale' => implode('|', config('localization.supported'))])
    ->middleware(['auth', 'workspace'])->group(function () {
    Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscription');
    Route::post('/subscription/checkout', [SubscriptionController::class, 'checkout'])->middleware(['can:manage subscription', 'throttle:5,1'])->name('subscription.checkout');
    Route::post('/subscription/portal', [SubscriptionController::class, 'portal'])->middleware('can:manage subscription')->name('subscription.portal');
    Route::view('/settings', 'dashboard.settings')->name('settings');
    Route::patch('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::put('/settings/password', [SettingsController::class, 'password'])->name('settings.password');
    Route::middleware('subscribed')->group(function () {
        Route::get('/marketplace', [MarketplaceController::class, 'index'])->middleware('can:browse marketplace')->name('marketplace')->block();
        Route::get('/marketplace/products/{product}', [MarketplaceController::class, 'show'])
            ->whereNumber('product')->middleware('can:browse marketplace')->name('marketplace.show')->block();
        Route::put('/marketplace/products/{product}/wishlist', [MarketplaceController::class, 'saveWishlist'])
            ->whereNumber('product')->middleware('can:browse marketplace')->name('marketplace.wishlist')->block();
        Route::get('/cart', [MarketplaceController::class, 'cart'])->middleware('can:place orders')->name('cart')->block();
        Route::delete('/cart', [MarketplaceController::class, 'removeCartItems'])->middleware('can:place orders')->name('cart.remove-items')->block();
        Route::post('/cart/{product}', [MarketplaceController::class, 'add'])->middleware('can:place orders')->name('cart.add')->block();
        Route::patch('/cart/{product}', [MarketplaceController::class, 'update'])->whereNumber('product')->middleware('can:place orders')->name('cart.update')->block();
        Route::get('/orders', [OrderController::class, 'index'])->middleware('can:view dashboard')->name('orders');
        Route::post('/orders', [OrderController::class, 'store'])->middleware('can:place orders')->name('orders.store')->block();
        Route::prefix('orders/create')->name('buyer.orders.')->middleware(['can:place orders', 'can:browse marketplace', 'can:view dashboard'])
            ->controller(BuyerOrderComposerController::class)->group(function () {
                Route::get('/', 'create')->name('create');
                Route::get('/products', 'products')->name('products');
                Route::post('/quote', 'quote')->name('quote');
                Route::put('/draft', 'saveDraft')->name('draft');
                Route::get('/template', 'template')->name('template');
                Route::post('/import', 'import')->middleware('throttle:10,1')->name('import');
                Route::post('/', 'submit')->name('submit');
            });
        Route::get('/orders/{order}', [OrderController::class, 'show'])->middleware('can:view dashboard')->name('orders.show');
        Route::patch('/orders/{order}', [OrderController::class, 'update'])->middleware('can:approve orders')->name('orders.update');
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
