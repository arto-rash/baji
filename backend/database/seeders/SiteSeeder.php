<?php

namespace Database\Seeders;

use App\Models\HelpLine;
use App\Models\Page;
use App\Models\UiString;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Run once per database. It only fills gaps, so it never overwrites an admin's edits. */
class SiteSeeder extends Seeder
{
    public function run(): void
    {
        $read = fn (string $name) => json_decode(file_get_contents(database_path("content/site/$name.json")), true, flags: JSON_THROW_ON_ERROR);

        foreach ($read('ui') as $key => $text) {
            UiString::firstOrCreate(['key' => $key], $text);
        }
        foreach ($read('pages') as $page) {
            Page::firstOrCreate(['slug' => $page['slug']], $page);
        }
        if (HelpLine::count() === 0) {
            foreach ($read('help') as $i => $line) {
                HelpLine::create($line + ['position' => $i + 1]);
            }
        }

        $admin = User::firstOrNew(['email' => env('ADMIN_EMAIL', 'admin@baji.test')]);
        if (! $admin->exists) {
            $admin->forceFill(['nickname' => 'Admin', 'password' => env('ADMIN_PASSWORD', 'password'), 'role' => 'admin', 'age_group' => 'adult'])->save();
        }
    }
}
