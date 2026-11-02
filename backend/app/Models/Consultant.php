<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Consultant extends Model
{
    protected $guarded = [];

    protected $casts = ['bio' => 'array', 'languages' => 'array'];

    protected static function booted(): void
    {
        static::saved(fn (Consultant $c) => $c->user->forceFill(['role' => 'consultant'])->save());
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
