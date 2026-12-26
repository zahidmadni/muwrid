<?php

namespace App\Models;

use App\Services\UploadStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MarketplaceBanner extends Model
{
    protected $fillable = [
        'title_en', 'title_ar', 'text_en', 'text_ar', 'button_en', 'button_ar',
        'link', 'image', 'mobile_image', 'active', 'position',
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'position' => 'integer'];
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('id');
    }

    /** Active banners as the marketplace shows them, in the current language. */
    public static function forMarketplace(): array
    {
        $locale = app()->isLocale('ar') ? 'ar' : 'en';

        return static::query()->where('active', true)->ordered()->get()->map(fn (self $banner) => [
            'id' => $banner->id,
            'title' => $banner->{'title_'.$locale},
            'text' => $banner->{'text_'.$locale},
            'button' => $banner->{'button_'.$locale},
            'href' => $banner->href(),
            'external' => $banner->isExternal(),
            'image' => UploadStorage::url($banner->image),
            'mobileImage' => $banner->mobile_image ? UploadStorage::url($banner->mobile_image) : null,
        ])->all();
    }

    /** Links to this site are saved as a path without the language, so they open in the visitor's language. */
    public static function normalizeLink(?string $link): ?string
    {
        $link = trim($link ?? '');
        if ($link === '') {
            return null;
        }

        $url = parse_url($link);
        $hosts = [request()->getHost(), parse_url((string) config('app.url'), PHP_URL_HOST)];
        if (isset($url['host']) && ! isset($url['user']) && in_array(strtolower($url['scheme'] ?? ''), ['http', 'https'], true)
            && in_array(strtolower($url['host']), $hosts, true)) {
            $link = ($url['path'] ?? '/')
                .(isset($url['query']) ? '?'.$url['query'] : '')
                .(isset($url['fragment']) ? '#'.$url['fragment'] : '');
        }

        if (str_starts_with($link, '/')) {
            $link = preg_replace('~^/(?:'.implode('|', config('localization.supported')).')(?=[/?#]|$)~', '', $link);
            $link = str_starts_with($link, '/') ? $link : '/'.$link;
        }

        return $link;
    }

    public function isExternal(): bool
    {
        return $this->link !== null && ! str_starts_with($this->link, '/');
    }

    public function href(): ?string
    {
        return $this->link === null || $this->isExternal() ? $this->link : '/'.app()->getLocale().$this->link;
    }
}
