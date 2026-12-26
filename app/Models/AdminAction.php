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

    /** One customer's own entries, newest first, plus their company's package entries when allowed. */
    public function scopeCustomerActivity(Builder $query, User $customer, bool $withSubscriptions): Builder
    {
        return $query->where(fn (Builder $entries) => $entries
            ->where(fn (Builder $own) => $own->whereMorphedTo('subject', $customer)->where('action', 'like', 'user.%'))
            ->when($withSubscriptions && $customer->company, fn (Builder $all) => $all->orWhere(fn (Builder $company) => $company
                ->whereMorphedTo('subject', $customer->company)->where('action', 'like', 'subscription.%'))))
            ->with('actor:id,name')
            ->latest('id');
    }

    public static function record(string $action, Model $subject, string $description, array $changes = []): void
    {
        static::create(['actor_id' => auth()->id(), 'action' => $action, 'subject_type' => $subject->getMorphClass(), 'subject_id' => $subject->getKey(), 'description' => $description, 'changes' => $changes]);
    }
}
