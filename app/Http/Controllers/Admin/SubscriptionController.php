<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        $query = Company::withCount('users')->latest();
        if ($request->filled('q')) {
            $query->where('name', 'like', '%'.$request->string('q').'%');
        }
        if ($request->filled('plan')) {
            $query->where('plan', $request->string('plan'));
        }
        if ($request->query('suspended') === '1') {
            $query->where('is_suspended', true);
        }

        return view('admin.subscriptions.index', ['companies' => $query->paginate(15)->withQueryString(), 'plans' => config('subscriptions.plans')]);
    }

    public function edit(Company $company)
    {
        return view('admin.subscriptions.edit', ['company' => $company, 'plans' => config('subscriptions.plans')]);
    }

    public function update(Request $request, Company $company)
    {
        $data = $request->validate(['name' => 'required|string|max:150', 'plan' => ['required', Rule::in(array_keys(config('subscriptions.plans')))], 'trial_ends_at' => 'required|date', 'access_granted_until' => 'nullable|date|after:now', 'is_suspended' => 'required|boolean', 'reason' => 'required|string|min:5|max:500']);
        DB::transaction(function () use ($company, $data) {
            $locked = Company::whereKey($company->id)->lockForUpdate()->firstOrFail();
            if ($locked->stripe_subscription_id && $data['plan'] !== $locked->plan) {
                throw ValidationException::withMessages(['plan' => __('Change a Stripe-connected plan through the billing portal so billing stays in sync.')]);
            }
            $before = $locked->only(['name', 'plan', 'trial_ends_at', 'access_granted_until', 'is_suspended']);
            $locked->update(collect($data)->except('reason')->all());
            AdminAction::record('subscription.updated', $locked, 'Updated subscription access for '.$locked->name.'.', ['before' => $before, 'after' => $locked->only(array_keys($before)), 'reason' => $data['reason']]);
        });

        return back()->with('success', __('Workspace subscription settings updated.'));
    }

    public function portal(Company $company)
    {
        if (! config('subscriptions.secret') || ! $company->stripe_customer_id) {
            return back()->with('error', __('This workspace does not have a configured billing account.'));
        }
        try {
            $portal = (new StripeClient(config('subscriptions.secret')))->billingPortal->sessions->create(['customer' => $company->stripe_customer_id, 'return_url' => route('admin.subscriptions.edit', $company)]);
            AdminAction::record('subscription.portal_opened', $company, 'Opened billing management for '.$company->name.'.');

            return redirect()->away($portal->url);
        } catch (ApiErrorException $exception) {
            report($exception);

            return back()->with('error', __('The billing portal is temporarily unavailable.'));
        }
    }
}
