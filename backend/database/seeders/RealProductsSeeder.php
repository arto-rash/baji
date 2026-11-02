<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Replaces the sample catalogue with real items and shelf prices from Bazarstore (Baku).
 * Run once per database: after that the catalogue belongs to the admin panel.
 */
class RealProductsSeeder extends Seeder
{
    public function run(): void
    {
        $t = fn ($az, $ru, $en) => compact('az', 'ru', 'en');
        $day = $t('Gündəlik istifadə üçün qanadlı bez.', 'Прокладки с крылышками на каждый день.', 'Winged pads for everyday use.');
        $night = $t('Uzun forma, gecə sakit yuxu üçün.', 'Удлинённая форма для спокойной ночи.', 'Extra long for a quiet night.');
        $liner = $t('Hər gün üçün nazik astar.', 'Тонкие ежедневные прокладки.', 'Thin liners for every day.');
        $tampon = $t('Təlimat qutunun içindədir. Hər 4–8 saatdan bir dəyiş.', 'Инструкция внутри упаковки. Меняй каждые 4–8 часов.', 'Instructions are inside the box. Change every 4–8 hours.');
        $gel = $t('Yalnız xarici istifadə üçün.', 'Только для наружного применения.', 'For external use only.');

        $items = [
            ['always-classic-normal', 'period', 349, 'Always Classic Normal, 9 ədəd', 'Always Classic Normal, 9 шт.', 'Always Classic Normal, pack of 9', $day],
            ['always-classic-night', 'period', 349, 'Always Classic Gecə, 8 ədəd', 'Always Classic ночные, 8 шт.', 'Always Classic Night, pack of 8', $night],
            ['always-platinum-normal', 'period', 449, 'Always Platinum Normal, 8 ədəd', 'Always Platinum Normal, 8 шт.', 'Always Platinum Normal, pack of 8', $day],
            ['always-platinum-night', 'period', 499, 'Always Platinum Gecə, 12 ədəd', 'Always Platinum ночные, 12 шт.', 'Always Platinum Night, pack of 12', $night],
            ['bella-ideal-ultra', 'period', 435, 'Bella Ideale Ultra Normal, 10 ədəd', 'Bella Ideale Ultra Normal, 10 шт.', 'Bella Ideale Ultra Normal, pack of 10', $day],
            ['bella-liners', 'period', 309, 'Bella Panty Sensitive, 20 ədəd', 'Bella Panty Sensitive, 20 шт.', 'Bella Panty Sensitive, pack of 20', $liner],
            ['discreet-liners', 'period', 339, 'Discreet Normal, 20 ədəd', 'Discreet Normal, 20 шт.', 'Discreet Normal, pack of 20', $liner],
            ['always-liners', 'period', 889, 'Always Dailies Normal, 30 ədəd', 'Always Dailies Normal, 30 шт.', 'Always Dailies Normal, pack of 30', $liner],
            ['kotex-tampon-mini', 'period', 585, 'Kotex tampon Mini, 8 ədəd', 'Тампоны Kotex Mini, 8 шт.', 'Kotex Mini tampons, pack of 8', $tampon],
            ['ob-tampon-normal', 'period', 1239, 'o.b. tampon Normal, 16 ədəd', 'Тампоны o.b. Normal, 16 шт.', 'o.b. Normal tampons, pack of 16', $tampon],
            ['ahmad-earl-grey', 'comfort', 299, 'Ahmad Tea Earl Grey, 100 q', 'Ahmad Tea Earl Grey, 100 г', 'Ahmad Tea Earl Grey, 100 g', $t('Dərman deyil, sadəcə isti və rahat bir şeydir.', 'Не лекарство, просто что-то тёплое.', 'Not a medicine, just something warm.')],
            ['zapteka-intim-gel', 'care', 389, 'Zelenaya Apteka intim gel, çobanyastığı, 370 ml', 'Интим-гель Зелёная аптека, ромашка, 370 мл', 'Green Pharmacy intimate gel, chamomile, 370 ml', $gel],
            ['organic-intim-gel', 'care', 575, 'Organic Beauty intim gel, 500 ml', 'Интим-гель Organic Beauty, 500 мл', 'Organic Beauty intimate gel, 500 ml', $gel],
            ['nivea-face-wash', 'care', 1099, 'Nivea üz yuma geli, 150 ml', 'Гель для умывания Nivea, 150 мл', 'Nivea face wash gel, 150 ml', $t('Yeniyetmə dərisi üçün yumşaq gündəlik təmizləyici.', 'Мягкое ежедневное умывание для подростковой кожи.', 'A mild daily wash for teen skin.')],
            ['bella-cotton-pads', 'care', 269, 'Bella pambıq disk, 80 ədəd', 'Ватные диски Bella, 80 шт.', 'Bella cotton pads, pack of 80', $t('Üz baxımı və makiyaj təmizləmək üçün.', 'Для ухода за лицом и снятия макияжа.', 'For skin care and removing make-up.')],
        ];

        $keep = [];
        foreach ($items as [$slug, $category, $price, $az, $ru, $en, $description]) {
            $image = "products/$slug.jpg";
            Storage::disk('public')->put($image, file_get_contents(database_path("content/products/$slug.jpg")));
            Product::updateOrCreate(['slug' => $slug], [
                'category' => $category, 'art' => 'box', 'price' => $price, 'image' => $image,
                'name' => compact('az', 'ru', 'en'), 'description' => $description,
            ]);
            $keep[] = $slug;
        }

        Product::whereNotIn('slug', $keep)->get()->each->delete();
        Category::whereIn('key', ['mums', 'midlife'])->delete();
    }
}
