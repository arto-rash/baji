<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Adds hair and everyday care items with real shelf prices from Bazarstore (Baku).
 * Run once per database: after that the catalogue belongs to the admin panel.
 */
class HairCareSeeder extends Seeder
{
    public function run(): void
    {
        $t = fn ($az, $ru, $en) => compact('az', 'ru', 'en');

        Category::updateOrCreate(['key' => 'hair'], ['position' => 0, 'name' => $t('Saç', 'Волосы', 'Hair')]);

        $brush = $t('Saçı dartmadan açır, hörükdən əvvəl üçün idealdır.', 'Распутывает волосы, не дёргая. Идеально перед косой.', 'Detangles without pulling. Perfect before a braid.');

        $items = [
            ['donegal-brush-lilac', 'hair', 315, 'Donegal saç fırçası, yasəmən', 'Расчёска Donegal, сиреневая', 'Donegal hairbrush, lilac', $brush],
            ['donegal-brush-rainbow', 'hair', 319, 'Donegal saç fırçası, rəngli', 'Расчёска Donegal, разноцветная', 'Donegal hairbrush, rainbow', $brush],
            ['donegal-brush-wood', 'hair', 415, 'Donegal taxta saç fırçası', 'Деревянная расчёска Donegal', 'Donegal wooden hairbrush', $brush],
            ['donegal-comb-wood', 'hair', 165, 'Donegal taxta daraq', 'Деревянный гребень Donegal', 'Donegal wooden comb', $t('Hörük üçün saçı bərabər tutamlara ayırmağa kömək edir.', 'Помогает делить волосы на ровные пряди.', 'Helps you split hair into even strands.')],
            ['pantene-shampoo', 'hair', 655, 'Pantene şampun, qidalanma və parlaqlıq, 250 ml', 'Шампунь Pantene, питание и блеск, 250 мл', 'Pantene shampoo, nourish and shine, 250 ml', $t('Gündəlik istifadə üçün.', 'Для ежедневного применения.', 'For everyday use.')],
            ['pantene-3min', 'hair', 959, 'Pantene 3 Minute Miracle saç kremi, 200 ml', 'Бальзам Pantene 3 Minute Miracle, 200 мл', 'Pantene 3 Minute Miracle conditioner, 200 ml', $t('Uclara sür, üç dəqiqə saxla, yu.', 'Нанеси на кончики, подержи три минуты, смой.', 'Apply to the ends, leave for three minutes, rinse.')],
            ['bioblas-argan-spray', 'hair', 569, 'Bioblas arqan yağlı saç spreyi, 200 ml', 'Спрей для волос Bioblas с арганой, 200 мл', 'Bioblas argan hair spray, 200 ml', $t('Daramağı yüngülləşdirir.', 'Облегчает расчёсывание.', 'Makes brushing easier.')],
            ['garnier-spf30', 'care', 1345, 'Garnier Ambre Solaire SPF 30, 50 ml', 'Garnier Ambre Solaire SPF 30, 50 мл', 'Garnier Ambre Solaire SPF 30, 50 ml', $t('Günəşdən gündəlik qoruma.', 'Ежедневная защита от солнца.', 'Daily sun protection.')],
            ['nivea-deo-powder', 'care', 549, 'Nivea dezodorant, pudra effekti, 150 ml', 'Дезодорант Nivea, эффект пудры, 150 мл', 'Nivea deodorant, powder touch, 150 ml', $t('Təmiz, quru dəriyə sür.', 'Наноси на чистую сухую кожу.', 'Use on clean, dry skin.')],
        ];

        foreach ($items as [$slug, $category, $price, $az, $ru, $en, $description]) {
            $image = "products/$slug.jpg";
            Storage::disk('public')->put($image, file_get_contents(database_path("content/products/$slug.jpg")));
            Product::updateOrCreate(['slug' => $slug], [
                'category' => $category, 'art' => 'box', 'price' => $price, 'image' => $image,
                'name' => compact('az', 'ru', 'en'), 'description' => $description,
            ]);
        }
    }
}
