<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPackageChallenge extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $hidden = ['digest', 'nonce', 'encrypted_code', 'otp_code'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'attempts' => 'integer', 'encrypted_code' => 'encrypted'];
    }

    public function scopeForWorkspace(Builder $query, User $user, Company $company): Builder
    {
        return $query->where('user_id', $user->id)->where('company_id', $company->id);
    }
}
