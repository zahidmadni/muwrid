<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductApprovalSetting extends Model
{
    public $incrementing = false;

    protected $guarded = [];

    protected $attributes = [
        'rules' => '{}',
        'admin_auto_approve' => true,
        'admin_auto_publish' => true,
        'require_stock' => false,
    ];

    protected function casts(): array
    {
        return [
            'rules' => 'array', 'admin_auto_approve' => 'boolean', 'admin_auto_publish' => 'boolean', 'require_stock' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return static::find(1) ?? new self(['id' => 1]);
    }
}
