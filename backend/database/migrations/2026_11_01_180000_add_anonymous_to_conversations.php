<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $t) {
            $t->boolean('anonymous')->default(false);
        });

        // Keep the privacy policy true for anonymous chats.
        $swaps = [
            'az' => ['E-poçtunu görmür.', 'E-poçtunu görmür. Anonim yazanda ləqəbini də görmür.'],
            'ru' => ['Эл. почту он не видит.', 'Эл. почту он не видит. В анонимном чате не видит и ник.'],
            'en' => ["They don't see your email.", "They don't see your email, and in an anonymous chat they don't see your nickname either."],
        ];
        foreach (DB::table('pages')->where('slug', 'privacy')->get() as $page) {
            $body = json_decode($page->body, true);
            foreach ($swaps as $lang => [$from, $to]) {
                if (! str_contains($body[$lang], $to)) {
                    $body[$lang] = str_replace($from, $to, $body[$lang]);
                }
            }
            DB::table('pages')->where('id', $page->id)->update(['body' => json_encode($body, JSON_UNESCAPED_UNICODE)]);
        }
    }

    public function down(): void
    {
        Schema::table('conversations', fn (Blueprint $t) => $t->dropColumn('anonymous'));
    }
};
