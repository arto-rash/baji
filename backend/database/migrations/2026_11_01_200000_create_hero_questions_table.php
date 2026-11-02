<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hero_questions', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('position')->default(0);
            $t->json('text');
            $t->string('article_slug');
            $t->timestamps();
        });

        $rows = [
            ['period-cramps-what-helps', 'Bu qədər ağrı normaldır?', 'Такая боль это нормально?', 'Is this much pain normal?'],
            ['telling-someone-you-trust', 'Anama necə deyim?', 'Как сказать маме?', 'How do I tell my mum?'],
            ['period-at-school', 'Məktəbdə başlasa nə edim?', 'А если начнётся в школе?', 'What if it starts at school?'],
            ['irregular-cycles-first-years', 'Niyə gecikir?', 'Почему задержка?', 'Why is it late?'],
            ['pads-tampons-cups', 'Tampon qorxuludur?', 'Тампоны это страшно?', 'Are tampons scary?'],
            ['what-is-a-period', 'Aybaşı əslində nədir?', 'Что такое месячные?', 'What even is a period?'],
            ['when-a-period-needs-a-doctor', 'Həkimə getməliyəm?', 'Мне нужно к врачу?', 'Should I see a doctor?'],
        ];
        foreach ($rows as $i => [$slug, $az, $ru, $en]) {
            DB::table('hero_questions')->insert(['position' => $i + 1, 'article_slug' => $slug, 'text' => json_encode(compact('az', 'ru', 'en'), JSON_UNESCAPED_UNICODE)]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_questions');
    }
};
