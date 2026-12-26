<?php

namespace Tests\Feature;

use App\Models\MarketplaceBanner;
use App\Models\User;
use App\Services\PlatformAccess;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MarketplaceBannerTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/en/settings/marketplace-banners';

    protected function setUp(): void
    {
        parent::setUp();
        config(['filesystems.public_image_disk' => 'r2']);
        Storage::fake('r2', ['url' => 'https://cdn.example.test']);
        Storage::fake('public');
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        app(PlatformAccess::class)->grant($admin);

        return $admin;
    }

    private function customer(string $role): User
    {
        $user = app(WorkspaceService::class)->create([
            'name' => $role, 'company' => 'Workspace', 'email' => strtolower($role).'@example.test', 'password' => 'test-password',
        ], role: $role);
        setPermissionsTeamId(null);

        return $user;
    }

    private function banner(array $attributes = []): MarketplaceBanner
    {
        return MarketplaceBanner::create($attributes + ['image' => 'r2:marketplace-banners/a.jpg', 'active' => true]);
    }

    private function payload(array $changes = []): array
    {
        return $changes + [
            'title_en' => 'Office week', 'title_ar' => 'أسبوع المكتب', 'button_en' => 'Shop', 'button_ar' => 'تسوق',
            'link' => config('app.url').'/ar/marketplace?q=paper', 'active' => 1,
            'image' => UploadedFile::fake()->image('hero.jpg', 1600, 400),
        ];
    }

    public function test_admin_manages_banners_with_images_on_the_cdn_only(): void
    {
        $this->actingAs($this->admin())->get(self::URL)->assertOk()->assertSee('Marketplace banners');
        $this->postJson(self::URL, $this->payload(['mobile_image' => UploadedFile::fake()->image('m.png', 800, 400)]))
            ->assertCreated()->assertJsonPath('data.0.link', '/marketplace?q=paper')
            ->assertJsonPath('data.0.href', '/en/marketplace?q=paper');

        $banner = MarketplaceBanner::sole();
        $this->assertStringStartsWith('r2:marketplace-banners/', $banner->image);
        [$image, $mobile] = [substr($banner->image, 3), substr($banner->mobile_image, 3)];
        Storage::disk('r2')->assertExists([$image, $mobile]);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $url = self::URL.'/'.$banner->id;
        $this->postJson($url, $this->payload(['_method' => 'PUT', 'title_en' => 'Paper week', 'remove_mobile_image' => 1]))
            ->assertOk()->assertJsonPath('data.0.title_en', 'Paper week')->assertJsonPath('data.0.mobile_image_url', null);
        Storage::disk('r2')->assertMissing([$image, $mobile]);
        $this->patchJson($url.'/status', ['active' => false])->assertOk()->assertJsonPath('data.0.active', false);

        $this->deleteJson($url)->assertOk()->assertJsonPath('data', []);
        $this->assertSame([], Storage::disk('r2')->allFiles());
    }

    public function test_an_upload_never_falls_back_to_local_storage(): void
    {
        $this->actingAs($this->admin());
        config(['filesystems.public_image_disk' => 'public']);
        $this->postJson(self::URL, $this->payload())->assertUnprocessable()
            ->assertJsonPath('errors.image.0', __('marketplace-banners.cdn_missing'));

        config(['filesystems.public_image_disk' => 'r2']);
        $failing = \Mockery::mock(\Illuminate\Filesystem\FilesystemAdapter::class);
        $failing->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::set('r2', $failing);
        $this->postJson(self::URL, $this->payload())->assertUnprocessable()
            ->assertJsonPath('errors.image.0', __('marketplace-banners.cdn_failed'));

        $this->assertSame(0, MarketplaceBanner::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    #[DataProvider('unsafeInput')]
    public function test_unsafe_or_incomplete_input_is_rejected(string $field, mixed $value): void
    {
        $value = $value instanceof \Closure ? $value() : $value;
        $this->actingAs($this->admin())->postJson(self::URL, $this->payload([$field => $value]))
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertSame([], Storage::disk('r2')->allFiles());
    }

    public static function unsafeInput(): array
    {
        return [
            'script link' => ['link', 'javascript:alert(1)'],
            'protocol-relative link' => ['link', '//evil.example'],
            'protocol-relative link behind a language' => ['link', '/en//evil.example'],
            'backslash link' => ['link', '/\\evil.example'],
            'plain http link' => ['link', 'http://other.example/offer'],
            'disguised host' => ['link', 'https://localhost@evil.example/'],
            'button without link' => ['link', ''],
            'title in one language' => ['title_ar', ''],
            'svg image' => ['image', fn () => UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="1600" height="400"/>')],
            'renamed script' => ['image', fn () => UploadedFile::fake()->createWithContent('a.jpg', '<?php echo 1;')],
            'small image' => ['image', fn () => UploadedFile::fake()->image('a.jpg', 300, 80)],
            'missing image' => ['image', null],
        ];
    }

    public function test_reordering_needs_the_current_list(): void
    {
        [$first, $second] = [$this->banner(['position' => 1]), $this->banner(['position' => 2])];
        $this->actingAs($this->admin())->patchJson(self::URL.'/order', ['order' => [$second->id, $first->id]])
            ->assertOk()->assertJsonPath('data.0.id', $second->id);
        $this->patchJson(self::URL.'/order', ['order' => [$first->id]])->assertUnprocessable();
    }

    public function test_only_website_managers_reach_the_banner_settings(): void
    {
        $banner = $this->banner();
        $this->actingAs($this->customer('Owner'));
        $this->getJson(self::URL)->assertForbidden();
        $this->deleteJson(self::URL.'/'.$banner->id)->assertForbidden();
        $this->assertModelExists($banner);
    }

    public function test_marketplace_shows_active_banners_in_order_and_nothing_without_them(): void
    {
        $hidden = $this->banner(['active' => false, 'title_en' => 'Hidden offer']);
        foreach (['Buyer', 'Owner', 'Manager'] as $role) {
            $this->actingAs($this->customer($role))->get('/en/marketplace')->assertOk()->assertDontSee('marketplace-hero');
        }

        $hidden->update(['position' => 1]);
        $this->banner(['position' => 3, 'title_en' => 'Second offer', 'title_ar' => 'العرض الثاني']);
        $this->banner(['position' => 2, 'title_en' => 'First offer', 'title_ar' => 'العرض الأول', 'link' => '/marketplace']);
        foreach (User::all() as $customer) {
            $this->actingAs($customer)->get('/en/marketplace')->assertOk()
                ->assertSeeInOrder(['id="marketplace-hero"', 'First offer', 'Second offer'], false)->assertDontSee('Hidden offer');
        }

        app()->setLocale('ar');
        $banners = MarketplaceBanner::forMarketplace();
        $this->assertSame(['العرض الأول', '/ar/marketplace', 'https://cdn.example.test/marketplace-banners/a.jpg'], [$banners[0]['title'], $banners[0]['href'], $banners[0]['image']]);
    }
}
