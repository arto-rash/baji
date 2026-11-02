<?php

namespace Database\Seeders;

use App\Models\Clinic;
use App\Models\Product;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->products() as [$slug, $category, $art, $price, $name, $description]) {
            Product::updateOrCreate(['slug' => $slug], compact('category', 'art', 'price', 'name', 'description'));
        }

        // Invented for the demo. Real partners replace these after contracts.
        foreach ($this->clinics() as [$name, $city, $area, $focus]) {
            Clinic::updateOrCreate(['name' => $name], compact('city', 'area', 'focus'));
        }
    }

    private function products(): array
    {
        $t = fn ($az, $ru, $en) => compact('az', 'ru', 'en');

        return [
            ['first-period-kit', 'period', 'box', 3400,
                $t('İlk aybaşı dəsti', 'Набор на первые месячные', 'First period kit'),
                $t('Məktəb çantasına sığan kiçik kisə: gündüz və gecə bezləri, yedək alt paltarı, salfetlər və valideynlər üçün bələdçi kartı.', 'Маленькая сумочка для школьного рюкзака: дневные и ночные прокладки, запасное бельё, салфетки и карточка-подсказка для родителей.', 'A small pouch that fits a school bag: day and night pads, spare underwear, wipes and a guide card for parents.')],
            ['day-pads', 'period', 'pad', 450,
                $t('Gündüz bezləri, 12 ədəd', 'Дневные прокладки, 12 шт.', 'Day pads, pack of 12'),
                $t('Nazik, qanadlı, ətirsiz. Həssas dəri üçün pambıq üzlük.', 'Тонкие, с крылышками, без отдушек. Хлопковая поверхность для чувствительной кожи.', 'Thin, winged and unscented, with a cotton top for sensitive skin.')],
            ['night-pads', 'period', 'night', 550,
                $t('Gecə bezləri, 8 ədəd', 'Ночные прокладки, 8 шт.', 'Night pads, pack of 8'),
                $t('Uzun forma, sakit yuxu üçün. Ətirsizdir.', 'Удлинённая форма для спокойного сна. Без отдушек.', 'Extra long for a quiet night. Unscented.')],
            ['panty-liners', 'period', 'liner', 380,
                $t('Gündəlik astarlar, 30 ədəd', 'Ежедневные прокладки, 30 шт.', 'Panty liners, pack of 30'),
                $t('Ayrı-ayrı qablaşdırılıb, çantada gəzdirmək rahatdır.', 'В индивидуальной упаковке, удобно носить с собой.', 'Individually wrapped, so they travel well.')],
            ['tampons-regular', 'period', 'drop', 620,
                $t('Tamponlar, normal, 16 ədəd', 'Тампоны, нормальные, 16 шт.', 'Tampons, regular, pack of 16'),
                $t('Aplikatorlu. Təlimat üç dildə içindədir.', 'С аппликатором. Инструкция на трёх языках внутри.', 'With applicator. Instructions in three languages inside.')],
            ['menstrual-cup', 'period', 'cup', 2400,
                $t('Menstruasiya kuboku', 'Менструальная чаша', 'Menstrual cup'),
                $t('Tibbi silikondan, S və L ölçülərdə. Düzgün istifadə və təmizləmə ilə illərlə xidmət edir.', 'Из медицинского силикона, размеры S и L. При правильном уходе служит годами.', 'Medical-grade silicone in sizes S and L. Lasts for years with proper cleaning.')],
            ['period-underwear', 'period', 'moon', 2800,
                $t('Aybaşı alt paltarı', 'Менструальное бельё', 'Period underwear'),
                $t('Yuyulan, çoxqatlı pambıq. Yüngül günlər və məktəb üçün yedək kimi yaxşıdır.', 'Многослойный хлопок, можно стирать. Подойдёт для лёгких дней и как запасной вариант в школу.', 'Washable layered cotton. Good for light days and as a backup at school.')],
            ['heat-patches', 'comfort', 'sun', 900,
                $t('İstilik yapışqanları, 5 ədəd', 'Согревающие пластыри, 5 шт.', 'Heat patches, pack of 5'),
                $t('Paltarın üstündən yapışır, sancı zamanı saatlarla yumşaq istilik verir.', 'Клеятся на одежду и несколько часов мягко греют при спазмах.', 'Stick onto clothing and give gentle warmth for hours during cramps.')],
            ['hot-water-bottle', 'comfort', 'bottle', 1800,
                $t('Yumşaq üzlüklü isti su kisəsi', 'Грелка в мягком чехле', 'Hot water bottle with soft cover'),
                $t('Sadə, işləyən vasitə. Trikotaj üzlük dərini qoruyur.', 'Простое средство, которое работает. Трикотажный чехол защищает кожу.', 'Simple and it works. The knitted cover protects your skin.')],
            ['herbal-tea', 'comfort', 'leaf', 700,
                $t('Çobanyastığı və nanə çayı', 'Чай с ромашкой и мятой', 'Chamomile and mint tea'),
                $t('20 paket, kofeinsiz. Dərman deyil, sadəcə isti və rahat bir şeydir.', '20 пакетиков, без кофеина. Не лекарство, просто что-то тёплое и приятное.', '20 bags, caffeine free. Not a medicine, just something warm and pleasant.')],
            ['gentle-wash', 'care', 'bottle', 950,
                $t('Yumşaq, ətirsiz təmizləyici', 'Мягкое средство без отдушек', 'Gentle unscented wash'),
                $t('Yalnız xarici istifadə üçün. pH-balanslı, həssas dəri üçün.', 'Только для наружного применения. Сбалансированный pH, для чувствительной кожи.', 'For external use only. pH balanced for sensitive skin.')],
            ['acne-kit', 'care', 'drop', 1600,
                $t('Yeniyetmə dərisi üçün dəst', 'Набор для подростковой кожи', 'Teen skin kit'),
                $t('Yumşaq təmizləyici və yüngül nəmləndirici. Sadə qayda, bahalı addımlar yoxdur.', 'Мягкое очищение и лёгкий крем. Простой уход без дорогих шагов.', 'A mild cleanser and a light moisturiser. A simple routine with no costly extra steps.')],
            ['nursing-pads', 'mums', 'moon', 800,
                $t('Süd yığan altlıqlar, 30 ədəd', 'Вкладыши для груди, 30 шт.', 'Nursing pads, pack of 30'),
                $t('Nazik və hopdurucu, paltar altında görünmür.', 'Тонкие и впитывающие, незаметны под одеждой.', 'Thin and absorbent, invisible under clothes.')],
            ['postpartum-pads', 'mums', 'pad', 750,
                $t('Doğuşdan sonrakı bezlər, 10 ədəd', 'Послеродовые прокладки, 10 шт.', 'Maternity pads, pack of 10'),
                $t('Yumşaq, uzun və ətirsiz. Doğuşdan sonrakı ilk həftələr üçün.', 'Мягкие, длинные, без отдушек. Для первых недель после родов.', 'Soft, long and unscented, for the first weeks after birth.')],
            ['cooling-mist', 'midlife', 'drop', 1100,
                $t('Sərinləşdirici su spreyi', 'Освежающий спрей', 'Cooling water mist'),
                $t('Çantada gəzdirmək olar, istilik basanda üzə səpilir. Termal su, ətirsiz.', 'Помещается в сумку, помогает при приливах. Термальная вода, без отдушек.', 'Fits in a bag and helps during hot flushes. Thermal water, unscented.')],
            ['bamboo-sheet', 'midlife', 'leaf', 3200,
                $t('Bambuk yastıq üzü dəsti', 'Бамбуковые наволочки, набор', 'Bamboo pillowcase set'),
                $t('Gecə tərləmələri zamanı sərin qalan, yumşaq parça.', 'Мягкая ткань, которая остаётся прохладной при ночной потливости.', 'A soft fabric that stays cool through night sweats.')],
        ];
    }

    private function clinics(): array
    {
        $t = fn ($az, $ru, $en) => compact('az', 'ru', 'en');

        return [
            ['Nümunə Klinika 1', 'Bakı', $t('Nəsimi rayonu', 'Насиминский район', 'Nasimi district'), $t('Yeniyetmə qızlar üçün ginekoloqlar', 'Подростковые гинекологи', 'Adolescent gynecology')],
            ['Nümunə Klinika 2', 'Bakı', $t('Yasamal rayonu', 'Ясамальский район', 'Yasamal district'), $t('Hamiləlik və doğuşdan sonrakı qulluq', 'Беременность и послеродовой уход', 'Pregnancy and postnatal care')],
            ['Nümunə Klinika 3', 'Bakı', $t('Xətai rayonu', 'Хатаинский район', 'Khatai district'), $t('Menopauza və sümük sağlamlığı', 'Менопауза и здоровье костей', 'Menopause and bone health')],
            ['Nümunə Klinika 4', 'Gəncə', $t('Mərkəz', 'Центр', 'City centre'), $t('Ümumi ginekologiya', 'Общая гинекология', 'General gynecology')],
            ['Nümunə Klinika 5', 'Sumqayıt', $t('Mərkəz', 'Центр', 'City centre'), $t('Ümumi ginekologiya, skrininq', 'Общая гинекология, скрининг', 'General gynecology, screening')],
        ];
    }
}
