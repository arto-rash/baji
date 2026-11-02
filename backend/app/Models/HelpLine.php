<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HelpLine extends Model
{
    protected $guarded = [];

    protected $casts = ['name' => 'array', 'text' => 'array'];
}
