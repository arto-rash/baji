<?php

namespace Database\Seeders;

use App\Models\Consultant;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Fictional demo consultants and members. Set DEMO_PASSWORD before seeding. */
class DemoPeopleSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('baji.demo_password');
        $t = fn ($az, $ru, $en) => compact('az', 'ru', 'en');

        $people = [
            ['nigar', 'Nigar M.', 'advisor', 6, $t('Yeniyetmə qızlarla işləyən sağlamlıq məsləhətçisi. Heç bir sual ona qəribə gəlmir.', 'Консультант по здоровью, работает с девочками-подростками. Никакой вопрос не покажется ей странным.', 'A health advisor who works with teenage girls. No question sounds strange to her.')],
            ['sevda', 'Səbinə Ə.', 'psychologist', 9, $t('Uşaq və yeniyetmə psixoloqu: narahatlıq, bədən qavrayışı, ailə münasibətləri.', 'Детский и подростковый психолог: тревога, образ тела, отношения в семье.', 'Child and teen psychologist: anxiety, body image and family relationships.')],
            ['aytan', 'Aytən Q.', 'midwife', 14, $t('Mama: hamiləlik, doğuşdan sonrakı dövr, ana südü.', 'Акушерка: беременность, послеродовой период, грудное вскармливание.', 'Midwife: pregnancy, the weeks after birth and breastfeeding.')],
            ['lala', 'Dr. Lalə H.', 'gynecologist', 12, $t('Ginekoloq, yeniyetmə ginekologiyası üzrə ixtisaslaşıb.', 'Гинеколог, специализируется на подростковой гинекологии.', 'Gynecologist specialising in adolescent care.')],
            ['rena', 'Dr. Rəna S.', 'gynecologist', 21, $t('Ginekoloq: ağrılı aybaşı, PKOS, perimenopauza və menopauza.', 'Гинеколог: болезненные месячные, СПКЯ, перименопауза и менопауза.', 'Gynecologist: painful periods, PCOS, perimenopause and menopause.')],
        ];

        foreach ($people as [$key, $name, $kind, $years, $bio]) {
            $user = User::firstOrNew(['email' => "$key@baji.demo"]);
            $user->forceFill(['nickname' => $name, 'password' => $password, 'role' => 'consultant', 'age_group' => 'adult', 'plan' => 'free'])->save();

            Consultant::updateOrCreate(['user_id' => $user->id], [
                'name' => $name, 'kind' => $kind, 'years' => $years, 'bio' => $bio, 'languages' => ['az', 'ru', 'en'],
            ]);
        }

        foreach ([['aysu', 'Aysu', '14_17'], ['nermin', 'Nərmin', '14_17'], ['leman', 'Ləman', 'adult']] as [$key, $nickname, $age]) {
            $plan = config('baji.demo_members')[$key];
            $user = User::firstOrNew(['email' => "$key@baji.demo"]);
            $user->forceFill(['nickname' => $nickname, 'password' => $password, 'age_group' => $age, 'plan' => $plan])->save();
        }
    }
}
