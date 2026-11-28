<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\HelpContent;
use App\Services\HomepageContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HomepageController extends Controller
{
    public function index(HomepageContent $homepage): View
    {
        return view('admin.homepage.index', $homepage->get());
    }

    public function update(Request $request, HomepageContent $homepage, HelpContent $helpContent): RedirectResponse
    {
        $current = $homepage->get();
        $editLegacyFaqs = ! $helpContent->available();
        $rules = [
            'settings.customers' => ['required', 'string', 'max:20'],
            'settings.products' => ['required', 'string', 'max:20'],
            'settings.delivery' => ['required', 'integer', 'min:1', 'max:999'],
            'settings.email' => ['nullable', 'email', 'max:255'],
            'settings.phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+() .-]{5,40}$/'],
            'settings.whatsapp' => ['nullable', 'regex:/^[1-9][0-9]{6,14}$/'],
            'settings.address_en' => ['nullable', 'string', 'max:500'],
            'settings.address_ar' => ['nullable', 'string', 'max:500'],
            'settings.vat_number' => ['nullable', 'string', 'max:100'],
            'settings.map_url' => ['nullable', 'url:https', 'max:1000'],
            'settings.privacy_url' => ['nullable', 'url:https', 'max:1000'],
            'settings.returns_url' => ['nullable', 'url:https', 'max:1000'],
            'settings.linkedin_url' => ['nullable', 'url:https', 'max:1000'],
            'settings.instagram_url' => ['nullable', 'url:https', 'max:1000'],
            'revision' => ['required', 'integer', 'min:0'],
        ];

        foreach ($current['sections'] as $section => $rows) {
            if ($section === 'faqs' && ! $editLegacyFaqs) {
                continue;
            }
            $prefix = 'sections.'.$section;
            $rules[$prefix] = ['nullable', 'array', 'max:40'];
            $rules[$prefix.'.*.position'] = ['required', 'integer', 'min:0', 'max:999'];
            $rules[$prefix.'.*.remove'] = ['sometimes', 'boolean'];
            $rules[$prefix.'.*.title_en'] = ['nullable', 'string', 'max:180'];
            $rules[$prefix.'.*.title_ar'] = ['nullable', 'string', 'max:180'];
        }

        foreach ($editLegacyFaqs ? ['banners', 'features', 'faqs'] : ['banners', 'features'] as $section) {
            foreach (['en', 'ar'] as $locale) {
                $rules['sections.'.$section.'.*.text_'.$locale] = ['nullable', 'string', 'max:1500'];
            }
        }

        $rules += [
            'sections.banners.*.button_en' => ['nullable', 'string', 'max:60'],
            'sections.banners.*.button_ar' => ['nullable', 'string', 'max:60'],
            'sections.banners.*.link' => ['nullable', 'string', 'max:500', 'regex:~^(?:https://[^\s]+|/(?!/)[^\s\\\\]*|#[a-zA-Z0-9_-]+)$~D'],
            'sections.banners.*.active' => ['sometimes', 'boolean'],
            'sections.banners.*.desktop_image' => ['nullable', 'mimes:jpg,jpeg,png,webp', 'image', 'max:4096'],
            'sections.banners.*.mobile_image' => ['nullable', 'mimes:jpg,jpeg,png,webp', 'image', 'max:4096'],
            'sections.categories.*.image' => ['nullable', 'mimes:jpg,jpeg,png,webp', 'image', 'max:4096'],
            'sections.categories.*.art' => ['nullable', Rule::in(HomepageContent::CATEGORY_ART)],
        ];

        $validated = $request->validate($rules);
        $hasFaqChanges = $editLegacyFaqs && array_key_exists('faqs', $validated['sections'] ?? []);
        $revision = (int) $validated['revision'];
        $homepage->checkRevision($revision === $current['revision']);

        $sections = [];
        foreach ($current['sections'] as $section => $existing) {
            if ($section === 'faqs' && ! $hasFaqChanges) {
                $sections[$section] = $existing;
                continue;
            }

            $sections[$section] = [];
            foreach ($validated['sections'][$section] ?? [] as $index => $row) {
                if (! empty($row['remove']) || (empty($row['title_en']) && empty($row['title_ar']))) {
                    continue;
                }
                if (empty($row['title_en']) || empty($row['title_ar'])) {
                    throw ValidationException::withMessages([
                        "sections.$section.$index.title_en" => __('Enter both English and Arabic titles.'),
                    ]);
                }
                unset($row['remove']);
                if ($section === 'faqs') {
                    $row += array_intersect_key($existing[$index] ?? [], array_flip(['topic', 'active']));
                }
                if ($section === 'banners') {
                    $row['active'] = (bool) ($row['active'] ?? false);
                }
                $sections[$section][$index] = $row;
            }
        }

        $uploads = [];
        try {
            foreach (['banners' => ['desktop_image', 'mobile_image'], 'categories' => ['image']] as $section => $fields) {
                foreach ($sections[$section] as $index => &$row) {
                    foreach ($fields as $field) {
                        $file = $row[$field] ?? null;
                        if ($file) {
                            $path = $file->store('homepage', 'public');
                            abort_if($path === false, 500);
                            $uploads[] = $path;
                            $row[$field] = $path;
                        } else {
                            $row[$field] = $current['sections'][$section][$index][$field] ?? null;
                        }
                    }
                }
                unset($row);
            }

            foreach ($sections as $section => &$rows) {
                if ($section === 'faqs' && ! $hasFaqChanges) {
                    continue;
                }
                usort($rows, fn ($first, $second) => $first['position'] <=> $second['position']);
            }
            unset($rows);

            $current['settings'] = $validated['settings'];
            $current['sections'] = $sections;
            $homepage->save($current, $revision);
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($uploads);
            throw $exception;
        }

        return to_route('admin.homepage.index')->with('success', 'Homepage updated.');
    }

    public function inquiries(): View
    {
        return view('admin.homepage.inquiries', [
            'inquiries' => DB::table('website_inquiries')->latest('id')->paginate(25),
        ]);
    }

    public function updateInquiry(Request $request, int $inquiry): RedirectResponse
    {
        $request->validate(['status' => ['required', Rule::in(array_keys(HomepageContent::STATUSES))]]);
        abort_unless(DB::table('website_inquiries')->where('id', $inquiry)->exists(), 404);
        DB::table('website_inquiries')->where('id', $inquiry)->update([
            'status' => $request->input('status'),
            'updated_at' => now(),
        ]);

        return to_route('admin.homepage.inquiries')->with('success', 'Inquiry status updated.');
    }
}
