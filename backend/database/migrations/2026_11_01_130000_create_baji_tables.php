<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chapters', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->unsignedSmallInteger('position');
            $t->string('audience', 8)->default('all'); // all | adult
            $t->json('title');
            $t->json('intro');
            $t->timestamps();
        });

        Schema::create('articles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chapter_id')->constrained()->cascadeOnDelete();
            $t->string('slug')->unique();
            $t->unsignedSmallInteger('position');
            $t->unsignedTinyInteger('minutes')->default(3);
            $t->string('tier', 8)->default('free'); // free | plus
            $t->json('title');
            $t->json('summary');
            $t->json('body');
            $t->json('see_doctor');
            $t->text('search_text'); // lower-cased text of all three languages
            $t->timestamps();
        });

        Schema::create('consultants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('kind', 16); // advisor | psychologist | midwife | gynecologist
            $t->json('bio');
            $t->json('languages');
            $t->unsignedTinyInteger('years')->default(5);
            $t->timestamps();
        });

        Schema::create('conversations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('consultant_id')->constrained()->cascadeOnDelete();
            $t->string('subject', 140);
            $t->string('status', 12)->default('waiting'); // waiting | answered | closed
            $t->timestamp('last_message_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'created_at']);
        });

        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $t->text('body');
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('category', 16); // period | care | comfort | mums | midlife
            $t->string('art', 16);
            $t->json('name');
            $t->json('description');
            $t->unsignedInteger('price'); // qepik
            $t->timestamps();
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('status', 12)->default('placed');
            $t->string('recipient', 80);
            $t->string('phone', 24);
            $t->string('zone', 8); // baku | regions
            $t->string('address', 255);
            $t->string('note', 255)->nullable();
            $t->unsignedInteger('subtotal');
            $t->unsignedInteger('discount');
            $t->unsignedInteger('delivery');
            $t->unsignedInteger('total');
            $t->timestamps();
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->unsignedSmallInteger('quantity');
            $t->unsignedInteger('unit_price');
        });

        Schema::create('clinics', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('city', 40);
            $t->json('area');
            $t->json('focus');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['clinics', 'order_items', 'orders', 'products', 'messages', 'conversations', 'consultants', 'articles', 'chapters'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
