<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\PlatformAccess;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        setPermissionsTeamId(null);
    }

    private function owner(): User
    {
        return app(WorkspaceService::class)->create(['name' => 'محمد أحمد', 'company' => 'شركة الاختبار', 'email' => 'owner@example.test', 'password' => 'SecurePass123']);
    }

    public function test_english_is_default_and_arabic_switch_is_visible(): void
    {
        $this->get('/en')->assertOk()->assertSee('lang="en" dir="ltr"', false)->assertSee('العربية')->assertSee('/language/ar')->assertDontSee('css/rtl.css');
    }

    public function test_switch_persists_locale_and_returns_to_current_page_with_filters(): void
    {
        $this->post('/language/ar', ['return_to' => '/marketplace?q=paper&category=Technology&page=2'])->assertRedirect('/marketplace?q=paper&category=Technology&page=2')->assertSessionHas('locale', 'ar')->assertCookie('locale', 'ar');
        $this->get('/ar')->assertOk()->assertSee('lang="ar" dir="rtl"', false)->assertSee('صنع سعودي بافتخار')->assertSee('English')->assertSee('css/rtl.css');
        $this->get('/ar/login')->assertOk()->assertSee('البريد الإلكتروني')->assertSee('تسجيل الدخول');
        $this->post('/language/en', ['return_to' => '/login'])->assertRedirect('/en/login')->assertSessionHas('locale', 'en')->assertCookie('locale', 'en');
        $this->get('/en/login')->assertSee('lang="en" dir="ltr"', false)->assertSee('Email address')->assertDontSee('css/rtl.css');
    }

    public function test_cookie_preserves_arabic_without_an_existing_session(): void
    {
        $this->withCookie('locale', 'ar')->get('/ar/dashboard')->assertRedirect('/ar/login');
    }

    public function test_unsupported_locale_and_external_redirects_are_rejected(): void
    {
        $this->withSession(['locale' => 'en'])->post('/language/fr', ['return_to' => '/'])->assertNotFound()->assertSessionHas('locale', 'en');
        foreach (['https://example.com', '//example.com', '/%2fexample.com', '/\\example.com', '/bad%0d%0aLocation:evil'] as $target) {
            $this->post('/language/ar', ['return_to' => $target])->assertRedirect('/ar');
        }
        $this->withSession(['locale' => 'invalid'])->get('/en')->assertSee('lang="en" dir="ltr"', false);
    }

    public function test_validation_and_login_errors_are_arabic(): void
    {
        $response = $this->withSession(['locale' => 'ar'])->post('/register', [])->assertSessionHasErrors(['name', 'company', 'email', 'password', 'terms']);
        $this->assertSame('حقل البريد الإلكتروني مطلوب.', session('errors')->first('email'));
        $this->get('/ar/register')->assertSee('يرجى مراجعة بياناتك.')->assertSee('حقل البريد الإلكتروني مطلوب.');
        $this->post('/login', ['email' => 'missing@example.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertSame('بيانات الدخول لا تطابق سجلاتنا.', session('errors')->first('email'));
    }

    public function test_arabic_registration_preserves_locale_and_english_role_identifiers(): void
    {
        app()->instance('env', 'local');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        \Illuminate\Support\Facades\Mail::fake();
        $this->withSession(['locale' => 'ar'])->post('/register', ['name' => 'محمد أحمد', 'company' => 'شركة الاختبار', 'email' => 'new@example.test', 'password' => 'SecurePass123', 'password_confirmation' => 'SecurePass123', 'terms' => '1'])->assertRedirect('/ar/verify-registration')->assertSessionHas('locale', 'ar');
        $this->get('/ar/verify-registration')->assertOk()->assertSee('تحقق من بريد العمل الإلكتروني')->assertSee('dir="rtl"', false);
        $code = \App\Models\BuyerRegistrationVerification::findOrFail(auth()->id())->local_code;
        $this->post('/ar/verify-registration', ['otp' => $code])->assertRedirect('/ar/dashboard');
        $this->get('/ar/dashboard')->assertOk()->assertSee('نظرة عامة')->assertSee('محمد أحمد')->assertSee('شركة الاختبار')->assertSee('مرحبًا بك في مورد')->assertSee('buyer-sidebar');
        setPermissionsTeamId(auth()->user()->company_id);
        $this->assertTrue(auth()->user()->hasRole('Buyer'));
        setPermissionsTeamId(null);
        $this->assertDatabaseMissing('roles', ['name' => 'مالك']);
    }

    public function test_public_auth_and_customer_pages_render_in_arabic(): void
    {
        $this->withSession(['locale' => 'ar']);
        foreach (['/ar', '/ar/login', '/ar/register', '/ar/forgot-password', '/ar/reset-password/token?email=test@example.test', '/ar/terms'] as $url) {
            $this->get($url)->assertOk()->assertSee('lang="ar" dir="rtl"', false)->assertSee('/language/en');
        }
        $owner = $this->owner();
        $this->seed();
        $order = $owner->company->orders()->create(['user_id' => $owner->id, 'number' => 'LOCALIZED-001', 'department' => 'المشتريات', 'delivery_address' => 'الرياض', 'subtotal' => 1000, 'tax' => 150, 'total' => 1150]);
        $this->actingAs($owner);
        foreach (['/ar/dashboard', '/ar/marketplace', '/ar/cart', '/ar/orders', '/ar/orders/'.$order->id, '/ar/team', '/ar/roles', '/ar/subscription', '/ar/settings'] as $url) {
            $this->get($url)->assertOk()->assertSee('lang="ar" dir="rtl"', false)->assertSee('css/rtl.css')->assertSee('English')->assertDontSee('ZZTOK');
        }
        $this->get('/ar/orders/'.$order->id)->assertViewHas('config', fn (array $config) =>
            $config['statuses']['pending'] === __('buyer-orders.statuses.pending', [], 'ar')
            && $config['labels']['delivery'] === __('buyer-order-details.delivery', [], 'ar'));
        $this->get('/ar/users')->assertForbidden();
    }

    public function test_all_admin_pages_render_in_arabic_and_actions_keep_original_identifiers(): void
    {
        $owner = $this->owner();
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'SecurePass123']);
        app(PlatformAccess::class)->grant($admin);
        $this->seed();
        $product = Product::first();
        $role = Role::where('company_id', $owner->company_id)->where('name', 'Buyer')->firstOrFail();
        $order = $owner->company->orders()->create(['user_id' => $owner->id, 'number' => 'LOCALIZED-ADMIN', 'department' => 'Operations', 'delivery_address' => 'Riyadh', 'subtotal' => 1000, 'tax' => 150, 'total' => 1150]);
        $this->actingAs($admin)->withSession(['locale' => 'ar']);
        foreach (['/ar/dashboard', '/ar/users', '/ar/users/create', '/ar/buyers/'.$owner->id, '/ar/products', '/ar/catalogue/products/create', '/ar/catalogue/products/'.$product->id.'/edit', '/ar/access-roles', '/ar/access-roles/create', '/ar/access-roles/'.$role->id.'/edit', '/ar/order-fulfillment', '/ar/order-fulfillment/'.$order->id, '/ar/subscriptions', '/ar/subscriptions/'.$owner->company_id.'/edit'] as $url) {
            $this->get($url)->assertOk()->assertSee('lang="ar" dir="rtl"', false)->assertSee('مسؤول المنصة')->assertSee('English')->assertDontSee('ZZTOK');
        }
        $this->post('/language/en', ['return_to' => '/ar/order-fulfillment/'.$order->id])
            ->assertRedirect('/en/order-fulfillment/'.$order->id);
        $this->patch('/ar/order-fulfillment/'.$order->id, ['status' => 'approved'])->assertSessionHas('success', 'تم تحديث حالة الطلب.');
        $this->assertSame('approved', $order->fresh()->status);
        $this->get('/ar/order-fulfillment/'.$order->id)->assertSee('تمت الموافقة');
        // The redesigned admin dashboard shows business charts rather than an activity feed; the logged action keeps its key and is labelled in Arabic.
        $this->get('/ar/dashboard')->assertOk()->assertSee('lang="ar" dir="rtl"', false);
        $this->assertDatabaseHas('admin_actions', ['action' => 'order.status_updated', 'subject_id' => $order->id]);
        app()->setLocale('ar');
        $this->assertSame('تحديث حالة الطلب', \App\Support\UiText::action('order.status_updated'));
    }

    public function test_customer_content_is_not_translated_as_interface_labels(): void
    {
        $owner = $this->owner();
        $this->seed();
        $product = Product::first();
        $product->update(['name' => 'Save', 'description' => 'User-provided description']);
        $this->actingAs($owner)->withSession(['locale' => 'ar'])->get('/ar/marketplace?q=Save')->assertOk()
            ->assertViewHas('config', fn (array $config) => collect($config['initial']['products'])->contains('name', 'Save'));
        $this->get('/ar/marketplace/products/'.$product->id)->assertOk()
            ->assertViewHas('config', fn (array $config) => $config['product']['name'] === 'Save'
                && str_contains($config['product']['description'], 'User-provided description'));
    }

    public function test_language_cookie_survives_logout(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner)->withSession(['locale' => 'ar'])->withCookie('locale', 'ar');
        $this->post('/logout')->assertRedirect('/ar/login')->assertSessionMissing('locale');
        $this->get('/ar')->assertOk()->assertSee('lang="ar" dir="rtl"', false)->assertSee('English');
    }

    public function test_terms_page_uses_the_public_layout_and_translated_content(): void
    {
        $english = require lang_path('en/terms.php');
        $arabic = require lang_path('ar/terms.php');
        $this->assertCount(18, $english['sections']);
        $this->assertCount(18, $arabic['sections']);

        foreach (['en' => $english, 'ar' => $arabic] as $locale => $terms) {
            $response = $this->get('/'.$locale.'/terms')->assertOk()
                ->assertSee('dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'"', false)
                ->assertSee('class="mawrid-header"', false)
                ->assertSee('class="mawrid-footer"', false)
                ->assertSee($terms['title'])
                ->assertDontSee('[Insert')
                ->assertDontSee('[يُضاف')
                ->assertDontSee($locale === 'ar' ? 'رقم السجل التجاري:' : 'Commercial Registration Number:');
            foreach ($terms['sections'] as $section) {
                $response->assertSee($section['heading']);
            }
        }
    }

    public function test_catalogs_have_matching_keys_and_replacement_parameters(): void
    {
        $english = json_decode(file_get_contents(lang_path('en.json')), true, 512, JSON_THROW_ON_ERROR);
        $arabic = json_decode(file_get_contents(lang_path('ar.json')), true, 512, JSON_THROW_ON_ERROR);
        $this->assertEqualsCanonicalizing(array_keys($english), array_keys($arabic));
        foreach ($english as $key => $value) {
            preg_match_all('/:[A-Za-z][A-Za-z0-9_]*/', $value, $source);
            preg_match_all('/:[A-Za-z][A-Za-z0-9_]*/', $arabic[$key], $translated);
            $this->assertEqualsCanonicalizing($source[0], $translated[0], 'Replacement parameters differ for '.$key);
            $this->assertNotSame($value, $arabic[$key], 'Missing Arabic translation for '.$key);
        }
    }
}
