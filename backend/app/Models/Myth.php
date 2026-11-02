<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Myth extends Model
{
    protected $guarded = [];

    protected $casts = ['statement' => 'array', 'explanation' => 'array', 'is_true' => 'boolean'];
}
