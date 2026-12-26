<?php

namespace App\Http\Controllers;

use App\Services\UploadStorage;
use App\Services\HomepageContent;
use App\Services\HelpContent;
use App\Services\PublicPricing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HomepageController extends Controller
{
    private const INDUSTRY_EMPLOYEE_RANGES = ['1–10', '11–50', '51–200', '201–500', '501+'];

    private const INDUSTRY_BRANCH_RANGES = ['1', '2–5', '6–10', '11–25', '26+'];

    public function show(Request $request, HomepageContent $homepage, PublicPricing $pricing, HelpContent $helpContent): View|RedirectResponse
    {
        $requested = $request->query('inquiry');
        if (is_string($requested) && isset(HomepageContent::INQUIRY_ROUTES[$requested])) {
            return to_route(HomepageContent::INQUIRY_ROUTES[$requested], $request->only('categories'));
        }

        $content = $homepage->get();
        $content['sections']['banners'] = array_values(array_filter($content['sections']['banners'], fn ($banner) => $banner['active']));
        $content['sections']['faqs'] = $helpContent->publishedArticles($content);

        return view('welcome', $content + [
            'inquiry' => 'contact',
            'quoteCategories' => [],
            'pricingPlans' => $pricing->plans(),
        ]);
    }

    public function section(Request $request, HomepageContent $homepage, HelpContent $helpContent): View
    {
        $content = $homepage->get();
        $page = $request->route()->getName();
        if ($page === 'faq') {
            $content['sections']['faqs'] = $helpContent->publishedArticles($content);
        }

        return view('public.'.$page, $content + ['quoteCategories' => $this->selectedCategories($request, $content)]);
    }

    /** Terms, privacy and return policy share one view. The route name is the language file. */
    public function legal(Request $request, HomepageContent $homepage): View
    {
        return view('terms', $homepage->get() + ['document' => $request->route()->getName()]);
    }

    public function help(Request $request, HomepageContent $homepage, HelpContent $helpContent): View|JsonResponse
    {
        $content = $homepage->get();
        $help = $helpContent->get($content);
        $locale = app()->getLocale();
        $topics = array_map(fn (array $topic) => ['label' => $topic['label_'.$locale]], $help['topics']);
        $allFaqs = $helpContent->publishedArticles($content)
            ->filter(fn (array $faq) => isset($topics[$faq['topic']]))
            ->groupBy('topic');
        $faqs = $allFaqs;
        $requested = $request->query('q');
        $query = is_string($requested) && mb_check_encoding($requested, 'UTF-8')
            ? Str::limit(Str::squish($requested), 100, '') : '';

        if ($query !== '') {
            $normalize = static fn (string $text) => Str::lower(preg_replace('/[\p{Mn}ـ]/u', '', $text) ?? $text);
            $terms = str($normalize($query))->explode(' ')->filter(fn (string $term) => $term !== '');
            $faqs = $allFaqs->map(function ($items, string $topicId) use ($terms, $locale, $normalize, $topics) {
                return $items->filter(function (array $faq) use ($terms, $locale, $normalize, $topics, $topicId) {
                    $text = $normalize(implode(' ', [$topics[$topicId]['label'], $faq['title_'.$locale], $faq['text_'.$locale] ?? '']));
                    return $terms->every(fn (string $term) => str_contains($text, $term));
                });
            })->filter(fn ($items) => $items->isNotEmpty());
        }

        $vuePage = [
            'heading' => $help['heading_'.$locale],
            'intro' => $help['intro_'.$locale],
            'image' => $help['image'] ? UploadStorage::url($help['image']) : asset('images/mawrid-help-team.webp'),
            'query' => $query,
            'topics' => collect($topics)->map(fn (array $topic, string $id) => ['id' => $id, 'label' => $topic['label']])->values(),
            'articles' => $faqs->flatMap(fn ($items, string $topicId) => $items->map(fn (array $faq) => [
                'id' => $faq['id'], 'topic' => $topicId,
                'title' => $faq['title_'.$locale], 'text' => $faq['text_'.$locale] ?? '',
            ]))->values(),
            'contactUrl' => route('contact'),
            'whatsapp' => $content['settings']['whatsapp'] ?? '',
            'email' => $content['settings']['email'] ?? '',
            'labels' => [
                'search' => __('Search help'), 'placeholder' => __('Try delivery, quotes or orders'),
                'submit' => __('Search'), 'clear' => __('Clear search'), 'results' => __('answers'), 'searching' => __('Searching help'),
                'resultsFor' => __('Results for'), 'topics' => __('Help topics'),
                'contactTitle' => __('Still have a question?'), 'contact' => __('Contact Us'),
                'whatsapp' => __('Chat on WhatsApp'), 'email' => __('Email support'),
                'empty' => __('No matching answers. Try another search or contact us.'),
            ],
        ];

        if ($request->expectsJson()) {
            return response()->json($vuePage);
        }

        return view('public.help', compact('vuePage', 'topics', 'faqs', 'query', 'locale', 'help') + $content);
    }

    public function contact(Request $request, HomepageContent $homepage, PublicPricing $pricing): View
    {
        $content = $homepage->get();
        $inquiry = $request->route('inquiry');
        if ($inquiry === 'supplier') {
            return view('public.supplier-registration', $content);
        }

        $package = $request->query('package');
        $plan = $inquiry === 'contact' && is_string($package)
            ? $pricing->plans()->get($package) : null;

        return view('public.contact', $content + [
            'inquiry' => $inquiry,
            'packageMessage' => $plan ? (app()->isLocale('ar') ? 'أود الاستفسار عن باقة '.$plan->name_ar.'.' : 'I am interested in the '.$plan->name_en.' package.') : '',
            'quoteCategories' => $this->selectedCategories($request, $content),
        ]);
    }

    public function industry(Request $request, HomepageContent $homepage): View
    {
        $sector = $request->route('sector');
        $guide = config('buying-guides.'.$sector);
        $content = $homepage->get() + [
            'industry' => $sector,
            'industryLabel' => $guide[app()->getLocale()]['label'],
            'employeeRanges' => self::INDUSTRY_EMPLOYEE_RANGES,
            'branchRanges' => self::INDUSTRY_BRANCH_RANGES,
        ];

        $operations = $this->industryOperations($sector);
        if ($operations) {
            $operation = $request->old('operation', $request->query('operation'));
            $view = $sector === 'hospitality' ? 'public.travel-hospitality' : 'public.industry';

            return view($view, $content + [
                'guide' => $guide,
                'industryPage' => config('industry-pages.'.$sector),
                'operations' => $operations,
                'selectedOperation' => is_string($operation) && isset($operations[$operation]) ? $operation : null,
            ]);
        }

        return view('public.industries', $content + [
            'guides' => [$sector => $guide],
        ]);
    }

    private function industryOperations(string $sector): array
    {
        return $sector === 'hospitality'
            ? config('hospitality-operations')
            : config('industry-pages.'.$sector.'.operations', []);
    }

    private function selectedCategories(Request $request, array $content): array
    {
        $categories = collect($content['sections']['categories'])->keyBy(HomepageContent::categoryKey(...));
        $requested = $request->old('categories', $request->query('categories', []));

        return $categories->only(array_filter((array) $requested, 'is_string'))->all();
    }

    public function pricing(Request $request, HomepageContent $homepage, PublicPricing $pricing): View|RedirectResponse
    {
        $plans = $pricing->plans();

        $package = $request->query('package');
        if (is_string($package) && isset($plans[$package])) {
            return redirect(route('contact', ['package' => $package]).'#mawrid-inquiry-slot');
        }

        return view('pricing', $homepage->get() + [
            'plans' => $plans,
            'comparison' => $pricing->comparison($plans),
            'addOnGroups' => $pricing->addOns(),
        ]);
    }

    public function draftQuote(Request $request, HomepageContent $homepage): RedirectResponse
    {
        $categories = collect($homepage->get()['sections']['categories'])->keyBy(HomepageContent::categoryKey(...));
        $draft = $request->validateWithBag('quoteDraft', [
            'purchase_list' => ['required_without:categories', 'nullable', 'string', 'max:4000'],
            'categories' => ['sometimes', 'array', 'max:40'],
            'categories.*' => ['required', 'string', 'distinct', Rule::in($categories->keys()->all())],
        ]);

        $selection = empty($draft['categories']) ? [] : ['categories' => $draft['categories']];
        return redirect(route('request-quote', $selection).'#quote-request-form')
            ->withInput(['message' => $draft['purchase_list'] ?? '']);
    }

    public function industryInquiry(Request $request): RedirectResponse
    {
        $sector = $request->route('sector');
        $guide = config('buying-guides.'.$sector);
        $destination = route('industries.'.$sector).'#lets-talk';
        $operations = $this->industryOperations($sector);
        $usesBrief = $operations !== [];
        $supplies = array_merge([], ...array_column($operations, 'supplies'));
        $sizeRule = $usesBrief ? ['sometimes', 'required'] : ['required'];
        $validator = Validator::make($request->all(), [
            'industry' => ['sometimes', 'required', 'string', Rule::in([$sector])],
            'name' => ['required', 'string', 'max:120'],
            'company' => ['required', 'string', 'max:160'],
            'employee_range' => [...$sizeRule, 'string', Rule::in(self::INDUSTRY_EMPLOYEE_RANGES)],
            'branch_range' => [...$sizeRule, 'string', Rule::in(self::INDUSTRY_BRANCH_RANGES)],
            'email' => ['required', 'email', 'max:255'],
            'phone' => [$usesBrief ? 'nullable' : 'required', 'string', 'max:40', 'regex:/^[0-9+() .-]{5,40}$/'],
            'supplies' => $usesBrief ? ['sometimes', 'array', 'list', 'max:'.count($supplies)] : ['exclude'],
            'supplies.*' => $usesBrief ? ['required', 'string', 'distinct:strict', Rule::in($supplies)] : ['exclude'],
            'message' => $usesBrief ? ['nullable', 'string', 'max:1200'] : ['exclude'],
            'operation' => ['nullable', 'string', Rule::in(array_keys($operations))],
        ]);
        if ($validator->fails()) {
            throw (new \Illuminate\Validation\ValidationException($validator))->redirectTo($destination);
        }

        $details = $validator->validated();
        $message = [$details['message'] ?? null];
        if (!empty($details['supplies'])) {
            $separator = app()->getLocale() === 'ar' ? '، ' : ', ';
            $message[] = __('Requested supplies').' '.implode($separator, array_map('__', $details['supplies']));
        }
        if (isset($details['employee_range'])) {
            $message[] = __('Number of employees').' '.$details['employee_range'];
        }
        if (isset($details['branch_range'])) {
            $message[] = __('Number of branches').' '.$details['branch_range'];
        }
        if (!empty($details['operation'])) {
            $message[] = __('Operation').' '.__($operations[$details['operation']]['label']);
        }
        $this->recordInquiry('contact', Arr::only($details, ['name', 'company', 'email', 'phone']) + [
            'business_type' => $guide['en']['label'],
            'message' => implode("\n", array_filter($message, fn ($line) => $line !== null)),
        ]);

        return redirect($destination)->with('success', 'Thank you. The Mawrid team has received your inquiry.');
    }

    public function submit(Request $request, string $type, HomepageContent $homepage): RedirectResponse
    {
        $business = $type !== 'contact' ? 'required' : 'nullable';
        $rules = [
            'company' => [$business, 'string', 'max:160'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => [$business, 'string', 'max:40', 'regex:/^[0-9+() .-]{5,40}$/'],
            'business_type' => [$type === 'demo' ? 'required' : 'nullable', 'string', 'max:120'],
            'employees' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'message' => ['required', 'string', 'max:4000'],
        ];

        if ($type === 'quote') {
            $categories = collect($homepage->get()['sections']['categories'])->keyBy(HomepageContent::categoryKey(...));
            $rules['categories'] = ['sometimes', 'array', 'max:40'];
            $rules['categories.*'] = ['required', 'string', 'distinct', Rule::in($categories->keys()->all())];
        }

        $fromCatalogue = $type === 'quote' && $request->input('quote_source') === 'catalogue';
        $destination = $fromCatalogue ? route('categories') : route(HomepageContent::INQUIRY_ROUTES[$type]);
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            throw (new \Illuminate\Validation\ValidationException($validator))->redirectTo($destination);
        }

        $details = $validator->validated();
        if ($type === 'quote' && ! empty($details['categories'])) {
            $titles = $categories->only($details['categories'])->pluck('title_'.app()->getLocale())->all();
            $details['message'] = __('Selected categories')."\n• ".implode("\n• ", $titles)."\n\n".$details['message'];
        }
        unset($details['categories']);

        $this->recordInquiry($type, $details);

        return redirect($destination)
            ->with('success', 'Thank you. The Mawrid team has received your inquiry.');
    }

    private function recordInquiry(string $type, array $details): void
    {
        DB::table('website_inquiries')->insert($details + [
            'type' => $type,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
