<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('key', 16)->unique();
            $t->unsignedSmallInteger('position')->default(0);
            $t->json('name');
            $t->json('tagline');
            $t->unsignedInteger('price')->default(0);
            $t->unsignedInteger('chats_per_month')->nullable(); // null = no limit
            $t->string('library', 8)->default('free');
            $t->boolean('gynecologist')->default(false);
            $t->unsignedTinyInteger('discount_percent')->default(0);
            $t->boolean('free_delivery')->default(false);
            $t->timestamps();
        });

        $tr = fn ($az, $ru, $en) => json_encode(compact('az', 'ru', 'en'), JSON_UNESCAPED_UNICODE);
        DB::table('plans')->insert([
            ['key' => 'free', 'position' => 1, 'name' => $tr('Pulsuz', 'Бесплатный', 'Free'), 'tagline' => $tr('Sualları olan hər kəs üçün', 'Для всех, у кого есть вопросы', 'For anyone with a question'), 'price' => 0, 'chats_per_month' => 1, 'library' => 'free', 'gynecologist' => false, 'discount_percent' => 0, 'free_delivery' => false],
            ['key' => 'plus', 'position' => 2, 'name' => $tr('Plus', 'Plus', 'Plus'), 'tagline' => $tr('Tez-tez sualı olanlar üçün', 'Для тех, у кого их много', 'For people with lots of them'), 'price' => 500, 'chats_per_month' => 6, 'library' => 'all', 'gynecologist' => false, 'discount_percent' => 5, 'free_delivery' => false],
            ['key' => 'pro', 'position' => 3, 'name' => $tr('Pro', 'Pro', 'Pro'), 'tagline' => $tr('Həkimə birbaşa çıxış istəyənlər üçün', 'Для тех, кому нужен прямой выход на врача', 'For direct access to a doctor'), 'price' => 1400, 'chats_per_month' => null, 'library' => 'all', 'gynecologist' => true, 'discount_percent' => 10, 'free_delivery' => true],
        ]);

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 40)->primary();
            $t->string('label');
            $t->integer('value');
        });
        DB::table('settings')->insert([
            ['key' => 'delivery_baku', 'label' => 'Delivery to Baku (qəpik)', 'value' => 300],
            ['key' => 'delivery_regions', 'label' => 'Delivery to the regions (qəpik)', 'value' => 600],
            ['key' => 'delivery_free_from', 'label' => 'Free delivery from (qəpik)', 'value' => 4000],
            ['key' => 'revenue_share_percent', 'label' => 'Revenue share for girls\' health (%)', 'value' => 10],
        ]);

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('key', 16)->unique();
            $t->unsignedSmallInteger('position')->default(0);
            $t->json('name');
            $t->timestamps();
        });
        DB::table('categories')->insert([
            ['key' => 'period', 'position' => 1, 'name' => $tr('Aybaşı', 'Месячные', 'Period')],
            ['key' => 'comfort', 'position' => 2, 'name' => $tr('Rahatlıq', 'Комфорт', 'Comfort')],
            ['key' => 'care', 'position' => 3, 'name' => $tr('Baxım', 'Уход', 'Care')],
            ['key' => 'mums', 'position' => 4, 'name' => $tr('Analar', 'Мамам', 'Mums')],
            ['key' => 'midlife', 'position' => 5, 'name' => $tr('Orta yaş', 'Зрелый возраст', 'Midlife')],
        ]);

        Schema::create('help_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('position')->default(0);
            $t->string('number', 24);
            $t->json('name');
            $t->json('text');
            $t->timestamps();
        });

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->boolean('in_footer')->default(true);
            $t->json('title');
            $t->json('body');
            $t->timestamps();
        });

        Schema::create('ui_strings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->text('az');
            $t->text('ru');
            $t->text('en');
            $t->timestamps();
        });

        Schema::table('products', function (Blueprint $t) {
            $t->string('image')->nullable();
        });

        // A deleted product must not take old orders with it, so items keep their own name.
        Schema::table('order_items', function (Blueprint $t) {
            $t->dropForeign(['product_id']);
        });
        Schema::table('order_items', function (Blueprint $t) {
            $t->unsignedBigInteger('product_id')->nullable()->change();
            $t->json('product_name')->nullable();
            $t->foreign('product_id')->references('id')->on('products')->nullOnDelete();
        });
        foreach (DB::table('order_items')->get() as $item) {
            DB::table('order_items')->where('id', $item->id)->update([
                'product_name' => DB::table('products')->where('id', $item->product_id)->value('name'),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn('product_name'));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('image'));
        foreach (['ui_strings', 'pages', 'help_lines', 'categories', 'settings', 'plans'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
