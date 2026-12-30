<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\SubscriptionPackageCode;
use App\Models\AdminAction;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\PricingPlan;
use App\Models\SubscriptionPackageChallenge;
use App\Models\User;
use App\Services\Wallet;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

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

        return view('admin.subscriptions.index', ['companies' => $query->paginate(15)->withQueryString(), 'plans' => PricingPlan::packages()]);
    }

    public function edit(Request $request, Company $company)
    {
        return view('admin.subscriptions.edit', [
            'company' => $company,
            'plans' => PricingPlan::packages(),
            'packageChallenge' => $request->user()->canAny(['subscriptions.renew', 'subscriptions.change-plan'])
                ? SubscriptionPackageChallenge::forWorkspace($request->user(), $company)->first()
                : null,
            'subscriptionHistory' => AdminAction::subscriptionHistory($company)->limit(10)->get(),
            'invoices' => Invoice::where('company_id', $company->id)->latest('sequence')->paginate(10, pageName: 'invoices'),
            'walletEntries' => $company->walletEntries()->with('payment:id,plan', 'user:id,name')->latest('id')->limit(10)->get(),
        ]);
    }

    public function invoice(Company $company, Invoice $invoice)
    {
        abort_unless($invoice->company_id === $company->id, 404);

        return $invoice->document();
    }

    public function wallet(Request $request, Company $company, Wallet $wallet)
    {
        $data = $request->validateWithBag('wallet', [
            'wallet_reference' => ['required', 'uuid'],
            'wallet_direction' => ['required', Rule::in(['add', 'remove'])],
            'wallet_amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:1000000'],
            'wallet_note' => ['required', 'string', 'min:3', 'max:255'],
        ], [], ['wallet_amount' => __('payments.amount'), 'wallet_note' => __('payments.wallet_note')]);
        $amount = (int) round($data['wallet_amount'] * 100) * ($data['wallet_direction'] === 'add' ? 1 : -1);
        $entry = DB::transaction(function () use ($wallet, $company, $amount, $data, $request) {
            $entry = $wallet->change($company->id, $amount, $data['wallet_reference'], $request->user()->id, $data['wallet_note']);
            if ($entry?->wasRecentlyCreated) {
                AdminAction::record($amount > 0 ? 'wallet.added' : 'wallet.removed', $company, 'Changed the wallet balance of '.$company->name.'.',
                    ['amount' => $amount / 100, 'balance' => $entry->balance_after / 100, 'reason' => $data['wallet_note']]);
            }

            return $entry;
        });
        if (! $entry) {
            throw ValidationException::withMessages(['wallet_amount' => __('payments.wallet_remove_too_much')])->errorBag('wallet');
        }

        return back()->with('success', __('payments.wallet_saved'));
    }

    public function history(Request $request, Company $company)
    {
        $buyer = $request->user()->can('admin.users') && $request->filled('buyer')
            ? $company->users()->find($request->integer('buyer'), ['id'])
            : null;

        return view('admin.subscriptions.history-page', [
            'company' => $company,
            'backUrl' => $buyer ? route('admin.buyers.show', $buyer).'#buyer-plan' : route('admin.subscriptions.edit', $company),
            'subscriptionHistory' => AdminAction::subscriptionHistory($company)->paginate(20)
                ->appends($buyer ? ['buyer' => $buyer->id] : []),
        ]);
    }

    public function update(Request $request, Company $company)
    {
        $data = $request->validate(['name' => 'required|string|max:150', 'plan' => ['required', Rule::in(array_keys(PricingPlan::packages()))], 'trial_ends_at' => 'required|date', 'access_granted_until' => 'nullable|date|after:now', 'is_suspended' => 'required|boolean', 'reason' => 'required|string|min:5|max:500']);
        DB::transaction(function () use ($company, $data) {
            $locked = Company::whereKey($company->id)->lockForUpdate()->firstOrFail();
            if ($data['plan'] !== $locked->plan) {
                $this->ensureLocalPackage($locked, 'plan');
                throw ValidationException::withMessages(['plan' => __('subscriptions.use_package_verification')]);
            }

            $before = $locked->only(['name', 'plan', 'trial_ends_at', 'access_granted_until', 'is_suspended']);
            $locked->update(collect($data)->except('reason')->all());
            AdminAction::record('subscription.updated', $locked, 'Updated subscription access for '.$locked->name.'.', ['before' => $before, 'after' => $locked->only(array_keys($before)), 'reason' => $data['reason']]);
        });

        return back()->with('success', __('Workspace subscription settings updated.'));
    }

    private function renewalDate(Company $company, string $date): CarbonImmutable
    {
        $until = CarbonImmutable::createFromFormat('!Y-m-d', $date)->setTime(23, 59, 59);
        if ($company->is_suspended) {
            throw ValidationException::withMessages(['renew_until' => __('subscriptions.restore_before_renewing')]);
        }

        $currentEndDates = collect([
            now(),
            $company->access_granted_until,
            $company->onTrial() ? $company->trial_ends_at : null,
            in_array($company->subscription_status, ['active', 'trialing'], true) ? $company->subscription_ends_at : null,
        ])->filter();
        if ($currentEndDates->contains(fn ($end) => $end >= $until)) {
            throw ValidationException::withMessages(['renew_until' => __('subscriptions.later_renewal_date')]);
        }

        return $until;
    }

    public function sendPackageCode(Request $request, Company $company)
    {
        $data = $request->validate([
            'package' => ['nullable', Rule::in(array_keys(PricingPlan::packages()))],
            'renew_until' => ['nullable', 'date_format:Y-m-d'],
            'package_reason' => ['required', 'string', 'min:5', 'max:500'],
            'start_fresh' => ['sometimes', 'boolean'],
        ]);
        $actor = $request->user();
        $code = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $nonce = Str::random(32);
        $issued = DB::transaction(function () use ($company, $data, $actor, $code, $nonce) {
            $locked = Company::lockForUpdate()->findOrFail($company->id);
            $package = $data['package'] ?? $locked->plan;
            $renewUntil = $data['renew_until'] ?? null;
            if ($package === $locked->plan && !$renewUntil) {
                throw ValidationException::withMessages(['package_reason' => __('subscriptions.choose_subscription_change')]);
            }
            $this->verifiedChanges($actor, $locked, $package, $renewUntil);

            $existing = SubscriptionPackageChallenge::forWorkspace($actor, $locked)->first();
            if (empty($data['start_fresh']) && $existing && $existing->email === $actor->email && $existing->expires_at->isFuture()) {
                if ($existing->original_plan === $locked->plan && $existing->package === $package
                    && $existing->renew_until === $renewUntil && $existing->reason === $data['package_reason']) {
                    return false;
                }

                throw ValidationException::withMessages(['package' => __('subscriptions.package_code_still_active')]);
            }

            SubscriptionPackageChallenge::updateOrCreate(['user_id' => $actor->id, 'company_id' => $locked->id], [
                'email' => $actor->email, 'original_plan' => $locked->plan, 'package' => $package, 'renew_until' => $renewUntil, 'reason' => $data['package_reason'],
                'nonce' => $nonce, 'digest' => $this->codeDigest($code, $nonce),
                'encrypted_code' => $code, 'otp_code' => app()->isLocal() ? $code : null, 'expires_at' => now()->addMinutes(5), 'attempts' => 0,
            ]);

            return true;
        });

        if (!$issued) {
            return back()->with('open_subscription_package', true);
        }

        try {
            Mail::to($actor->email)->send(new SubscriptionPackageCode($code, $company->name));
        } catch (TransportExceptionInterface $exception) {
            SubscriptionPackageChallenge::forWorkspace($actor, $company)->where('nonce', $nonce)->delete();
            report($exception);
            throw ValidationException::withMessages(['package' => __('subscriptions.package_code_delivery_failed')]);
        }

        $message = app()->isLocal() && config('mail.default') === 'log'
            ? __('subscriptions.package_code_logged')
            : __('subscriptions.package_code_sent');

        return back()->with('open_subscription_package', true)->with('success', $message);
    }

    public function changePlan(Request $request, Company $company)
    {
        $data = $request->validate(['package_code' => ['required', 'digits:4']]);
        $actor = $request->user();
        $error = DB::transaction(function () use ($company, $actor, $data) {
            $locked = Company::lockForUpdate()->findOrFail($company->id);
            $challenge = SubscriptionPackageChallenge::forWorkspace($actor, $locked)->first();

            if (! $challenge || $challenge->email !== $actor->email || ! $challenge->expires_at->isFuture()) {
                return 'subscriptions.package_code_expired';
            }

            if (! hash_equals($challenge->digest, $this->codeDigest($data['package_code'], $challenge->nonce))) {
                $challenge->increment('attempts');
                if ($challenge->attempts >= 5) {
                    $challenge->update(['expires_at' => now(), 'encrypted_code' => null, 'otp_code' => null]);
                    return 'subscriptions.package_code_expired';
                }

                return 'subscriptions.package_code_wrong';
            }

            if ($locked->plan !== $challenge->original_plan) {
                $challenge->delete();
                return 'subscriptions.package_changed_since_code';
            }

            $changes = $this->verifiedChanges($actor, $locked, $challenge->package, $challenge->renew_until);
            $before = $locked->only(array_keys($changes));
            $locked->update($changes);
            $action = count($changes) === 2 ? 'subscription.updated'
                : (isset($changes['plan']) ? 'subscription.plan_changed' : 'subscription.renewed');
            AdminAction::record($action, $locked, 'Updated subscription after verification.', [
                'before' => $before, 'after' => $locked->only(array_keys($changes)), 'reason' => $challenge->reason,
            ]);
            $challenge->delete();

            return null;
        });

        if ($error) {
            throw ValidationException::withMessages(['package_code' => __($error)]);
        }

        return back()->with('success', __('subscriptions.subscription_changed'));
    }

    private function verifiedChanges(User $actor, Company $company, string $package, ?string $renewUntil): array
    {
        $changes = [];
        if ($package !== $company->plan) {
            abort_unless($actor->can('subscriptions.change-plan'), 403);
            $this->ensureLocalPackage($company, 'package');
            $changes['plan'] = $package;
        }
        if ($renewUntil) {
            abort_unless($actor->can('subscriptions.renew'), 403);
            $changes['access_granted_until'] = $this->renewalDate($company, $renewUntil);
        }

        return $changes;
    }

    private function ensureLocalPackage(Company $company, string $field): void
    {
        if ($company->stripe_subscription_id) {
            throw ValidationException::withMessages([$field => __('Change a Stripe-connected plan through the billing portal so billing stays in sync.')]);
        }
    }

    private function codeDigest(string $code, string $nonce): string
    {
        return hash_hmac('sha256', $nonce.':'.$code, config('app.key'));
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
