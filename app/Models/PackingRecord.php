<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PackingRecord extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['photo_path'];

    protected $casts = ['packed_at' => 'datetime'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function packer()
    {
        return $this->belongsTo(User::class, 'packed_by');
    }
}
