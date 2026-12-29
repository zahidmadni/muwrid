<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class PaymentMethod extends Model
{
    protected $fillable = ['code', 'name_en', 'name_ar', 'is_default', 'tabby', 'tamara'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'tabby' => 'boolean', 'tamara' => 'boolean'];
    }

    public static function defaultCode(): ?string
    {
        return static::where('is_default', true)->value('code');
    }

    public function makeDefault(): void
    {
        DB::transaction(function () {
            // Locking every row keeps two admins from leaving two defaults.
            static::query()->lockForUpdate()->get();
            static::whereKeyNot($this->id)->where('is_default', true)->update(['is_default' => false]);
            static::whereKey($this->id)->update(['is_default' => true]);
        });
        $this->refresh();
    }

    public function name(): string
    {
        return app()->isLocale('ar') ? $this->name_ar : $this->name_en;
    }
}
