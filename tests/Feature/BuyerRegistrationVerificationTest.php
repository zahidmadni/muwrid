<?php

namespace Tests\Feature;

use App\Mail\BuyerRegistrationCode;
use App\Models\BuyerRegistrationVerification;
use App\Models\User;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BuyerRegistrationVerificationTest extends TestCase
{
    private const URL = '/en/verify-registration';

    use RefreshDatabase;

    private function pendingBuyer(): User
    {
        $this->post('/en/register', [
            'name' => 'Procurement Owner', 'company' => 'New Procurement Workspace', 'email' => 'owner-otp@example.test',
            'password' => 'SecurePass123', 'password_confirmation' => 'SecurePass123', 'terms' => '1',
        ])->assertRedirect(self::URL);

        return User::where('email', 'owner-otp@example.test')->sole();
    }

    private function codeInLastEmail(): string
    {
        $email = Mail::sent(BuyerRegistrationCode::class)->last();
        $this->assertNotNull($email);
        $this->assertSame(1, preg_match('/>\s*([0-9]{6})\s*<\//', $email->render(), $matches));

        return $matches[1];
    }

    public function test_staging_delivers_the_code_by_email_without_exposing_it_in_http(): void
    {
        app()->instance('env', 'staging');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        config(['mail.default' => 'smtp']);
        Mail::fake();
        $user = $this->pendingBuyer();
        $code = $this->codeInLastEmail();

        $this->get(self::URL)->assertOk()->assertDontSee('localCode')->assertDontSee($code)->assertHeader('Cache-Control', 'no-store, private');
        $this->assertNull(BuyerRegistrationVerification::findOrFail($user->id)->local_code);
        $this->post('/logout')->assertRedirect('/en/login');
        $this->post('/en/login', ['email' => $user->email, 'password' => 'SecurePass123'])->assertRedirect(self::URL);
        $this->postJson(self::URL, ['otp' => $code])->assertOk();
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_production_does_not_send_verification_codes_to_a_logging_mail_transport(): void
    {
        app()->instance('env', 'production');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        config(['mail.default' => 'failover']);
        Mail::fake();

        $this->pendingBuyer();
        $this->get(self::URL)->assertOk()->assertSee('We couldn’t send a code.')->assertDontSee('localCode');
        $this->postJson(self::URL.'/resend')->assertServiceUnavailable()->assertJsonMissingPath('state.localCode');
        Mail::assertNothingSent();
    }

    public function test_expiry_cooldown_hourly_resend_and_attempt_limits_are_enforced(): void
    {
        Mail::fake();
        $this->freezeTime();
        $user = $this->pendingBuyer();
        $firstCode = $this->codeInLastEmail();
        $wrongCode = $firstCode === '000000' ? '000001' : '000000';

        $this->postJson(self::URL.'/resend')->assertTooManyRequests()->assertJsonPath('state.resendIn', 60);
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson(self::URL, ['otp' => $wrongCode])->assertUnprocessable();
        }
        $this->postJson(self::URL, ['otp' => $firstCode])->assertUnprocessable()->assertJsonPath('state.locked', true);
        $this->assertNull($user->fresh()->email_verified_at);

        $this->travel(10)->minutes();
        $this->postJson(self::URL, ['otp' => $firstCode])->assertUnprocessable()->assertJsonPath('state.expiresIn', 0);

        for ($sent = 0; $sent < 4; $sent++) {
            $this->postJson(self::URL.'/resend')->assertOk()->assertJsonPath('state.locked', false);
            $this->travel(61)->seconds();
        }
        $this->postJson(self::URL.'/resend')->assertTooManyRequests();
        Mail::assertSentCount(5);

        $secondCode = $this->codeInLastEmail();
        $wrongCode = $secondCode === '000000' ? '000001' : '000000';
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson(self::URL, ['otp' => $wrongCode])->assertUnprocessable();
        }
        $this->postJson(self::URL, ['otp' => $secondCode])->assertUnprocessable()
            ->assertJsonPath('message', __('buyer-verification.hourly_attempts_exhausted'));
        $this->travel(60)->minutes();
        $this->postJson(self::URL.'/resend')->assertOk();
        $this->postJson(self::URL, ['otp' => $this->codeInLastEmail()])->assertOk();
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_existing_workspace_users_do_not_enter_the_registration_flow(): void
    {
        $user = app(WorkspaceService::class)->create([
            'name' => 'Existing Owner', 'company' => 'Established Workspace', 'email' => 'existing-otp@example.test', 'password' => 'SecurePass123',
        ]);
        $this->actingAs($user)->get(self::URL)->assertRedirect('/en/dashboard');
        $this->get('/en/dashboard')->assertOk();
    }
}
