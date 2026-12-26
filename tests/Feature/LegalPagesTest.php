<?php

namespace Tests\Feature;

use App\Services\HomepageContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_policy_pages_show_every_section_in_both_languages(): void
    {
        foreach (['privacy-policy' => 14, 'return-policy' => 10] as $page => $sections) {
            foreach (['en', 'ar'] as $locale) {
                $document = require lang_path($locale.'/'.$page.'.php');
                $this->assertCount($sections, $document['sections']);
                $response = $this->get('/'.$locale.'/'.$page)->assertOk()
                    ->assertSee('dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'"', false)
                    ->assertSee('class="mawrid-footer"', false)
                    ->assertSee($document['title']);
                foreach ($document['sections'] as $section) {
                    $response->assertSee(preg_replace('/^\d+\.\s*/', '', $section['heading']));
                }
            }
        }
    }

    public function test_footer_links_to_the_policy_pages_unless_the_admin_sets_another_link(): void
    {
        foreach (['en', 'ar'] as $locale) {
            $this->get('/'.$locale.'/terms')->assertOk()
                ->assertSee('href="'.route('privacy-policy', ['siteLocale' => $locale]).'"', false)
                ->assertSee('href="'.route('return-policy', ['siteLocale' => $locale]).'"', false);
        }

        $homepage = app(HomepageContent::class);
        $content = $homepage->get();
        $content['settings']['privacy_url'] = 'https://example.test/privacy';
        $homepage->save($content, $content['revision']);
        $this->get('/en')->assertOk()->assertSee('href="https://example.test/privacy"', false);
    }
}
