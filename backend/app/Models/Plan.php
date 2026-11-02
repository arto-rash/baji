<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $guarded = [];

    protected $casts = ['name' => 'array', 'tagline' => 'array', 'gynecologist' => 'boolean', 'free_delivery' => 'boolean'];

    protected static function booted(): void
    {
        // Nobody may be left on a plan that no longer exists.
        static::deleting(fn (Plan $plan) => User::where('plan', $plan->key)->update(['plan' => 'free', 'plan_renews_at' => null]));
    }
}
