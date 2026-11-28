<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class HomepageContent
{
    public const INQUIRIES = ['contact' => 'Contact Us', 'quote' => 'Request a Quote', 'demo' => 'Request a Demo', 'supplier' => 'Register as Supplier'];

    public const INQUIRY_ROUTES = ['contact' => 'contact', 'quote' => 'request-quote', 'demo' => 'request-demo', 'supplier' => 'register-as-supplier'];

    public const STATUSES = ['new' => 'New', 'in_progress' => 'In progress', 'closed' => 'Closed'];

    public const CATEGORY_ART = ['paper', 'coffee', 'cleaner', 'pens', 'water', 'tissue', 'notebook', 'box', 'shield', 'grid', 'building'];

    public static function categoryKey(array $category): string
    {
        return hash('sha256', $category['title_en']."\0".$category['title_ar']);
    }

    public function get(): array
    {
        $defaults = config('homepage') + ['revision' => 0];
        if (! Schema::hasTable('homepage_content')) {
            return $defaults;
        }

        $stored = DB::table('homepage_content')->where('id', 1)->first();

        if (! $stored) {
            return $defaults;
        }

        $content = json_decode($stored->content, true, flags: JSON_THROW_ON_ERROR);
        $content['settings'] += $defaults['settings'];
        $content['sections'] += $defaults['sections'];

        return $content + ['revision' => (int) $stored->revision];
    }

    public function save(array $content, int $revision): void
    {
        unset($content['revision']);
        $payload = [
            'content' => json_encode($content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'revision' => $revision + 1,
        ];
        $table = DB::table('homepage_content');
        $updated = $revision === 0
            ? $table->insertOrIgnore(['id' => 1] + $payload)
            : $table->where('id', 1)->where('revision', $revision)->update($payload);
        $this->checkRevision($updated === 1);
    }

    public function checkRevision(bool $matches): void
    {
        if (! $matches) {
            throw ValidationException::withMessages(['revision' => __('Homepage content changed. Reload before saving.')]);
        }
    }
}
