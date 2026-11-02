<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('period_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('started_on');
            $t->date('ended_on')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'started_on']);
        });

        // Keep the privacy policy true now that cycle dates are stored.
        $added = [
            'az' => "Aybaşı təqvimi: qeyd etdiyin tarixlər. Bunu məsləhətçilər görmür və admin panelində yoxdur.\n\n",
            'ru' => "Календарь месячных: даты, которые ты отмечаешь. Консультанты их не видят, в панели администратора их нет.\n\n",
            'en' => "Period tracker: the dates you log. Consultants can't see them, and they aren't in the admin panel.\n\n",
        ];
        $markers = ['az' => 'Söhbətlər: ', 'ru' => 'Чаты: ', 'en' => 'Chats: '];
        foreach (DB::table('pages')->where('slug', 'privacy')->get() as $page) {
            $body = json_decode($page->body, true);
            foreach ($added as $lang => $text) {
                if (! str_contains($body[$lang], $text)) {
                    $body[$lang] = str_replace($markers[$lang], $text.$markers[$lang], $body[$lang]);
                }
            }
            DB::table('pages')->where('id', $page->id)->update(['body' => json_encode($body, JSON_UNESCAPED_UNICODE)]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('period_logs');
    }
};
