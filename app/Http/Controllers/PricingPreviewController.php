<?php

namespace App\Http\Controllers;

use App\Services\HomepageContent;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PricingPreviewController extends Controller
{
    public function __invoke(Request $request, string $concept, HomepageContent $homepage): View
    {
        abort_unless(app()->environment('local', 'testing'), 404);

        $plans = collect(config('subscriptions.plans'))->sortBy('price');
        $features = $plans->pluck('features')->flatten()->reject(fn ($feature) => $feature === 'Everything in Starter')->unique();
        $goals = [
            'purchasing' => ['Purchasing and approvals', ['Shared product marketplace', 'Orders and approval workflow']],
            'team' => ['Team access', ['Team roles and permissions', 'Custom permission roles']],
            'reporting' => ['Spend reporting', ['Spend overview', 'Category spend breakdown', 'Monthly purchasing trends']],
        ];
        $groups = collect($goals)->map(fn ($goal) => [
            'name' => $goal[0],
            'features' => $features->intersect($goal[1]),
        ])->filter(fn ($group) => $group['features']->isNotEmpty());
        $remainingFeatures = $features->diff($groups->pluck('features')->flatten());
        if ($remainingFeatures->isNotEmpty()) {
            $groups->put('other', ['name' => 'Other workspace features', 'features' => $remainingFeatures]);
        }

        $goal = $request->query('goal');
        $plan = $request->query('plan');
        $goal = is_string($goal) && $groups->has($goal) ? $goal : $groups->keys()->first();
        $plan = is_string($plan) && $plans->has($plan) ? $plan : $plans->keys()->first();
        $yearly = $request->query('billing') === 'yearly';
        $user = $request->user();
        [$actionRoute, $actionLabel] = match (true) {
            !$user => ['register', 'Start free trial'],
            $user->canAccessPlatform(), $user->isVendorAccount() => ['dashboard', 'Your workspace'],
            (bool) $user->company_id => ['subscription', 'Manage subscription'],
            default => ['contact', 'Contact Us'],
        };

        return view('pricing-previews.page', $homepage->get() + [
            'concept' => $concept,
            'plans' => $plans,
            'groups' => $groups,
            'goal' => $goal,
            'plan' => $plan,
            'yearly' => $yearly,
            'actionUrl' => route($actionRoute),
            'actionLabel' => __($actionLabel),
        ]);
    }
}
