<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PublicLocaleRoutingTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_urls_redirect_permanently_to_the_default_locale_and_keep_queries(): void
    {
        $this->withSession(['locale' => 'ar'])->get('/')->assertMovedPermanently()->assertRedirect('/en');
        $this->get('/pricing?billing=yearly&tags%5B%5D=a%2Bb')
            ->assertMovedPermanently()->assertRedirect('/en/pricing?billing=yearly&tags%5B%5D=a%2Bb');
        $this->get('/reset-password/old-token?email=a%40example.test')
            ->assertMovedPermanently()->assertRedirect('/en/reset-password/old-token?email=a%40example.test');
        $this->get('/fr/pricing')->assertNotFound();
        $this->get('/ar/missing-page')->assertNotFound()->assertSee('الصفحة غير موجودة');
    }

    public function test_url_locale_overrides_preferences_and_controls_public_links(): void
    {
        $this->withSession(['locale' => 'en'])->get('/ar/travel-hospitality?operation=lounge')
            ->assertOk()->assertSee('lang="ar" dir="rtl"', false)->assertSessionHas('locale', 'ar')
            ->assertSee('/ar/travel-hospitality/inquiry')->assertSee('/ar/pricing');
        $this->get('/en/travel-hospitality')->assertOk()
            ->assertSee('lang="en" dir="ltr"', false)->assertSessionHas('locale', 'en');
        $this->post('/ar/contact', [])->assertMethodNotAllowed();
        $this->from('/ar/register')->post('/ar/register', [])->assertSessionHasErrors([
            'email' => 'حقل البريد الإلكتروني مطلوب.',
        ]);
    }

    public function test_language_switch_preserves_equivalent_route_query_and_fragment(): void
    {
        $this->post('/language/ar', ['return_to' => '/en/travel-hospitality?operation=lounge&tag%5B%5D=a%2Bb#lets-talk'])
            ->assertRedirect('/ar/travel-hospitality?operation=lounge&tag%5B%5D=a%2Bb#lets-talk');
        $this->post('/language/en', ['return_to' => '/ar/reset-password/token?email=a%40example.test'])
            ->assertRedirect('/en/reset-password/token?email=a%40example.test');
        $this->post('/language/en', ['return_to' => '/ar/missing-page'])->assertRedirect('/en');
        $this->post('/language/ar', ['return_to' => '/pricing?billing=yearly'])
            ->assertRedirect('/ar/pricing?billing=yearly');
    }

    public function test_market_pages_emit_canonical_alternates_and_localized_sitemaps(): void
    {
        $this->get('/ar/pricing?billing=yearly')->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/ar/pricing').'">', false)
            ->assertSee('hreflang="en" href="'.url('/en/pricing').'"', false)
            ->assertSee('hreflang="ar" href="'.url('/ar/pricing').'"', false)
            ->assertSee('hreflang="x-default" href="'.url('/en/pricing').'"', false)
            ->assertSee('property="og:locale" content="ar_SA"', false)
            ->assertSee(__('seo.descriptions.pricing'));
        $this->get('/en/login')->assertOk()->assertSee('content="noindex, follow"', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee('/sitemap-en.xml')->assertSee('/sitemap-ar.xml');
        $response = $this->get('/sitemap-ar.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>'.url('/ar/travel-hospitality').'</loc>', false)
            ->assertSee('hreflang="en" href="'.url('/en/travel-hospitality').'"', false)
            ->assertDontSee('/ar/login')->assertDontSee('/admin');
        $xml = new \DOMDocument;
        $this->assertTrue($xml->loadXML($response->getContent()));
    }

    public function test_password_reset_notification_uses_request_language_and_localized_link(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/ar/forgot-password', ['email' => $user->email])->assertSessionHas('success');

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $mail = $notification->toMail($user);

            return str_contains($mail->actionUrl, '/ar/reset-password/')
                && $mail->subject === __('Reset Password Notification', locale: 'ar');
        });
    }
}
