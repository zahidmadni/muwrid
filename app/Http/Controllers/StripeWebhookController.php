<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        abort_unless(config('subscriptions.webhook_secret'), 503);
        try {
            $event = Webhook::constructEvent($request->getContent(), $request->header('Stripe-Signature', ''), config('subscriptions.webhook_secret'));
        } catch (\UnexpectedValueException|SignatureVerificationException $e) {
            return response('Invalid signature', 400);
        }
        DB::transaction(function () use ($event) {
            if (DB::table('stripe_events')->where('id', $event->id)->exists()) {
                return;
            }
            if (in_array($event->type, ['customer.subscription.created', 'customer.subscription.updated', 'customer.subscription.deleted'])) {
                $sub = $event->data->object;
                $company = Company::where('stripe_customer_id', $sub->customer)->lockForUpdate()->first();
                if ($company && $event->created >= $company->stripe_event_created) {
                    $price = $sub->items->data[0]->price->id ?? null;
                    $plan = collect(config('subscriptions.plans'))->search(fn ($p) => ! empty($p['stripe_price']) && $p['stripe_price'] === $price);
                    if ($plan !== false) {
                        $company->update(['stripe_subscription_id' => $sub->id, 'subscription_status' => $event->type === 'customer.subscription.deleted' ? 'canceled' : $sub->status, 'subscription_ends_at' => isset($sub->current_period_end) ? Carbon::createFromTimestamp($sub->current_period_end, config('app.timezone')) : null, 'cancel_at_period_end' => $sub->cancel_at_period_end ?? false, 'plan' => $plan, 'stripe_event_created' => $event->created]);
                    }
                }
            }
            DB::table('stripe_events')->insertOrIgnore(['id' => $event->id, 'created_at' => now()]);
        });

        return response('OK');
    }
}
