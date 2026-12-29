<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\OrderController as PlatformOrders;
use App\Http\Middleware\EnsureCatalogueAccess;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureSubscription;
use App\Http\Middleware\WorkspaceContext;
use App\Models\Order;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Routing\Router;

class AccountOrdersController extends Controller
{
    public function __invoke(Request $request, Pipeline $pipeline, ?Order $order = null)
    {
        $user = $request->user();
        [$middleware, $controller] = match (true) {
            $user->canAccessPlatform() && ! $user->usesBuyerOrders() => [
                [EnsurePlatformAdmin::class, Authorize::using('view-orders')],
                PlatformOrders::class,
            ],
            (bool) ($user->vendor ?? $user->vendorMembership) => [
                [EnsureCatalogueAccess::class],
                VendorOrdersController::class,
            ],
            default => [
                [WorkspaceContext::class, EnsureSubscription::class, Authorize::using('view dashboard')],
                OrderController::class,
            ],
        };

        return $pipeline->send($request)->through($middleware)->then(
            fn (Request $request) => Router::toResponse($request, app()->call(
                [app($controller), $order ? 'show' : 'index'],
                $order ? ['order' => $order] : []
            ))
        );
    }
}
