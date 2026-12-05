<?php

namespace Tests\Feature;

use App\Models\HelpArticle;
use App\Models\HelpPage;
use App\Models\HelpTopic;
use App\Models\User;
use App\Services\HomepageContent;
use App\Services\PlatformAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        app(PlatformAccess::class)->grant($admin);

        return $admin;
    }

    public function test_banner_renders_copy_without_exposing_blade_conditions(): void
    {
        foreach (['en', 'ar'] as $locale) {
            $this->get('/'.$locale)
                ->assertOk()
                ->assertSee(config('homepage.sections.banners.0.text_'.$locale))
                ->assertDontSee('@if(', false)
                ->assertDontSee('@endif', false)
                ->assertDontSee('!empty(', false);
        }
    }

    public function test_homepage_carousel_receives_localized_labels_for_active_banners(): void
    {
        $banners = config('homepage.sections.banners');
        $banners[1]['active'] = false;
        config(['homepage.sections.banners' => $banners]);

        $response = $this->get('/ar')->assertOk()->assertSee('fetchpriority="high"', false);
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
        $xpath = new \DOMXPath($document);
        $labels = $xpath->evaluate('string(//*[@data-banner-carousel]/@data-slide-labels)');
        $this->assertSame([
            __('Show banner :number', ['number' => 1], 'ar'),
            __('Show banner :number', ['number' => 2], 'ar'),
        ], json_decode($labels, true, flags: JSON_THROW_ON_ERROR));
        $this->assertSame(2, $xpath->query('//*[@data-carousel]//*[@data-slide]')->length);

        $banners[2]['active'] = false;
        config(['homepage.sections.banners' => $banners]);
        $this->get('/ar')->assertOk()->assertSee($banners[0]['title_ar'])
            ->assertDontSee('data-banner-carousel', false);
    }

    public function test_homepage_and_public_pricing_show_the_annual_packages(): void
    {
        $this->get('/en')->assertOk()->assertSee('View full pricing')->assertSee('2,999');

        $this->get('/en/pricing')->assertOk()
            ->assertSeeInOrder(['Essential', 'Get Started Free', 'Launch', '999', 'Choose Launch', 'Growth', 'Recommended', '2,999', 'Choose Growth', 'Enterprise', '5,999', 'Contact Sales'])
            ->assertSeeInOrder(['id="pricing-heading"', 'id="package-essential"', 'id="package-enterprise"', 'id="compare-packages"'], false)
            ->assertSee('data-recommendation="default"', false)
            ->assertDontSee('id="plan-fit"', false)
            ->assertDontSee('id="package-inquiry"', false)
            ->assertSee('/en/contact?package=growth#mawrid-inquiry-slot')
            ->assertSee('prices exclude VAT')
            ->assertSee('Inventory locations')
            ->assertSee('ERP Integration')
            ->assertSee('Unlimited*')
            ->assertSee('Advanced Analytics Module')
            ->assertSee('Terms and conditions')
            ->assertDontSee('Yearly estimate');
        $this->get('/en/contact?package=growth')->assertOk()
            ->assertSee('I am interested in the Growth package.');
        $this->get('/en/contact?package[]=growth')->assertOk()
            ->assertDontSee('I am interested in the Growth package.');
        $this->get('/ar/pricing')->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertSee('باقات اشتراك مورد')
            ->assertSee('الباقة الموصى بها')
            ->assertSee('مقارنة الباقات');
    }

    public function test_pricing_inquiry_links_open_the_existing_localized_contact_form(): void
    {
        $this->get('/en/pricing?package=growth')
            ->assertRedirect('/en/contact?package=growth#mawrid-inquiry-slot');
        $this->get('/ar/pricing')->assertOk()
            ->assertSee('/ar/contact?package=enterprise#mawrid-inquiry-slot');
        $this->get('/ar/contact?package=enterprise')->assertOk()
            ->assertSee('أود الاستفسار عن باقة المؤسسات.');

        $this->post('/en/inquiries/contact', [
            'name' => 'Buyer',
            'email' => 'buyer@example.com',
            'message' => 'I am interested in the Growth package.',
        ])->assertRedirect('/en/contact');
        $this->assertDatabaseHas('website_inquiries', [
            'type' => 'contact',
            'email' => 'buyer@example.com',
            'message' => 'I am interested in the Growth package.',
        ]);
    }

    public function test_pricing_comparison_shows_all_plans_without_filters(): void
    {
        $this->get('/en/pricing?compare=pair&compare_from=launch&compare_to=growth&differences=1')
            ->assertOk()
            ->assertSeeInOrder(['>Essential</th>', '>Launch</th>', '>Growth</th>', '>Enterprise</th>'], false)
            ->assertSee('Digital Purchase Orders</th>', false)
            ->assertDontSee('name="compare_from"', false)
            ->assertDontSee('name="compare_to"', false)
            ->assertDontSee('Differences only');
    }

    public function test_public_menu_links_to_dedicated_pages(): void
    {
        $pages = [
            '/en/categories' => 'Get a quote from your buying list',
            '/en/features' => 'Management approvals',
            '/en/how-it-works' => 'Browse product categories',
            '/en/faq' => 'Do you offer customized packaging?',
            '/en/contact' => 'Send us a message',
            '/en/register-as-supplier' => 'Send supplier inquiry',
            '/en/request-demo' => 'Business type',
        ];
        $home = $this->get('/en')->assertOk();
        foreach ($pages as $path => $content) {
            $home->assertSee(url($path), false);
            $this->get($path)->assertOk()->assertSee($content)->assertDontSee('@if(', false);
        }
    }

    public function test_help_center_groups_questions_and_links_to_support(): void
    {
        $this->get('/en')->assertOk()->assertSee(route('help'))->assertSee('Help & Support');

        $this->get('/en/help')->assertOk()
            ->assertSee('How can we help?')
            ->assertSee('href="#help-quotations"', false)
            ->assertSeeInOrder(['id="help-quotations"', 'Can I request a quotation?', 'id="help-ordering"'], false)
            ->assertSee('Still have a question?')
            ->assertSee(route('contact'));

        $this->get('/ar/help')->assertOk()
            ->assertSee('كيف يمكننا مساعدتك؟')
            ->assertSee('عروض الأسعار والتسعير');
    }

    public function test_help_editor_manages_database_topics_and_articles(): void
    {
        Storage::fake('public');
        $url = '/en/help-editor';
        $this->get($url)->assertRedirect('/en/login');
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs($this->admin())->get($url)->assertOk()->assertSee('Add question');

        $this->put($url, [
            'heading_en' => 'Procurement support', 'heading_ar' => 'دعم المشتريات',
            'intro_en' => 'Find workspace answers.', 'intro_ar' => 'اعثر على إجابات لمساحة عملك.',
            'image' => UploadedFile::fake()->createWithContent('help.jpg', file_get_contents(public_path('images/mawrid-warehouse.jpg'))),
        ])->assertRedirect($url);
        $page = HelpPage::findOrFail(1);
        Storage::disk('public')->assertExists($page->image);
        $this->assertDatabaseCount('homepage_content', 0);

        $topicData = ['code' => 'billing', 'label_en' => 'Invoices', 'label_ar' => 'الفواتير', 'position' => 10, 'published' => 1];
        $this->get($url.'/topics/create')->assertOk()->assertSee('Add topic');
        $this->post($url.'/topics', $topicData)->assertRedirect($url);
        $topic = HelpTopic::where('code', 'billing')->firstOrFail();
        $articleData = [
            'title_en' => 'Where are invoice copies?', 'title_ar' => 'أين أجد نسخ الفواتير؟',
            'text_en' => 'Find them under account statements.', 'text_ar' => 'تجدها ضمن كشوف الحساب.',
            'help_topic_id' => $topic->id, 'position' => 10, 'published' => 0,
        ];
        $this->get($url.'/articles/create')->assertOk()->assertSee('Invoices');
        $this->post($url.'/articles', $articleData)->assertRedirect($url);
        $article = HelpArticle::where('title_en', $articleData['title_en'])->firstOrFail();
        $this->get($url.'/articles/'.$article->id.'/edit')->assertOk()->assertSee($articleData['title_en']);
        $this->get('/en/help')->assertOk()->assertDontSee($articleData['title_en']);

        $this->put($url.'/articles/'.$article->id, array_replace($articleData, ['published' => 1]))->assertRedirect($url);
        $this->get('/en/help?q=statements')->assertOk()->assertSee('Procurement support')
            ->assertSee('href="#help-billing"', false)->assertSee($page->image)->assertSee($articleData['title_en']);
        $this->get('/ar/help')->assertOk()->assertSee('دعم المشتريات')->assertSee($articleData['title_ar']);
        $this->get('/en/faq')->assertOk()->assertSee($articleData['title_en']);

        $this->get($url.'/topics/'.$topic->id.'/edit')->assertOk()->assertSee('Invoices');
        $this->put($url.'/topics/'.$topic->id, array_replace($topicData, ['published' => 0]))->assertRedirect($url);
        $this->get('/en/help')->assertOk()->assertDontSee('href="#help-billing"', false)->assertDontSee($articleData['title_en']);
        $this->put($url.'/topics/'.$topic->id, array_replace($topicData, ['label_en' => 'Billing support']))->assertRedirect($url);
        $this->get('/en/help')->assertOk()->assertSee('Billing support')->assertSee($articleData['title_en']);

        $this->delete($url.'/topics/'.$topic->id)->assertRedirect($url);
        $this->assertDatabaseMissing('help_topics', ['id' => $topic->id]);
        $this->assertDatabaseHas('help_articles', ['id' => $article->id, 'help_topic_id' => null]);
        $this->get('/en/help')->assertOk()->assertDontSee($articleData['title_en']);
        $this->delete($url.'/articles/'.$article->id)->assertRedirect($url);
        $this->assertDatabaseMissing('help_articles', ['id' => $article->id]);
        $this->assertDatabaseHas('admin_actions', ['action' => 'help.article.deleted', 'subject_id' => $article->id]);
    }

    public function test_help_migration_copies_existing_bilingual_content_and_draft_status(): void
    {
        $migration = require database_path('migrations/2026_11_28_000002_create_help_content_tables.php');
        $migration->down();

        $homepage = app(HomepageContent::class);
        $content = $homepage->get();
        $content['help'] = [
            'heading_en' => 'Legacy support', 'heading_ar' => 'المساعدة السابقة',
            'topics' => ['billing' => ['label_en' => 'Billing', 'label_ar' => 'الفوترة', 'position' => 5]],
        ];
        $content['sections']['faqs'] = [
            ['title_en' => 'Legacy billing question', 'title_ar' => 'سؤال فوترة سابق',
                'text_en' => 'Legacy answer', 'text_ar' => 'إجابة سابقة',
                'topic' => 'billing', 'position' => 22, 'active' => false],
        ];
        $homepage->save($content, $content['revision']);
        $migration->up();

        $topic = HelpTopic::where('code', 'billing')->firstOrFail();
        $this->assertDatabaseHas('help_pages', ['id' => 1, 'heading_en' => 'Legacy support', 'heading_ar' => 'المساعدة السابقة']);
        $this->assertDatabaseHas('help_articles', [
            'help_topic_id' => $topic->id, 'title_en' => 'Legacy billing question',
            'text_ar' => 'إجابة سابقة', 'position' => 1, 'published' => false,
        ]);
        $this->get('/en/help')->assertOk()->assertSee('Legacy support')->assertDontSee('Legacy billing question');
        HelpPage::findOrFail(1)->update(['heading_en' => 'Database support']);
        $this->get('/en/help')->assertOk()->assertSee('Database support')->assertDontSee('Legacy support');
    }

    public function test_help_article_positions_are_renumbered_without_changing_order(): void
    {
        HelpArticle::query()->delete();
        $topic = HelpTopic::create(['code' => 'ordered', 'label_en' => 'Ordered', 'label_ar' => 'مرتبة', 'position' => 1, 'published' => true]);
        $articles = collect([10, 20, 30])->map(fn (int $position) => HelpArticle::create([
            'help_topic_id' => $topic->id, 'title_en' => 'Question '.$position, 'title_ar' => 'سؤال '.$position,
            'text_en' => 'Answer', 'text_ar' => 'إجابة', 'position' => $position, 'published' => true,
        ]));

        $migration = require database_path('migrations/2026_11_28_000003_renumber_help_article_positions.php');
        $migration->up();

        $this->assertSame([1, 2, 3], $articles->map(fn (HelpArticle $article) => (int) $article->fresh()->position)->all());
    }

    public function test_help_search_matches_localized_questions_and_answers(): void
    {
        $this->get('/en/help?q=scheduled+delivery')->assertOk()
            ->assertSee('Can I store purchased products in your warehouse?')
            ->assertDontSee('Can I request a quotation?')
            ->assertSee('Clear search');

        $this->get('/ar/help?'.http_build_query(['q' => 'أسجل شركتي']))->assertOk()
            ->assertSee('كيف أسجّل شركتي؟')
            ->assertDontSee('كيف أشتري المنتجات؟');

        $this->get('/en/help?q=unknown-help-topic')->assertOk()
            ->assertSee('No matching answers.')
            ->assertSee('Still have a question?');

        $this->get('/en/help?q[]=delivery')->assertOk()
            ->assertSee('Can I request a quotation?');

        $this->get('/en/help?q=%FF')->assertOk()
            ->assertSee('Can I request a quotation?');
    }

    public function test_industries_dropdown_links_to_each_buying_guide(): void
    {
        $industries = [
            'travel-hospitality' => 'Travel & Hospitality',
            'government' => 'Government',
            'banking-financial' => 'Banking & Financial',
            'healthcare-2' => 'Healthcare',
            'education' => 'Education',
            'manufacturing-industrials' => 'Manufacturing & Industrials',
        ];

        $home = $this->get('/en')->assertOk();
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$home->getContent());
        $navigation = new \DOMXPath($document);
        $links = [];
        foreach ($navigation->query('//details[@class="mawrid-industry-menu"]//li/a') as $link) {
            $links[$link->getAttribute('href')] = trim($link->textContent);
        }
        $this->assertSame(array_combine(array_map(fn ($slug) => url('/en/'.$slug), array_keys($industries)), array_values($industries)), $links);
        $this->assertSame(route('industries'), $navigation->evaluate('string(//details[@class="mawrid-industry-menu"]//a[@class="mawrid-industry-index"]/@href)'));

        foreach ($industries as $slug => $label) {
            $this->get('/en/'.$slug.'/')->assertOk()
                ->assertSee('<h1 id="industries-heading">'.e($label).'</h1>', false)
                ->assertSee('data-industry-contact-open', false)
                ->assertSee('action="'.url('/en/'.$slug.'/inquiry').'"', false)
                ->assertSee("Let's Talk")
                ->assertSee('Example purchase request')
                ->assertDontSee('Customize this list');
        }

        $this->get('/ar/healthcare-2')->assertOk()
            ->assertSee('<h1 id="industries-heading">الرعاية الصحية</h1>', false);
    }

    public function test_guests_can_submit_the_hospitality_contact_form(): void
    {
        $page = route('industries.hospitality');
        $endpoint = route('industries.hospitality.inquiry');
        $this->get($page)->assertOk()->assertSee("Let's Talk")
            ->assertSee('<dialog class="mawrid-industry-contact-drawer mawrid-hospitality-drawer" id="lets-talk"', false)
            ->assertDontSee('mawrid-industry-contact-intro', false)
            ->assertDontSee('data-industry-feedback', false)
            ->assertSee('action="'.$endpoint.'"', false)
            ->assertSee('type="submit" form="sector-inquiry-form"', false)
            ->assertSee('data-drawer-context="airline"', false)
            ->assertDontSee('name="employee_range"', false)
            ->assertDontSee('name="branch_range"', false)
            ->assertDontSee('name="phone"', false)
            ->assertSee('name="message"', false)
            ->assertSee('name="supplies[]" value="Disposable cups"', false)
            ->assertSeeInOrder(['Your contact details', 'Add sourcing details', 'Send inquiry'])
            ->assertDontSee('class="mawrid-hospitality-brief-details"  open', false)
            ->assertSee('mawrid-hospitality-lounge.webp')
            ->assertSee('Supplies for daily operations')
            ->assertSee('aria-controls="hospitality-operation-airline"', false)
            ->assertSee('Coordinate everyday supplies for each station')
            ->assertSee('What to prepare')
            ->assertSee('Follow a lounge restock from request to approval')
            ->assertSee('aria-controls="hospitality-step-1"', false)
            ->assertDontSee('data-hospitality-builder', false);
        $this->get(route('industries.hospitality', ['operation' => 'airline']))->assertOk()
            ->assertSee('data-initial-guide="hospitality-operation-airline"', false)
            ->assertSee('name="operation" value="airline" checked', false);

        $details = [
            'name' => 'Example Buyer',
            'company' => 'Example Hotel',
            'employee_range' => '51–200',
            'branch_range' => '2–5',
            'email' => 'buyer@example.test',
            'phone' => '+966500000000',
        ];

        $this->post($endpoint, array_replace($details, ['operation' => 'airline', 'branch_range' => '']))
            ->assertRedirect($page.'#lets-talk')->assertSessionHasErrors('branch_range');
        $this->get($page)
            ->assertSee('data-industry-feedback', false)
            ->assertSee('name="operation" value="airline" checked', false);
        $this->post($endpoint, $details + ['operation' => 'invalid'])
            ->assertRedirect($page.'#lets-talk')->assertSessionHasErrors('operation');
        $this->assertDatabaseCount('website_inquiries', 0);

        $this->post($endpoint, $details + ['operation' => 'airline'])->assertRedirect($page.'#lets-talk')->assertSessionHas('success');
        $this->assertDatabaseHas('website_inquiries', [
            'type' => 'contact',
            'company' => 'Example Hotel',
            'business_type' => 'Travel & Hospitality',
            'message' => "Number of employees 51–200\nNumber of branches 2–5\nOperation Airline & ground operations",
        ]);
        $this->get($page)->assertSee('Inquiry received')->assertSee('data-industry-drawer-action  hidden', false);

        $brief = [
            'name' => 'Lounge Buyer',
            'company' => 'Example Lounge',
            'email' => 'lounge@example.test',
            'operation' => 'lounge',
            'supplies' => ['Disposable cups', 'Guest amenities'],
            'message' => 'We need 500 cups for Terminal 2.',
        ];
        $this->post($endpoint, array_replace($brief, ['email' => 'invalid']))
            ->assertRedirect($page.'#lets-talk')->assertSessionHasErrors('email');
        $this->get($page)->assertSee('name="supplies[]" value="Disposable cups" checked', false);

        $this->post($endpoint, array_replace($brief, ['supplies' => ['Unknown supply']]))
            ->assertRedirect($page.'#lets-talk')->assertSessionHasErrors('supplies.0');
        $this->get($page)->assertSee('class="mawrid-hospitality-brief-details"  open', false);

        $this->post($endpoint, $brief)->assertRedirect($page.'#lets-talk')->assertSessionHas('success');
        $this->assertDatabaseHas('website_inquiries', [
            'email' => 'lounge@example.test',
            'phone' => null,
            'message' => "We need 500 cups for Terminal 2.\nRequested supplies Disposable cups, Guest amenities\nOperation Lounges & food service",
        ]);
        $this->assertGuest();
    }

    public function test_banking_inquiry_carries_the_selected_purchasing_workflow(): void
    {
        $page = route('industries.banking');
        $endpoint = route('industries.banking.inquiry');

        $this->get(route('industries.banking', ['operation' => 'contracts']))->assertOk()
            ->assertSee('mawrid-banking.webp')
            ->assertSee('data-initial-guide="banking-operation-contracts"', false)
            ->assertSee('name="operation" value="contracts" checked', false)
            ->assertSee('Follow a branch restock from request to approval')
            ->assertSee('aria-controls="banking-step-2"', false)
            ->assertSee('id="banking-step-2"', false)
            ->assertDontSee('Customize this list')
            ->assertDontSee('mawrid-industry-contact-intro', false);

        $brief = [
            'name' => 'Branch Buyer',
            'company' => 'Example Bank',
            'email' => 'branch@example.test',
            'operation' => 'contracts',
            'supplies' => ['Hand soap'],
            'message' => 'Please use our existing branch delivery schedule.',
        ];

        $this->post($endpoint, array_replace($brief, ['operation' => 'airline']))
            ->assertRedirect($page.'#lets-talk')->assertSessionHasErrors('operation');
        $this->post($endpoint, $brief)
            ->assertRedirect($page.'#lets-talk')->assertSessionHas('success');

        $this->assertDatabaseHas('website_inquiries', [
            'email' => 'branch@example.test',
            'business_type' => 'Banking & Financial',
            'message' => "Please use our existing branch delivery schedule.\nRequested supplies Hand soap\nOperation Supply contracts",
        ]);
        $this->get(str_replace('/en/', '/ar/', $page))->assertOk()
            ->assertSee('الخدمات المصرفية والمالية')
            ->assertSee('عقود التوريد')
            ->assertSee('العودة إلى الخدمات المصرفية والمالية');
    }

    public function test_additional_industry_pages_offer_localized_workflows_and_sector_inquiries(): void
    {
        foreach (['government', 'healthcare', 'education', 'manufacturing'] as $sector) {
            $content = config('industry-pages.'.$sector);
            $operation = $content['workflowOperation'];
            $operationDetails = $content['operations'][$operation];
            $guide = config('buying-guides.'.$sector);
            $page = route('industries.'.$sector, ['siteLocale' => 'en']);
            $email = $sector.'@example.test';

            $this->assertFileExists(public_path($content['hero']));
            foreach ($content['operations'] as $details) {
                $this->assertFileExists(public_path($details['image']));
            }

            $this->get(route('industries.'.$sector, ['siteLocale' => 'en', 'operation' => $operation]))
                ->assertOk()
                ->assertSee($content['workflowHeading'])
                ->assertSee('aria-controls="'.$sector.'-step-2"', false)
                ->assertSee('data-initial-guide="'.$sector.'-operation-'.$operation.'"', false)
                ->assertSee('name="operation" value="'.$operation.'" checked', false);

            $this->post(route('industries.'.$sector.'.inquiry', ['siteLocale' => 'en']), [
                'name' => 'Sector Buyer',
                'company' => 'Example Organization',
                'email' => $email,
                'operation' => $operation,
                'supplies' => [$operationDetails['supplies'][0]],
            ])->assertRedirect($page.'#lets-talk')->assertSessionHas('success');

            $this->assertDatabaseHas('website_inquiries', [
                'email' => $email,
                'business_type' => $guide['en']['label'],
                'message' => 'Requested supplies '.$operationDetails['supplies'][0]."\nOperation ".$operationDetails['label'],
            ]);

            $this->get(str_replace('/en/', '/ar/', $page))->assertOk()
                ->assertSee($guide['ar']['label'])
                ->assertSee('العودة إلى '.$guide['ar']['label'])
                ->assertDontSee($content['workflowHeading']);
        }
    }

    public function test_industry_contact_uses_the_industry_assigned_to_its_route(): void
    {
        $endpoint = route('industries.government.inquiry');
        $destination = route('industries.government').'#lets-talk';
        $details = [
            'name' => 'Example Buyer',
            'company' => 'Example Office',
            'employee_range' => '11–50',
            'branch_range' => '1',
            'email' => 'buyer@example.test',
            'phone' => '+966500000000',
        ];

        $this->post($endpoint, $details + ['industry' => 'hospitality'])
            ->assertRedirect($destination)->assertSessionHasErrors('industry');
        $this->assertDatabaseCount('website_inquiries', 0);
        $this->post($endpoint, $details + ['industry' => 'government'])
            ->assertRedirect($destination)->assertSessionHas('success');
        $this->assertDatabaseHas('website_inquiries', [
            'type' => 'contact',
            'business_type' => 'Government',
            'company' => 'Example Office',
            'message' => "Number of employees 11–50\nNumber of branches 1",
        ]);
        $this->assertGuest();
    }

    public function test_buying_guides_link_to_editable_localized_quote_drafts(): void
    {
        $this->get('/en')->assertOk()
            ->assertSee('Buying guides by industry')
            ->assertSee('Example purchase request')
            ->assertSee('Supply businesses through Mawrid')
            ->assertSee(url('/en/industries'));
        $this->get('/ar/industries')->assertOk()
            ->assertSee('أدلة الشراء حسب القطاع')
            ->assertSee('صناديق شحن من الكرتون المموج')
            ->assertDontSee('@unless', false);

        $list = implode("\n", config('buying-guides.warehouses.ar.items'));
        $this->post('/ar/quote-draft', ['purchase_list' => $list])->assertRedirect('/ar/request-quote#quote-request-form');
        $this->get('/ar/request-quote')->assertOk()->assertSee($list);
        $this->assertDatabaseCount('website_inquiries', 0);
    }

    public function test_homepage_shows_stats_without_a_buying_list_form(): void
    {
        $key = HomepageContent::categoryKey(config('homepage.sections.categories.0'));
        $picker = route('categories', ['categories' => [$key]]);
        $this->get('/en')->assertOk()
            ->assertSee($picker, false)
            ->assertSee('Mawrid at a glance')
            ->assertSee(route('request-quote'), false)
            ->assertDontSee('data-quote-picker', false)
            ->assertDontSee('data-buying-list', false);
        $this->get($picker)->assertOk()
            ->assertSee('data-quote-picker', false)
            ->assertSee('data-buying-list', false)
            ->assertSee('value="'.$key.'" checked', false);
    }

    public function test_platform_admin_can_publish_bilingual_content_and_upload_a_mobile_banner(): void
    {
        config(['filesystems.public_image_disk' => 'r2']);
        Storage::fake('r2', ['url' => 'https://cdn.example.test']);
        $this->actingAs($this->admin())->get('/en/website-settings/banners')->assertOk()->assertSee('[desktop_image]', false);
        $this->get('/admin/homepage')->assertNotFound();
        $this->post('/language/ar', ['return_to' => '/en/website-settings/banners'])->assertRedirect('/ar/website-settings/banners');
        $this->get('/ar/website-settings/banners')->assertOk()->assertSee('lang="ar" dir="rtl"', false);

        $payload = app(HomepageContent::class)->get();
        $payload['settings']['customers'] = '1,200+';
        $payload['settings']['whatsapp'] = '966500000000';
        foreach ($payload['sections'] as &$rows) {
            foreach ($rows as $index => &$row) {
                $row['position'] = $index * 10;
            }
            unset($row);
        }
        unset($rows);

        $payload['sections']['banners'][0]['active'] = false;
        $payload['sections']['banners'][1]['mobile_image'] = UploadedFile::fake()->createWithContent(
            'banner.jpg',
            file_get_contents(public_path('images/mawrid-warehouse.jpg')),
        );
        $payload['sections']['categories'][0]['remove'] = true;
        $payload['sections']['categories'][2]['position'] = 0;

        $this->put('/ar/website-settings/banners', $payload)->assertRedirect('/ar/website-settings/banners');
        $this->put('/en/website-settings/banners', $payload)->assertSessionHasErrors('revision');
        foreach (['categories', 'business'] as $section) {
            $payload['revision'] = app(HomepageContent::class)->get()['revision'];
            $this->put('/ar/website-settings/'.$section, $payload)
                ->assertRedirect('/ar/website-settings/'.$section)->assertSessionHasNoErrors();
        }

        $saved = app(HomepageContent::class)->get();
        $reference = $saved['sections']['banners'][1]['mobile_image'];
        $this->assertStringStartsWith('r2:homepage/', $reference);
        $key = substr($reference, 3);
        Storage::disk('r2')->assertExists($key);
        $this->assertSame('Packaging Materials', $saved['sections']['categories'][0]['title_en']);

        auth()->forgetGuards();
        $this->get('/ar')
            ->assertOk()
            ->assertSee('1,200+')
            ->assertSee('https://wa.me/966500000000')
            ->assertSee('https://cdn.example.test/'.$key)
            ->assertDontSee('كل ما تحتاجه أعمالك.')
            ->assertDontSee('المنتجات البلاستيكية');
        $this->get('/ar/faq')->assertOk()->assertSee('كيف أسجّل شركتي؟');
        $this->get('/ar/categories')->assertOk()->assertDontSee('المنتجات البلاستيكية');
    }

    public function test_banner_reorder_saves_only_the_order_and_rejects_stale_updates(): void
    {
        $url = '/en/website-settings/banners';
        $homepage = app(HomepageContent::class);
        $before = $homepage->get();
        $order = array_reverse(array_keys($before['sections']['banners']));
        $payload = ['revision' => $before['revision'], 'sort_action' => 'order', 'order' => $order];

        $this->actingAs($this->admin())->get($url)->assertOk();
        $this->putJson($url, array_replace($payload, ['order' => [999]]))
            ->assertUnprocessable()->assertJsonValidationErrors('order');
        $this->putJson($url, $payload + ['sections' => ['banners' => [['title_en' => 'Unpublished draft']]]])
            ->assertOk()->assertExactJson(['revision' => $before['revision'] + 1])
            ->assertSessionMissing('success');
        $this->putJson($url, $payload)->assertUnprocessable()->assertJsonValidationErrors('revision');

        $after = $homepage->get();
        $expected = $before['sections'];
        $expected['banners'] = array_map(function ($key, $position) use ($before) {
            return array_replace($before['sections']['banners'][$key], ['position' => $position + 1]);
        }, $order, array_keys($order));

        $this->assertSame($expected, $after['sections']);
        $this->assertSame($before['settings'], $after['settings']);
        $this->get($url)->assertSeeInOrder(array_column($expected['banners'], 'title_en'));
    }

    public function test_demo_requests_are_validated_and_can_be_managed_from_admin(): void
    {
        $request = ['company' => 'Example Company', 'name' => 'Contact Person', 'email' => 'buyer@example.test',
            'phone' => '+966500000000', 'business_type' => 'Manufacturing', 'employees' => 25, 'message' => 'Please arrange a demo.'];

        $this->get('/en?inquiry=demo')->assertRedirect('/en/request-demo');
        $this->get('/en/request-demo')->assertOk()->assertSee('data-inquiry-panel="demo"', false)->assertSee('/inquiries/demo');
        $this->from('/')->post('/inquiries/demo', array_diff_key($request, ['business_type' => true]))
            ->assertRedirect('/en/request-demo')->assertSessionHasErrors('business_type');
        $this->post('/inquiries/demo', $request)->assertRedirect('/en/request-demo');
        $this->assertDatabaseHas('website_inquiries', $request + ['type' => 'demo', 'status' => 'new']);

        $this->actingAs(User::factory()->create())->get('/en/website-inquiries')->assertForbidden();
        $this->actingAs($this->admin())->get('/en/website-inquiries')->assertOk()->assertSee('Example Company');
        $this->patch('/en/website-inquiries/1', ['status' => 'in_progress'])->assertRedirect('/en/website-inquiries');
        $this->assertDatabaseHas('website_inquiries', ['id' => 1, 'status' => 'in_progress']);
    }

    public function test_supplier_application_is_localized_and_appears_in_the_pending_admin_queue(): void
    {
        $application = [
            'company' => 'Supplier Test Company',
            'name' => 'Supplier Contact',
            'email' => 'supplier@example.test',
            'phone' => '+966500000001',
            'message' => 'We supply packaging and deliver in Riyadh.',
        ];
        $queue = '/en/website-inquiries?view=supplier-requests';
        $this->get('/ar/register-as-supplier')->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('طلب الانضمام كمورّد');
        $this->post('/en/inquiries/supplier', array_diff_key($application, ['company' => true]))
            ->assertRedirect('/en/register-as-supplier')->assertSessionHasErrors('company');
        $this->followingRedirects()->post('/en/inquiries/supplier', $application)
            ->assertOk()->assertSee('Your supplier application is pending review.');
        $this->assertDatabaseHas('website_inquiries', $application + ['type' => 'supplier', 'status' => 'new']);

        $this->post('/en/inquiries/contact', [
            'name' => 'General Inquiry Contact',
            'email' => 'contact@example.test',
            'message' => 'General inquiry.',
        ])->assertRedirect('/en/contact');

        $this->actingAs(User::factory()->create())->get($queue)->assertForbidden();
        $this->actingAs($this->admin())->get($queue)->assertOk()
            ->assertSee('Pending Supplier Requests')
            ->assertSee($application['company'])
            ->assertDontSee('General Inquiry Contact');
        $this->patch('/en/website-inquiries/1?view=supplier-requests', ['status' => 'in_progress'])
            ->assertRedirect($queue);
        $this->get($queue)->assertOk()->assertDontSee($application['company']);
        $this->get('/en/website-inquiries')->assertOk()->assertSee($application['company']);
    }

    public function test_guest_can_request_one_quote_for_multiple_catalogue_categories(): void
    {
        $categories = config('homepage.sections.categories');
        $keys = array_map(HomepageContent::categoryKey(...), [$categories[0], $categories[2]]);
        $this->get('/en/request-quote?'.http_build_query(['categories' => $keys]))
            ->assertOk()
            ->assertSee('Selected categories')
            ->assertSee('Send quote request')
            ->assertSee($keys[0]);

        $request = [
            'company' => 'Example Company',
            'name' => 'Contact Person',
            'email' => 'buyer@example.test',
            'phone' => '+966500000000',
            'message' => 'Please quote 250 cartons.',
        ];

        $this->post('/inquiries/quote', $request + ['categories' => ['invalid']])->assertSessionHasErrors('categories.0');
        $this->post('/inquiries/quote', $request + ['categories' => $keys])->assertRedirect('/en/request-quote');
        $this->assertDatabaseHas('website_inquiries', [
            'type' => 'quote',
            'message' => "Selected categories\n• Plastic Products\n• Packaging Materials\n\nPlease quote 250 cartons.",
        ]);
        $this->actingAs($this->admin())->get('/en/website-inquiries')
            ->assertOk()
            ->assertSee('Request a Quote')
            ->assertSee('Please quote 250 cartons.');
    }

    public function test_buying_list_prefills_the_quote_without_creating_an_inquiry(): void
    {
        $list = "Shipping cartons — 250\nPacking tape — 40";
        $this->get('/en/categories')->assertOk()->assertSee('Get a quote from your buying list')->assertSee('/quote-draft');
        $this->from('/')->post('/quote-draft', ['purchase_list' => str_repeat('a', 4001)])
            ->assertSessionHasErrors(['purchase_list'], null, 'quoteDraft');

        $this->post('/quote-draft', ['purchase_list' => $list])
            ->assertRedirect('/en/request-quote#quote-request-form');
        $this->get('/en/request-quote')->assertOk()->assertSee($list)->assertSee('Send quote request');
        $this->assertDatabaseCount('website_inquiries', 0);
    }

    public function test_quote_brief_carries_categories_and_buying_list_into_one_draft(): void
    {
        $key = HomepageContent::categoryKey(config('homepage.sections.categories.0'));
        $destination = route('request-quote', ['categories' => [$key]]);

        $this->from('/categories')->post('/quote-draft', [])
            ->assertSessionHasErrors(['purchase_list'], null, 'quoteDraft');
        $this->post('/quote-draft', ['categories' => [$key]])
            ->assertRedirect($destination.'#quote-request-form');
        $this->post('/quote-draft', ['categories' => [$key], 'purchase_list' => '250 shipping cartons'])
            ->assertRedirect($destination.'#quote-request-form');
        $this->get($destination)->assertOk()
            ->assertSee('Selected categories')
            ->assertSee('Plastic Products')
            ->assertSee('250 shipping cartons');
        $this->assertDatabaseCount('website_inquiries', 0);
    }

    public function test_guest_registration_from_a_saved_buying_list_retains_the_quote_after_verification(): void
    {
        app()->instance('env', 'local');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        \Illuminate\Support\Facades\Mail::fake();
        $registration = route('register', ['from' => 'quote']);
        $this->get('/en/categories')->assertOk()->assertSee('Save list & register')
            ->assertSee('data-register-url="'.$registration.'"', false);
        $this->get($registration)->assertOk()->assertSee('action="'.$registration.'"', false);
        $this->post($registration, [
            'name' => 'Quote Buyer',
            'company' => 'Example Company',
            'email' => 'quote-buyer@example.test',
            'password' => 'ExamplePassword123',
            'password_confirmation' => 'ExamplePassword123',
            'terms' => '1',
        ])->assertRedirect(route('buyer.verification.show'));
        $code = \App\Models\BuyerRegistrationVerification::findOrFail(auth()->id())->local_code;
        $this->post('/en/verify-registration', ['otp' => $code])->assertRedirect('/en/dashboard');
        $this->get('/en/dashboard')->assertOk()->assertSee('Continue your quote request')
            ->assertSee(route('categories', ['resume' => 'quote']).'#quote-brief');
        $this->get('/en/categories?resume=quote')->assertOk()
            ->assertSee('data-resume-list', false)
            ->assertDontSee('data-register-url', false);
    }

    public function test_catalogue_quote_can_be_sent_without_leaving_categories(): void
    {
        $quote = [
            'quote_source' => 'catalogue',
            'categories' => [HomepageContent::categoryKey(config('homepage.sections.categories.0'))],
            'company' => 'Example Company',
            'name' => 'Contact Person',
            'email' => 'buyer@example.test',
            'phone' => '+966500000000',
            'message' => '250 shipping cartons',
        ];

        $this->post('/inquiries/quote', array_replace($quote, ['phone' => 'invalid']))
            ->assertRedirect('/en/categories')->assertSessionHasErrors('phone');
        $this->get('/en/categories')->assertOk()
            ->assertSee('data-reopen', false)
            ->assertSee('250 shipping cartons')
            ->assertSee('value="buyer@example.test"', false);
        $this->assertDatabaseCount('website_inquiries', 0);

        $this->post('/inquiries/quote', $quote)->assertRedirect('/en/categories')->assertSessionHas('success');
        $this->assertDatabaseHas('website_inquiries', [
            'type' => 'quote',
            'message' => "Selected categories\n• Plastic Products\n\n250 shipping cartons",
        ]);
    }
}
