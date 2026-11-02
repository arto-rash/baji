<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('avatar')->nullable();
        });

        // Keep the privacy policy true now that a profile photo can be stored.
        $added = [
            'az' => "Profil şəkli: istəyə bağlıdır, yalnız sənə görünür. Üzünü göstərən şəkil yükləmək lazım deyil.\n\n",
            'ru' => "Фото профиля: необязательно, его видишь только ты. Загружать фото с лицом не нужно.\n\n",
            'en' => "Profile photo: optional, and only you can see it. You don't need to upload a photo of your face.\n\n",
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
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('avatar'));
    }
};
