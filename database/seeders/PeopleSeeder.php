<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PeopleSeeder extends Seeder
{
    public function run(): void
    {
        $adminEmail = env('ADMIN_EMAIL', 'mohamed.ahmad.dev@gmail.com');

        User::query()->firstOrCreate(
            ['username' => env('ADMIN_USERNAME', 'mohamed')],
            [
                'name' => env('ADMIN_NAME', 'محمد أحمد'),
                'email' => $adminEmail,
                'password' => Hash::make(env('ADMIN_PASSWORD', 'change-me-'.bin2hex(random_bytes(6)))),
                'is_admin' => true,
                'locale' => 'ar',
                'avatar_color' => 'amber',
                'bio' => 'مهندس ومبرمج، أتعلم العطارة على مهل وأسجّل كل تجربة.',
            ],
        );

        $people = [
            ['ياسمين العطّار', 'yasmin_attar', 'أعمل على عطور النيش منذ 2019. تخصصي العود الهندي والكمبودي، وأسجّل كل تعتيق باليوم.', 'rose'],
            ['كريم مسعود', 'karim_masoud', 'بلندنج شرقي، وأحب المثبتات الطبيعية أكثر من الكيميائية.', 'amber'],
            ['نور الهدى', 'nour_alhuda', 'تركيبات خفيفة للاستخدام اليومي، وتركيزي على الثبات في الجو الحار.', 'teal'],
            ['Omar Farouk', 'omar_farouk', 'I mix small batches, mostly amber and vanilla bases. Notes in English, results in the bottle.', 'olive'],
            ['سلمى الشامي', 'salma_alshami', 'ورد وياسمين وزهر البرتقال. أجرب التقطير البيتي.', 'plum'],
            ['حاتم عوض', 'hatem_awad', 'أعمل في محل عطارة، وأقارن زيوت الموردين بالعين والأنف.', 'violet'],
            ['Lina Haddad', 'lina_haddad', 'Florals and gourmands. I test every formula twice before publishing it.', 'rose'],
            ['أحمد صبري', 'ahmed_sabri', 'مسك وعنبر، وتجارب كثيرة فشلت قبل ما تنجح.', 'amber'],
        ];

        foreach ($people as [$name, $username, $bio, $color]) {
            User::query()->firstOrCreate(
                ['username' => $username],
                [
                    'name' => $name,
                    'email' => $username.'@tarkeeba.test',
                    'password' => Hash::make('seed-'.bin2hex(random_bytes(8))),
                    'bio' => $bio,
                    'avatar_color' => $color,
                    'locale' => str_contains($username, 'omar') || str_contains($username, 'lina') ? 'en' : 'ar',
                ],
            );
        }
    }
}
