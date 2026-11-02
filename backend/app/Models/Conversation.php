<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    protected $guarded = [];

    protected $attributes = ['status' => 'waiting'];

    protected $casts = ['last_message_at' => 'datetime', 'anonymous' => 'boolean'];

    public function isVisibleTo(User $user): bool
    {
        return $this->user_id === $user->id
            || ($user->role === 'consultant' && $this->consultant_id === $user->consultant?->id);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function consultant(): BelongsTo
    {
        return $this->belongsTo(Consultant::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('id');
    }
}
