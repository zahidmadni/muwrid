<?php

namespace App\Models;

use App\Models\Concerns\HasCatalogTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PromotionalOffer extends Model
{
    use HasCatalogTranslations, SoftDeletes;

    public const TYPES = ['percentage', 'fixed', 'special', 'bulk', 'bogo'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'translations' => 'array', 'targets' => 'array', 'audience' => 'array', 'rules' => 'array',
            'starts_at' => 'datetime', 'ends_at' => 'datetime', 'published_at' => 'datetime',
            'enabled' => 'boolean', 'show_badge' => 'boolean', 'priority' => 'integer',
            'usage_limit' => 'integer', 'buyer_limit' => 'integer', 'usage_count' => 'integer',
            'step' => 'integer', 'revision' => 'integer',
        ];
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        $now = now();

        return match ($status) {
            'draft' => $query->whereNull('published_at'),
            'expired' => $query->whereNotNull('published_at')->where('ends_at', '<=', $now),
            'inactive' => $query->whereNotNull('published_at')->where('enabled', false)->where('ends_at', '>', $now),
            'scheduled' => $query->whereNotNull('published_at')->where('enabled', true)->where('starts_at', '>', $now),
            'active' => $query->whereNotNull('published_at')->where('enabled', true)->where('starts_at', '<=', $now)->where('ends_at', '>', $now),
            default => $query,
        };
    }

    public function status(): string
    {
        return match (true) {
            ! $this->published_at => 'draft',
            $this->ends_at->lte(now()) => 'expired',
            ! $this->enabled => 'inactive',
            $this->starts_at->gt(now()) => 'scheduled',
            default => 'active',
        };
    }
}
