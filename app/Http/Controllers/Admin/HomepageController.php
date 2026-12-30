<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\UploadStorage;
use App\Services\HomepageContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HomepageController extends Controller
{
    public function index(HomepageContent $homepage): View
    {
        $section = request()->route('section', 'business');
        abort_unless(in_array($section, ['business', 'banners', 'categories', 'features', 'steps'], true), 404);

        return view('admin.homepage.index', $homepage->get() + ['activeSection' => $section]);
    }

    public function update(Request $request, HomepageContent $homepage): RedirectResponse|JsonResponse
    {
        $current = $homepage->get();
        $activeSection = $request->route('section');
        $allowedSections = ['business', 'banners', 'categories', 'features', 'steps'];
        $rules = [
            'revision' => ['required', 'integer', 'min:0'],
        ];

        abort_unless(in_array($activeSection, $allowedSections, true), 404);

        if ($activeSection === 'banners' && $request->input('sort_action') === 'order') {
            $validated = $request->validate($rules + [
                'order' => ['required', 'array', 'list', 'max:40'],
                'order.*' => ['required', 'integer', 'min:0', 'distinct'],
            ]);
            $revision = (int) $validated['revision'];
            $homepage->checkRevision($revision === $current['revision']);

            $banners = $current['sections']['banners'];
            $order = $validated['order'];
            if (count($order) !== count($banners) || array_diff($order, array_keys($banners))) {
                throw ValidationException::withMessages([
                    'order' => __('dashboard.banner_order_changed_reload_and_try_again'),
                ]);
            }

            $current['sections']['banners'] = [];
            foreach ($order as $position => $key) {
                $banner = $banners[$key];
                $banner['position'] = $position + 1;
                $current['sections']['banners'][] = $banner;
            }
            $homepage->save($current, $revision);

            return response()->json(['revision' => $revision + 1]);
        }

        if ($activeSection === 'business') {
            $rules += [
                'settings.customers' => ['required', 'string', 'max:20'],
                'settings.products' => ['required', 'string', 'max:20'],
                'settings.delivery' => ['required', 'integer', 'min:1', 'max:999'],
                'settings.email' => ['nullable', 'email', 'max:255'],
                'settings.phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+() .-]{5,40}$/'],
                'settings.whatsapp' => ['nullable', 'regex:/^[1-9][0-9]{6,14}$/'],
                'settings.address_en' => ['nullable', 'string', 'max:500'],
                'settings.address_ar' => ['nullable', 'string', 'max:500'],
                'settings.vat_number' => ['nullable', 'string', 'max:100'],
                'settings.legal_name_en' => ['nullable', 'string', 'max:120'],
                'settings.legal_name_ar' => ['nullable', 'string', 'max:120'],
                'settings.cr_number' => ['nullable', 'string', 'max:30'],
                'settings.map_url' => ['nullable', 'url:https', 'max:1000'],
                'settings.privacy_url' => ['nullable', 'url:https', 'max:1000'],
                'settings.returns_url' => ['nullable', 'url:https', 'max:1000'],
                'settings.linkedin_url' => ['nullable', 'url:https', 'max:1000'],
                'settings.instagram_url' => ['nullable', 'url:https', 'max:1000'],
            ];
        } elseif (in_array($activeSection, ['banners', 'categories', 'features', 'steps'], true)) {
            $prefix = 'sections.'.$activeSection;
            $rules[$prefix] = ['nullable', 'array', 'max:40'];
            $rules[$prefix.'.*.position'] = ['required', 'integer', 'min:0', 'max:999'];
            $rules[$prefix.'.*.remove'] = ['sometimes', 'boolean'];
            $rules[$prefix.'.*.title_en'] = ['nullable', 'string', 'max:180'];
            $rules[$prefix.'.*.title_ar'] = ['nullable', 'string', 'max:180'];
            if (in_array($activeSection, ['banners', 'features'], true)) {
                foreach (['en', 'ar'] as $locale) {
                    $rules[$prefix.'.*.text_'.$locale] = ['nullable', 'string', 'max:1500'];
                }
            }
            if ($activeSection === 'banners') {
                $rules += [
                    $prefix.'.*.button_en' => ['nullable', 'string', 'max:60'],
                    $prefix.'.*.button_ar' => ['nullable', 'string', 'max:60'],
                    $prefix.'.*.link' => ['nullable', 'string', 'max:500', 'regex:~^(?:https://[^\s]+|/(?!/)[^\s\\\\]*|#[a-zA-Z0-9_-]+)$~D'],
                    $prefix.'.*.active' => ['sometimes', 'boolean'],
                    $prefix.'.*.desktop_image' => ['nullable', 'mimes:jpg,jpeg,png,webp', 'image', 'max:4096'],
                    $prefix.'.*.mobile_image' => ['nullable', 'mimes:jpg,jpeg,png,webp', 'image', 'max:4096'],
                ];
            } elseif ($activeSection === 'categories') {
                $rules += [
                    $prefix.'.*.image' => ['nullable', 'mimes:jpg,jpeg,png,webp', 'image', 'max:4096'],
                    $prefix.'.*.art' => ['nullable', Rule::in(HomepageContent::CATEGORY_ART)],
                ];
            }
        }

        $validated = $request->validate($rules);
        $revision = (int) $validated['revision'];
        $homepage->checkRevision($revision === $current['revision']);

        $sections = $current['sections'];
        if ($activeSection !== 'business') {
            $sections[$activeSection] = [];
            foreach ($validated['sections'][$activeSection] ?? [] as $index => $row) {
                if (! empty($row['remove']) || (empty($row['title_en']) && empty($row['title_ar']))) {
                    continue;
                }
                if (empty($row['title_en']) || empty($row['title_ar'])) {
                    throw ValidationException::withMessages([
                        "sections.$activeSection.$index.title_en" => __('Enter both English and Arabic titles.'),
                    ]);
                }
                unset($row['remove']);
                if ($activeSection === 'banners') {
                    $row['active'] = (bool) ($row['active'] ?? false);
                }
                $sections[$activeSection][$index] = $row;
            }
        }

        $uploads = [];
        try {
            foreach (['banners' => ['desktop_image', 'mobile_image'], 'categories' => ['image']] as $section => $fields) {
                foreach ($sections[$section] as $index => &$row) {
                    foreach ($fields as $field) {
                        $file = $row[$field] ?? null;
                        if ($file instanceof UploadedFile) {
                            $path = UploadStorage::storePublic($file, 'homepage');
                            $uploads[] = $path;
                            $row[$field] = $path;
                        } elseif (! is_string($file) || $file === '') {
                            $row[$field] = $current['sections'][$section][$index][$field] ?? null;
                        }
                    }
                }
                unset($row);
            }

            if ($activeSection === 'business') {
                $current['settings'] = $validated['settings'];
            } else {
                usort($sections[$activeSection], fn ($first, $second) => $first['position'] <=> $second['position']);
            }
            $current['sections'] = $sections;
            $homepage->save($current, $revision);
        } catch (\Throwable $exception) {
            foreach ($uploads as $path) {
                UploadStorage::delete($path);
            }
            throw $exception;
        }

        return to_route('admin.homepage.index', ['section' => $activeSection])->with('success', 'Homepage updated.');
    }

    public function inquiries(Request $request): View
    {
        $pendingSuppliers = $request->query('view') === 'supplier-requests';
        $query = DB::table('website_inquiries');
        if ($pendingSuppliers) {
            $query->where('type', 'supplier')->where('status', 'new');
        }

        return view('admin.homepage.inquiries', [
            'inquiries' => $query->latest('id')->paginate(25)->withQueryString(),
            'pendingSuppliers' => $pendingSuppliers,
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

        $view = $request->query('view') === 'supplier-requests' ? ['view' => 'supplier-requests'] : [];

        return to_route('admin.homepage.inquiries', $view)->with('success', 'Inquiry status updated.');
    }
}
