<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HelpTopic extends Model
{
    protected $fillable = ['code', 'label_en', 'label_ar', 'position', 'published'];

    protected function casts(): array
    {
        return ['published' => 'boolean'];
    }
}
