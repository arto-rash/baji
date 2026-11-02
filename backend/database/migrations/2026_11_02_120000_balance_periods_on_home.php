<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Periods stay a core topic: refreshes the home lead and brings two period myths back. */
return new class extends Migration
{
    public function up(): void
    {
        $ui = json_decode(file_get_contents(database_path('content/site/ui.json')), true, flags: JSON_THROW_ON_ERROR);
        DB::table('ui_strings')->where('key', 'home.lead')->whereColumn('updated_at', '<=', 'created_at')->update($ui['home.lead']);

        $tr = fn (string $az, string $ru, string $en): string => json_encode(compact('az', 'ru', 'en'), JSON_UNESCAPED_UNICODE);
        $rows = [
            [2, false, 'pads-tampons-cups',
                $tr('Tampon bədənin içində itə bilər.', 'Тампон может потеряться внутри тела.', 'A tampon can get lost inside your body.'),
                $tr('Yox, itə bilməz. Vaginanın sonu bağlıdır, tampon başqa yerə keçmir. Hər 4–8 saatdan bir dəyiş.', 'Нет. Влагалище заканчивается, и тампону некуда деться. Меняй его каждые 4–8 часов.', "It can't. The vagina is closed at the top, so it has nowhere to go. Change it every 4–8 hours.")],
            [4, true, 'irregular-cycles-first-years',
                $tr('İlk illərdə aybaşı qeyri-müntəzəm ola bilər.', 'В первые годы месячные могут быть нерегулярными.', 'Periods can be irregular in the first few years.'),
                $tr('Düzdür. Bədənin öyrənir. Dövrün qaydaya düşməsi bir neçə il çəkə bilər.', 'Верно. Организм привыкает, и на это может уйти несколько лет.', 'True. Your body is still learning, and a regular pattern can take a few years.')],
        ];
        foreach ($rows as [$position, $isTrue, $slug, $statement, $explanation]) {
            DB::table('myths')->where('position', '>=', $position)->increment('position');
            DB::table('myths')->insert(['position' => $position, 'is_true' => $isTrue, 'article_slug' => $slug, 'statement' => $statement, 'explanation' => $explanation]);
        }
    }

    public function down(): void
    {
        // Data only; nothing to reverse.
    }
};
