<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureBuyerRegistrationVerified;
use App\Http\Middleware\EnsureCatalogueAccess;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureSubscription;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\WorkspaceContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Session\Middleware\StartSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['workspace' => WorkspaceContext::class, 'subscribed' => EnsureSubscription::class, 'platform.admin' => EnsurePlatformAdmin::class, 'catalogue.access' => EnsureCatalogueAccess::class]);
        $middleware->appendToGroup('web', SetLocale::class);
        $middleware->appendToPriorityList(StartSession::class, SetLocale::class);
        $middleware->appendToGroup('web', [EnsureActiveUser::class, EnsureBuyerRegistrationVerified::class]);
        $middleware->redirectUsersTo(fn () => route('dashboard'));
        $middleware->validateCsrfTokens(except: ['stripe/webhook', 'whatsapp/webhook']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['package_code', 'otp']);
    })->create();
