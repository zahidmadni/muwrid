<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AdminAction extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['changes' => 'array'];
    }

    public function subject()
    {
        return $this->morphTo();
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function scopeSubscriptionHistory(Builder $query, Company $company): Builder
    {
        return $query->whereMorphedTo('subject', $company)
            ->whereIn('action', ['subscription.updated', 'subscription.renewed', 'subscription.plan_changed'])
            ->with('actor:id,name')
            ->latest('id');
    }

    public static function record(string $action, Model $subject, string $description, array $changes = []): void
    {
        static::create(['actor_id' => auth()->id(), 'action' => $action, 'subject_type' => $subject->getMorphClass(), 'subject_id' => $subject->getKey(), 'description' => $description, 'changes' => $changes]);
    }
}
