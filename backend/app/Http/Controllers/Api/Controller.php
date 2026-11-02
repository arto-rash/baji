<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;

abstract class Controller
{
    protected function lang(Request $request): string
    {
        $lang = $request->query('lang', $request->header('X-Locale', 'az'));

        return in_array($lang, ['az', 'ru', 'en'], true) ? $lang : 'az';
    }

    protected function viewer(Request $request): ?\App\Models\User
    {
        return auth('sanctum')->user();
    }
}
