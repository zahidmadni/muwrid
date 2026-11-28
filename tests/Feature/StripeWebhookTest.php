<?php

namespace Tests\Feature;

use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class StripeWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function payload(string $id = 'evt_1', string $status = 'active', int $created = 0, string $type = 'customer.subscription.updated'): array
    {
        return ['id' => $id, 'object' => 'event', 'created' => $created ?: time(), 'type' => $type, 'data' => ['object' => ['id' => 'sub_test', 'object' => 'subscription', 'customer' => 'cus_test', 'status' => $status, 'current_period_end' => time() + 86400 * 30, 'cancel_at_period_end' => false, 'items' => ['data' => [['price' => ['id' => 'price_growth']]]]]]];
    }

    private function send(array $payload, bool $valid = true)
    {
        $body = json_encode($payload);
        $time = time();
        $signature = hash_hmac('sha256', $time.'.'.$body, $valid ? 'whsec_test' : 'wrong');

        return $this->call('POST', '/stripe/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => "t=$time,v1=$signature"], $body);
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['subscriptions.webhook_secret' => 'whsec_test', 'subscriptions.plans.growth.stripe_price' => 'price_growth']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_signed_subscription_event_updates_access_and_duplicate_or_stale_events_are_safe(): void
    {
        $owner = app(WorkspaceService::class)->create(['name' => 'Owner', 'company' => 'Test', 'email' => 'owner@example.test', 'password' => 'SecurePass123']);
        $company = $owner->company;
        $company->update(['trial_ends_at' => now()->subDay(), 'stripe_customer_id' => 'cus_test']);
        $this->send($this->payload(created: time()))->assertOk();
        $this->assertTrue($company->fresh()->hasAccess());
        $this->send($this->payload(status: 'canceled'))->assertOk();
        $this->assertSame('active', $company->fresh()->subscription_status);
        $this->send($this->payload('evt_stale', 'canceled', time() - 60))->assertOk();
        $this->assertSame('active', $company->fresh()->subscription_status);
        $this->send($this->payload('evt_end', 'canceled', time() + 1, 'customer.subscription.deleted'))->assertOk();
        $this->assertFalse($company->fresh()->hasAccess());
    }

    public function test_forged_signature_is_rejected_and_not_recorded(): void
    {
        $this->send($this->payload(), false)->assertStatus(400);
        $this->assertDatabaseCount('stripe_events', 0);
    }

    public function test_webhook_requires_configuration(): void
    {
        config(['subscriptions.webhook_secret' => null]);
        $this->send($this->payload())->assertStatus(503);
    }
}
