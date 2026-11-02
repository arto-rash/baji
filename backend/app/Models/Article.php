<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Article extends Model
{
    protected $guarded = [];

    protected $casts = ['title' => 'array', 'summary' => 'array', 'body' => 'array', 'see_doctor' => 'array'];

    protected static function booted(): void
    {
        static::saving(function (Article $a) {
            $a->search_text = \App\Support\Search::normalize(implode(' ', [...array_values($a->title), ...array_values($a->summary), ...array_values($a->body)]));
        });
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }
}
