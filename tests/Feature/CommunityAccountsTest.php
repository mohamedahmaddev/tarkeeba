<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use Database\Seeders\CommunityAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Imported answers are carried by the site's own community accounts, so a
 * thread reads as several members instead of one team account. Those accounts
 * say what they are on their profile, and the safety answer stays with the team.
 */
class CommunityAccountsTest extends TestCase
{
    use RefreshDatabase;

    private function corpus(): string
    {
        $records = [[
            'title' => 'نسب تشغيل سترونجر وذ يو ويارا كاندي من لابرون',
            'body' => 'سؤال عن نسب تشغيل أكواد لابرون مع كحول 96% وتعتيق شهر، وردود الأعضاء اختلفت شوية.',
            'source_url' => 'https://www.facebook.com/groups/658672759525736/posts/1459386699454334/',
            'source_label' => 'مستلزمات وعطور الجامع الاحمر — جروب فيسبوك عام',
            'source_platform' => 'facebook_group',
            'licence' => 'all-rights-reserved',
            'wording' => 'quoted',
            'answers' => [
                ['body' => 'أنا بستخدم ٢٥% وسايبه شهر في مكان ضلمة والنتيجة حلوة.', 'wording' => 'quoted'],
                ['body' => 'جربت ٣٠% وطلع تقيل شوية على الجو، أرجع لـ٢٥%.', 'wording' => 'quoted'],
                ['body' => 'التعتيق شهرين أحسن من شهر في الأكواد دي.', 'wording' => 'quoted'],
                ['body' => 'أنا بحط ٢٠% بس وبكمل الزيت للـ١٠٠، وده اللي ماشي معايا.', 'wording' => 'quoted'],
            ],
        ]];

        $path = storage_path('app/community-test.json');
        @mkdir(dirname($path), 0775, true);
        file_put_contents($path, json_encode([
            'records' => $records,
            'allow_short_answers' => true,
        ], JSON_UNESCAPED_UNICODE));

        return $path;
    }

    public function test_the_pool_is_twelve_accounts_and_none_of_them_is_the_team(): void
    {
        $this->seed(CommunityAccountsSeeder::class);

        $pool = User::query()->where('is_community_account', true)->get();

        $this->assertSame(12, $pool->count());
        $this->assertSame(0, $pool->where('is_team', true)->count());
        $this->assertSame(0, $pool->where('is_admin', true)->count());

        foreach ($pool as $account) {
            $this->assertStringContainsString('حساب مجتمعي', $account->bio);
            $this->assertSame(0, (int) $account->reputation);
        }
    }

    public function test_a_thread_reads_as_several_members_and_keeps_them_on_a_rerun(): void
    {
        $this->seed(CommunityAccountsSeeder::class);
        $this->artisan('qa:import', ['file' => $this->corpus(), '--batch' => 'community-1'])->assertExitCode(0);

        $question = Question::query()->firstOrFail();
        $authors = $question->answers()->pluck('user_id');

        $this->assertGreaterThanOrEqual(3, $authors->unique()->count(), 'four answers should read as several members');

        $poolIds = User::query()->where('is_community_account', true)->pluck('id')->all();
        foreach ($authors as $id) {
            $this->assertContains((int) $id, $poolIds);
        }

        $before = $question->answers()->orderBy('id')->pluck('user_id', 'id')->all();

        $this->artisan('qa:import', ['file' => $this->corpus(), '--batch' => 'community-1'])->assertExitCode(0);

        $this->assertSame($before, $question->answers()->orderBy('id')->pluck('user_id', 'id')->all());
    }

    public function test_the_safety_answer_stays_with_the_team_account(): void
    {
        $this->seed(CommunityAccountsSeeder::class);
        $this->artisan('qa:import', [
            'file' => base_path('database/data/qa/safety-solvents.json'),
            '--batch' => 'safety-solvents',
        ])->assertExitCode(0);

        $safety = Answer::query()->where('is_safety', true)->firstOrFail();
        $author = User::query()->findOrFail($safety->user_id);

        $this->assertTrue($author->is_team);
        $this->assertFalse($author->is_community_account);
    }

    public function test_the_profile_says_what_the_account_is(): void
    {
        $this->seed(CommunityAccountsSeeder::class);
        $account = User::query()->where('is_community_account', true)->firstOrFail();

        $this->get('/people/'.$account->username)
            ->assertOk()
            ->assertSee(CommunityAccountsSeeder::NOTICE);
    }
}
