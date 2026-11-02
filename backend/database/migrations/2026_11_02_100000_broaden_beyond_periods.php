<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Baji is about growing up, not only periods: reorders the site and refreshes the myth game. */
return new class extends Migration
{
    public function up(): void
    {
        $chapters = ['first-changes' => 1, 'hair-and-style' => 2, 'everyday-life' => 3, 'growing-up' => 4, 'first-period' => 5, 'young-women' => 6, 'pregnancy-motherhood' => 7, 'midlife' => 8, 'for-those-who-care' => 9];
        foreach ($chapters as $slug => $position) {
            DB::table('chapters')->where('slug', $slug)->update(['position' => $position]);
        }

        foreach (['hair' => 0, 'care' => 1, 'period' => 2, 'comfort' => 3] as $key => $position) {
            DB::table('categories')->where('key', $key)->update(['position' => $position]);
        }

        // New copy for the rows nobody edited; admin edits stay.
        $ui = json_decode(file_get_contents(database_path('content/site/ui.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach (['home.lead', 'home.problem', 'home.others', 'home.how.0.1', 'guide.search'] as $key) {
            DB::table('ui_strings')->where('key', $key)->whereColumn('updated_at', '<=', 'created_at')->update($ui[$key]);
        }

        $tr = fn ($az, $ru, $en) => json_encode(compact('az', 'ru', 'en'), JSON_UNESCAPED_UNICODE);
        DB::table('myths')->delete();
        $rows = [
            [false, 'washing-and-caring-for-hair',
                $tr('Saçı tez-tez kəsdirsən, daha sürətli uzanır.', 'Если часто стричь волосы, они растут быстрее.', 'Cutting your hair often makes it grow faster.'),
                $tr('Yox. Saç kökdən uzanır. Kəsmək yalnız ucları səliqəli saxlayır.', 'Нет. Волосы растут от корня. Стрижка лишь делает кончики аккуратнее.', 'No. Hair grows from the root. A trim only keeps the ends neat.')],
            [true, 'washing-and-caring-for-hair',
                $tr('Yaş saç quru saçdan daha tez qırılır.', 'Мокрые волосы ломаются легче сухих.', 'Wet hair snaps more easily than dry hair.'),
                $tr('Düzdür. Yaş saçı geniş daraqla, uclardan başlayaraq yavaş dara.', 'Верно. Расчёсывай мокрые волосы широкой расчёской, начиная с кончиков.', 'True. Comb wet hair gently with a wide comb, starting at the ends.')],
            [false, 'simple-skin-routine',
                $tr('Diş pastası sızanağı keçirir.', 'Зубная паста лечит прыщи.', 'Toothpaste clears up spots.'),
                $tr('Yox. Diş pastası dərini qıcıqlandırır və vəziyyəti pisləşdirə bilər.', 'Нет. Паста раздражает кожу и может сделать хуже.', 'No. Toothpaste irritates skin and can make things worse.')],
            [false, 'simple-skin-routine',
                $tr('Günəş kremi yalnız yayda lazımdır.', 'Солнцезащитный крем нужен только летом.', 'You only need sunscreen in summer.'),
                $tr('Yox. Günəş şüaları buludlu və soyuq günlərdə də dəriyə çatır.', 'Нет. Лучи доходят до кожи и в пасмурные, холодные дни.', 'No. The sun reaches your skin on cloudy, cold days too.')],
            [false, 'period-myths',
                $tr('Aybaşı vaxtı saç yumaq və duş almaq zərərlidir.', 'Во время месячных нельзя мыть голову и принимать душ.', "You shouldn't wash your hair or shower during a period."),
                $tr('Təhlükəsizdir. İsti duş təmizlik hissi verir, sancını da yüngülləşdirə bilər.', 'Это безопасно. Тёплый душ освежает и может немного облегчить спазмы.', "It's perfectly safe. A warm shower keeps you fresh and can even ease cramps.")],
            [true, 'friendship-and-bullying',
                $tr('Yaxşı dost olmaq üçün hər şeyə razılaşmaq lazım deyil.', 'Чтобы быть хорошей подругой, не нужно на всё соглашаться.', "You don't have to agree to everything to be a good friend."),
                $tr('Düzdür. Əsl dost sənin yox sözünə hörmət edir.', 'Верно. Настоящий друг уважает твоё «нет».', 'True. A real friend respects your no.')],
        ];
        foreach ($rows as $i => [$isTrue, $slug, $statement, $explanation]) {
            DB::table('myths')->insert(['position' => $i + 1, 'is_true' => $isTrue, 'article_slug' => $slug, 'statement' => $statement, 'explanation' => $explanation]);
        }
    }

    public function down(): void
    {
        // Data only; nothing to reverse.
    }
};
