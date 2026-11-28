<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HelpPage extends Model
{
    protected $fillable = ['heading_en', 'heading_ar', 'intro_en', 'intro_ar', 'image'];
}
