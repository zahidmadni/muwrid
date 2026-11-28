<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_previews_show_configured_prices_and_keep_public_pricing_separate(): void
    {
        config(['subscriptions.plans.starter.price' => 199]);

        foreach ([
            'premium' => 'One workspace for all your purchasing.',
            'comparison' => 'Compare workspace plans',
            'explorer' => 'Start with what your team needs.',
        ] as $concept => $headline) {
            $this->get("/pricing-preview/$concept")->assertOk()
                ->assertSee($headline)
                ->assertSee('<bdi>199</bdi>', false)
                ->assertSee('Start free trial')
                ->assertSee('alt="mada"', false);
            $this->get("/pricing-preview/$concept?billing=yearly")->assertOk()
                ->assertSee('<bdi>2,388</bdi>', false)
                ->assertSee('Yearly estimate based on 12 monthly payments.');
        }

        $this->get('/en/pricing')->assertOk()
            ->assertSee('Mawrid subscription packages')
            ->assertDontSee('Pricing design previews');
        $this->get('/pricing-preview/unknown')->assertNotFound();
    }

    public function test_explorer_preserves_billing_and_filters_features_by_goal(): void
    {
        $this->get('/pricing-preview/explorer?billing=yearly&goal=reporting&plan=growth')->assertOk()
            ->assertSee('id="explore-result" tabindex="-1">Growth', false)
            ->assertSee('<bdi>4,188</bdi>', false)
            ->assertSee('Monthly purchasing trends')
            ->assertDontSee('Shared product marketplace')
            ->assertSee('goal=team&amp;plan=growth#explore-result', false);

        $this->withSession(['locale' => 'ar'])
            ->get('/pricing-preview/explorer?goal[]=unknown&plan[]=unknown')->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('ما الذي تريد تحسينه؟')
            ->assertSee('<bdi>149</bdi>', false);
    }
}
