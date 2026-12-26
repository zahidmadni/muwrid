<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketplaceBanner;
use App\Services\UploadStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MarketplaceBannerController extends Controller
{
    private const IMAGES = ['image', 'mobile_image'];

    public function index(): View
    {
        return view('admin.marketplace-banners', ['banners' => $this->rows()]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->save($request, new MarketplaceBanner);

        return $this->list(201);
    }

    public function update(Request $request, MarketplaceBanner $banner): JsonResponse
    {
        $this->save($request, $banner);

        return $this->list();
    }

    public function updateStatus(Request $request, MarketplaceBanner $banner): JsonResponse
    {
        $banner->update($request->validate(['active' => ['required', 'boolean']]));

        return $this->list();
    }

    public function reorder(Request $request): JsonResponse
    {
        $order = $request->validate([
            'order' => ['required', 'array', 'list'],
            'order.*' => ['required', 'integer', 'distinct'],
        ])['order'];

        DB::transaction(function () use ($order) {
            $banners = MarketplaceBanner::query()->lockForUpdate()->get()->keyBy('id');
            if (count($order) !== $banners->count() || $banners->keys()->diff($order)->isNotEmpty()) {
                throw ValidationException::withMessages(['order' => __('marketplace-banners.order_changed')]);
            }
            foreach ($order as $index => $id) {
                $banners[$id]->update(['position' => $index + 1]);
            }
        });

        return $this->list();
    }

    public function destroy(MarketplaceBanner $banner): JsonResponse
    {
        $banner->delete();
        foreach (self::IMAGES as $field) {
            UploadStorage::delete($banner->$field);
        }

        return $this->list();
    }

    private function save(Request $request, MarketplaceBanner $banner): void
    {
        $request->merge(['link' => MarketplaceBanner::normalizeLink($request->string('link')->toString())]);
        $data = $request->validate([
            'title_en' => ['nullable', 'required_with:title_ar,text_en,text_ar', 'string', 'max:120'],
            'title_ar' => ['nullable', 'required_with:title_en,text_en,text_ar', 'string', 'max:120'],
            'text_en' => ['nullable', 'required_with:text_ar', 'string', 'max:240'],
            'text_ar' => ['nullable', 'required_with:text_en', 'string', 'max:240'],
            'button_en' => ['nullable', 'required_with:button_ar', 'string', 'max:40'],
            'button_ar' => ['nullable', 'required_with:button_en', 'string', 'max:40'],
            'link' => ['nullable', 'required_with:button_en,button_ar', 'string', 'max:500', $this->linkRule(...)],
            'image' => [$banner->exists ? 'nullable' : 'required', 'mimes:jpg,jpeg,png,webp', 'image', 'max:4096', 'dimensions:min_width=1200,min_height=300'],
            'mobile_image' => ['nullable', 'mimes:jpg,jpeg,png,webp', 'image', 'max:4096', 'dimensions:min_width=600,min_height=300'],
            'remove_mobile_image' => ['sometimes', 'boolean'],
            'active' => ['required', 'boolean'],
        ], [
            'required_with' => __('marketplace-banners.both_languages'),
            'link.required_with' => __('marketplace-banners.button_needs_link'),
            'image.required' => __('marketplace-banners.image_required'),
            'image.dimensions' => __('marketplace-banners.image_too_small', ['size' => '1200 × 300']),
            'mobile_image.dimensions' => __('marketplace-banners.image_too_small', ['size' => '600 × 300']),
        ]);

        $removeMobile = (bool) ($data['remove_mobile_image'] ?? false);
        unset($data['image'], $data['mobile_image'], $data['remove_mobile_image']);
        $uploads = [];

        try {
            foreach (self::IMAGES as $field) {
                if ($request->hasFile($field)) {
                    $uploads[$field] = $this->uploadToCdn($request, $field);
                }
            }
            if ($removeMobile && ! isset($uploads['mobile_image'])) {
                $data['mobile_image'] = null;
            }

            $replaced = DB::transaction(function () use ($banner, $data, $uploads) {
                if ($banner->exists) {
                    $banner = MarketplaceBanner::whereKey($banner->id)->lockForUpdate()->firstOrFail();
                } else {
                    $banner->position = (int) MarketplaceBanner::query()->lockForUpdate()->max('position') + 1;
                }
                $previous = $banner->only(self::IMAGES);
                $banner->fill([...$data, ...$uploads])->save();

                return array_diff(array_filter($previous), $banner->only(self::IMAGES));
            });
        } catch (\Throwable $exception) {
            foreach ($uploads as $path) {
                UploadStorage::delete($path);
            }
            throw $exception;
        }

        foreach ($replaced as $path) {
            UploadStorage::delete($path);
        }
    }

    /** Banner images live on the CDN only; there is no fallback to local storage. */
    private function uploadToCdn(Request $request, string $field): string
    {
        if (! in_array(config('filesystems.public_image_disk'), ['r2', 's3'], true)) {
            throw ValidationException::withMessages([$field => __('marketplace-banners.cdn_missing')]);
        }

        try {
            return UploadStorage::storePublic($request->file($field), 'marketplace-banners');
        } catch (ValidationException) {
            throw ValidationException::withMessages([$field => __('marketplace-banners.cdn_failed')]);
        }
    }

    private function linkRule(string $attribute, mixed $value, \Closure $fail): void
    {
        $path = preg_match('~^/(?![/\\\\])[^\s\\\\]*$~D', $value);
        $external = preg_match('~^https://[^\s\\\\@]+$~iD', $value) && filter_var($value, FILTER_VALIDATE_URL);
        if (! $path && ! $external) {
            $fail(__('marketplace-banners.link_invalid'));
        }
    }

    private function list(int $status = 200): JsonResponse
    {
        return response()->json(['data' => $this->rows()], $status);
    }

    private function rows(): array
    {
        return MarketplaceBanner::query()->ordered()->get()->map(fn (MarketplaceBanner $banner) => [
            ...$banner->only(['id', 'title_en', 'title_ar', 'text_en', 'text_ar', 'button_en', 'button_ar', 'link', 'active']),
            'href' => $banner->href(),
            'image_url' => UploadStorage::url($banner->image),
            'mobile_image_url' => $banner->mobile_image ? UploadStorage::url($banner->mobile_image) : null,
        ])->all();
    }
}
