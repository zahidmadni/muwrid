<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorReturnFile extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['path'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isImage(): bool
    {
        return (bool) preg_match('/\.(jpe?g|png|webp|gif|heic|heif)$/i', $this->name);
    }
}
