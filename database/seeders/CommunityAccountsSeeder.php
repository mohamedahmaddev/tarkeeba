<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * The site's own community accounts: twelve handles that carry the imported
 * member answers, so a thread reads like the community answered it. Each one
 * says on its profile that it is an account, not the person who wrote the post.
 * They are not team accounts and never moderate or vote on each other.
 */
class CommunityAccountsSeeder extends Seeder
{
    /** The line every one of these profiles carries. */
    public const NOTICE = 'حساب مجتمعي على تركيبة، مش شخص حقيقي. الأجوبة اللي مكتوبة عليه منقولة من جروبات العطور بكلام أصحابها، وكل سؤال معاه لينك المصدر.';

    public function run(): void
    {
        $rows = [
            ['name' => 'دفتر التركيب', 'username' => 'daftar-tarkib', 'focus' => 'بيكتب في نسب التشغيل والمقادير.'],
            ['name' => 'معمل البيت', 'username' => 'ma3mal-bayt', 'focus' => 'بيكتب في التخفيف والتخزين.'],
            ['name' => 'ميزان العطار', 'username' => 'mizan-attar', 'focus' => 'بيكتب في المسك وحوامله.'],
            ['name' => 'تجارب صغيرة', 'username' => 'tagarib-saghira', 'focus' => 'بيكتب في الثبات والفوحان.'],
            ['name' => 'ركن التركيب', 'username' => 'rokn-tarkib', 'focus' => 'بيكتب في الأخطاء الشائعة.'],
            ['name' => 'قارورة', 'username' => 'qaroura', 'focus' => 'بيكتب في الزيوت والبيوت.'],
            ['name' => 'ورشة العطر', 'username' => 'warshat-otr', 'focus' => 'بيكتب في التعتيق.'],
            ['name' => 'عطرجي القاهرة', 'username' => 'atargi-qahira', 'focus' => 'بيكتب في أماكن الشراء وأسواق العطارين.'],
            ['name' => 'ستوديو التركيب', 'username' => 'studio-tarkib', 'focus' => 'بيكتب في الأكواد والبدائل.'],
            ['name' => 'صانع مبتدئ', 'username' => 'sane3-mobtade2', 'focus' => 'بيكتب في أسئلة المبتدئين.'],
            ['name' => 'نوتة عطر', 'username' => 'notat-otr', 'focus' => 'بيكتب في التجارب والملاحظات.'],
            ['name' => 'الطريق للعطر', 'username' => 'tareeq-otr', 'focus' => 'بيكتب في البدايات وتعلّم التركيب.'],
        ];

        foreach ($rows as $row) {
            User::query()->updateOrCreate(
                ['username' => $row['username']],
                [
                    'name' => $row['name'],
                    'email' => $row['username'].'@community.tarkeeba.local',
                    'email_verified_at' => now(),
                    'password' => Hash::make(Str::random(40)),
                    'bio' => self::NOTICE.' '.$row['focus'],
                    'is_seeded' => true,
                    'is_community_account' => true,
                    'is_team' => false,
                    'is_admin' => false,
                    'reputation' => 0,
                ]
            );
        }
    }
}
