<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureBuyerRegistrationVerified;
use App\Http\Middleware\EnsureCatalogueAccess;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureSubscription;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\WorkspaceContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['workspace' => WorkspaceContext::class, 'subscribed' => EnsureSubscription::class, 'platform.admin' => EnsurePlatformAdmin::class, 'catalogue.access' => EnsureCatalogueAccess::class]);
        $middleware->appendToGroup('web', SetLocale::class);
        $middleware->appendToPriorityList(StartSession::class, SetLocale::class);
        $middleware->appendToGroup('web', [EnsureActiveUser::class, EnsureBuyerRegistrationVerified::class, EnsurePasswordChanged::class]);
        $middleware->redirectUsersTo(fn () => route('dashboard'));
        $middleware->validateCsrfTokens(except: ['stripe/webhook', 'whatsapp/webhook']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['package_code', 'otp']);

        // An expired CSRF token (419) should never strand the user on an error page.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            // Logout: finish the logout anyway and send them to the login page.
            if ($request->routeIs('logout')) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('success', 'You have been signed out.');
            }

            // Any other form: go back with the input kept so the user can just resubmit.
            return redirect()->back()
                ->withInput($request->except(['_token', 'password', 'password_confirmation', 'current_password', 'package_code', 'otp']))
                ->with('error', 'Your session expired, please try again.');
        });
    })->create();
