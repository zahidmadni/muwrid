<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\DashboardController as PlatformDashboardController;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureSubscription;
use App\Http\Middleware\WorkspaceContext;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Routing\Router;

class AccountDashboardController extends Controller
{
    public function __invoke(Request $request, Pipeline $pipeline, PlatformDashboardController $platform, DashboardController $workspace)
    {
        if ($request->user()->canAccessPlatform()) {
            return $pipeline->send($request)->through([EnsurePlatformAdmin::class])->then(fn (Request $request) => Router::toResponse($request, $platform($request)));
        }

        return $pipeline->send($request)->through([
            WorkspaceContext::class,
            EnsureSubscription::class,
            Authorize::using('view dashboard'),
        ])->then(fn (Request $request) => Router::toResponse($request, $workspace($request)));
    }
}
