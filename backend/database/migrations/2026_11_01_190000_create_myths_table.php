<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('myths', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('position')->default(0);
            $t->json('statement');
            $t->boolean('is_true')->default(false);
            $t->json('explanation');
            $t->string('article_slug')->nullable();
            $t->timestamps();
        });

        $tr = fn ($az, $ru, $en) => json_encode(compact('az', 'ru', 'en'), JSON_UNESCAPED_UNICODE);
        $rows = [
            [false, 'period-myths',
                $tr('Aybaşı vaxtı saç yumaq və duş almaq zərərlidir.', 'Во время месячных нельзя мыть голову и принимать душ.', "You shouldn't wash your hair or shower during a period."),
                $tr('Təhlükəsizdir. İsti duş təmizlik hissi verir, sancını da yüngülləşdirə bilər.', 'Это безопасно. Тёплый душ освежает и может немного облегчить спазмы.', "It's perfectly safe. A warm shower keeps you fresh and can even ease cramps.")],
            [true, 'period-cramps-what-helps',
                $tr('Aybaşı vaxtı yüngül hərəkət sancıya kömək edə bilər.', 'Лёгкие движения во время месячных могут облегчить спазмы.', 'Gentle movement during a period can help with cramps.'),
                $tr('Bəli. Gəzinti və ya yüngül idman çox vaxt sancını azaldır. Özünü pis hiss edirsənsə, dincəl.', 'Да. Прогулка или лёгкая зарядка часто уменьшают спазмы. Если плохо, лучше отдохни.', "True. A walk or light exercise often eases cramps. If you feel awful, rest instead.")],
            [false, 'irregular-cycles-first-years',
                $tr('Sağlam dövr həmişə düz 28 gündür.', 'Здоровый цикл всегда длится ровно 28 дней.', 'A healthy cycle is always exactly 28 days.'),
                $tr('Yox. 28 gün sadəcə ortalamadır. Dövr hər qızda fərqlidir və dəyişə bilər.', 'Нет. 28 дней это лишь среднее. У каждой свой цикл, и он может меняться.', 'No. 28 days is only an average. Everyone is different, and cycles can vary.')],
            [true, 'irregular-cycles-first-years',
                $tr('İlk illərdə aybaşı qeyri-müntəzəm ola bilər.', 'В первые годы месячные могут быть нерегулярными.', 'Periods can be irregular in the first few years.'),
                $tr('Düzdür. Bədənin öyrənir. Dövrün qaydaya düşməsi bir neçə il çəkə bilər.', 'Верно. Организм привыкает, и на это может уйти несколько лет.', "True. Your body is still learning, and a regular pattern can take a few years.")],
            [false, 'when-a-period-needs-a-doctor',
                $tr('Çox güclü aybaşı ağrısına sadəcə dözmək lazımdır.', 'Сильную боль при месячных надо просто терпеть.', 'Very bad period pain is something you just have to put up with.'),
                $tr('Yox. Ağrı səni məktəbdən və ya işdən saxlayırsa, həkimə getməyə dəyər.', 'Нет. Если боль мешает учёбе или работе, стоит пойти к врачу.', 'No. If pain keeps you from school or work, it deserves a doctor.')],
            [false, 'pads-tampons-cups',
                $tr('Tampon bədənin içində itə bilər.', 'Тампон может потеряться внутри тела.', 'A tampon can get lost inside your body.'),
                $tr('Yox, itə bilməz. Vaginanın sonu bağlıdır, tampon başqa yerə keçmir. Hər 4–8 saatdan bir dəyiş.', 'Нет. Влагалище заканчивается, и тампону некуда деться. Меняй его каждые 4–8 часов.', "It can't. The vagina is closed at the top, so it has nowhere to go. Change it every 4–8 hours.")],
        ];
        foreach ($rows as $i => [$isTrue, $slug, $statement, $explanation]) {
            DB::table('myths')->insert(['position' => $i + 1, 'is_true' => $isTrue, 'article_slug' => $slug, 'statement' => $statement, 'explanation' => $explanation]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('myths');
    }
};
