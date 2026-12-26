<?php

namespace Tests\Feature;

use App\Mail\BuyerRegistrationCode;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Services\PlatformAccess;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminBuyerDirectoryTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/en/buyers';

    private function admin(): User
    {
        $user = User::factory()->create();
        app(PlatformAccess::class)->grant($user);

        return $user;
    }

    private function owner(string $email, string $name = 'Atlas Company'): User
    {
        return app(WorkspaceService::class)->create(['name' => 'Account Owner', 'company' => $name, 'email' => $email, 'password' => 'test-password']);
    }

    private function member(User $owner, array $fields = []): User
    {
        return $owner->company->users()->create($fields + [
            'name' => 'Buyer Account', 'email' => 'buyer@example.test', 'password' => 'test-password',
        ]);
    }

    public function test_listing_filters_sorts_counts_and_uses_delivered_spend_only(): void
    {
        $owner = $this->owner('owner@example.test');
        $buyer = $this->member($owner, ['mobile' => '+96650000123']);
        $pending = $this->member($owner, ['email' => 'pending@example.test']);
        $pending->forceFill(['registration_verification_required' => true])->save();
        $inactive = $this->owner('inactive@example.test', 'Other Company');
        $inactive->forceFill(['is_active' => false])->save();
        foreach (['delivered' => 11500, 'cancelled' => 20000, 'refunded' => 25000, 'pending' => 30000] as $status => $total) {
            $owner->company->orders()->create([
                'user_id' => $buyer->id, 'number' => 'ORDER-'.$status, 'status' => $status,
                'department' => 'Purchasing', 'delivery_address' => 'Riyadh', 'subtotal' => $total, 'tax' => 0, 'total' => $total,
            ]);
        }

        $this->actingAs($buyer)->getJson(self::URL)->assertForbidden();
        $this->actingAs($this->admin())->get(self::URL)->assertOk()->assertViewIs('admin.users.buyer-directory')
            ->assertViewHas('config', fn ($config) => $config['createUrl'] === route('admin.buyers.create'));
        $this->getJson(self::URL.'?sort=spend&direction=desc')->assertOk()
            ->assertJsonPath('counts', ['total' => 4, 'companies' => 2, 'active' => 2, 'pending' => 1, 'inactive' => 1])
            ->assertJsonPath('buyers.data.0.id', $buyer->id)->assertJsonPath('buyers.data.0.spend', 11500)
            ->assertJsonPath('buyers.data.0.orders', 4)->assertJsonPath('buyers.data.0.canDelete', false);
        $this->getJson(self::URL.'?q=50000123')->assertOk()->assertJsonPath('buyers.total', 1);
        $this->getJson(self::URL.'?q=Atlas&status=pending&company_id='.$owner->company_id)->assertOk()
            ->assertJsonPath('buyers.total', 1)->assertJsonPath('buyers.data.0.id', $pending->id);
        $this->getJson(self::URL.'?from=2026-12-15&to=2026-12-14')->assertUnprocessable();
        $this->getJson(self::URL.'?sort=password')->assertUnprocessable();
    }

    public function test_directory_actions_preserve_history_and_use_existing_verification_rules(): void
    {
        Mail::fake();
        $owner = $this->owner('owner@example.test');
        $buyer = $this->member($owner);
        $buyer->forceFill(['registration_verification_required' => true])->save();
        $this->actingAs($this->admin());
        $this->putJson(self::URL.'/'.$buyer->id.'/details', ['name' => 'Updated Buyer', 'email' => $buyer->email])
            ->assertOk()->assertExactJson(['message' => 'Buyer updated.']);
        $this->assertSame('Updated Buyer', $buyer->fresh()->name);
        $this->patchJson(self::URL.'/status', ['ids' => [$buyer->id, $owner->id], 'active' => false])->assertNoContent();
        $this->assertFalse($buyer->fresh()->is_active);
        $this->assertFalse($owner->fresh()->is_active);
        $this->postJson(self::URL.'/'.$buyer->id.'/resend-verification')->assertUnprocessable();
        $this->patchJson(self::URL.'/status', ['ids' => [$buyer->id], 'active' => true])->assertNoContent();
        $this->postJson(self::URL.'/'.$buyer->id.'/resend-verification')->assertNoContent();
        Mail::assertSent(BuyerRegistrationCode::class, fn ($mail) => $mail->hasTo($buyer->email));
        $this->postJson(self::URL.'/'.$buyer->id.'/resend-verification')->assertStatus(429);

        $csv = $this->postJson(self::URL.'/export', ['ids' => [$buyer->id]])->assertOk()->assertDownload('mawrid-buyers.csv')->streamedContent();
        $this->assertStringContainsString('Updated Buyer', $csv);
        $this->assertStringNotContainsString('Account Owner', $csv);
        $this->deleteJson(self::URL.'/selection', ['ids' => [$buyer->id, $owner->id]])->assertUnprocessable();
        $this->assertNotNull($buyer->fresh());
        $this->deleteJson(self::URL.'/selection', ['ids' => [$buyer->id]])->assertNoContent();
        $this->assertNull($buyer->fresh());
    }
    public function test_vendor_listing_uses_real_catalog_counts_and_preserves_portal_account_setup(): void
    {
        $account = User::factory()->create(['name' => 'Supplier Contact', 'email' => 'vendor@example.test']);
        $vendor = new Vendor(['name_en' => 'Supply Partner', 'name_ar' => 'شريك التوريد', 'mobile' => '+966501112233']);
        $vendor->account()->associate($account)->save();
        $pendingAccount = User::factory()->create();
        $pending = new Vendor(['name_en' => 'Pending Supplier', 'name_ar' => 'مورد قيد الإعداد', 'mobile' => '+966501112244']);
        $pending->account()->associate($pendingAccount);
        $pending->portal_setup_pending = true;
        $pending->save();
        Product::create([
            'vendor_id' => $vendor->id, 'name' => 'Product', 'sku' => 'SUP-001', 'category' => 'Office',
            'price' => 1000, 'unit' => 'piece', 'illustration' => 'box', 'color' => '#E6F2EC', 'description' => 'Product',
        ]);

        $url = '/en/vendors';
        $this->actingAs($account)->getJson($url)->assertForbidden();
        $this->actingAs($this->admin())->get($url)->assertOk()->assertSee('admin-buyer-directory')
            ->assertViewHas('config', fn ($config) => $config['createUrl'] === route('admin.vendors.create'));
        $this->get(route('admin.vendors.create'))->assertOk()->assertViewIs('admin.vendors.create');
        $this->getJson($url.'?sort=orders&direction=desc')->assertOk()
            ->assertJsonPath('counts.total', 2)->assertJsonPath('counts.pending', 1)
            ->assertJsonPath('buyers.data.0.id', $vendor->id)->assertJsonPath('buyers.data.0.orders', 1)
            ->assertJsonPath('buyers.data.0.edit', route('admin.vendors.edit', $vendor));
        $this->getJson('/ar/vendors?q=501112244&status=pending')->assertOk()
            ->assertJsonPath('buyers.total', 1)->assertJsonPath('buyers.data.0.name', 'مورد قيد الإعداد');
        $this->patchJson($url.'/status', ['ids' => [$vendor->id, $pending->id], 'status' => 'suspended'])->assertNoContent();
        $this->assertTrue($account->fresh()->is_active);
        $this->assertTrue($pending->fresh()->portal_setup_pending);
        $this->getJson($url.'?status=suspended')->assertOk()->assertJsonPath('counts.suspended', 2)
            ->assertJsonPath('buyers.data.0.access', 'disabled');
        $file = $this->postJson($url.'/export', ['ids' => [$vendor->id]])->assertOk()
            ->assertDownload('mawrid-vendors.csv')->streamedContent();
        $this->assertStringContainsString('Supply Partner', $file);
        $this->assertStringNotContainsString('Pending Supplier', $file);
    }

}
