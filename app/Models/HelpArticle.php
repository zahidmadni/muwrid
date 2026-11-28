<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HelpArticle extends Model
{
    protected $fillable = ['help_topic_id', 'title_en', 'title_ar', 'text_en', 'text_ar', 'position', 'published'];

    protected function casts(): array
    {
        return ['published' => 'boolean'];
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(HelpTopic::class, 'help_topic_id');
    }
}
