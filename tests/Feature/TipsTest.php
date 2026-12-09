<?php

namespace Tests\Feature;

use App\Models\Tip;
use App\Models\User;
use Database\Seeders\TipsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_tips_page_starts_with_safety_and_shows_the_tips(): void
    {
        $this->seed(TipsSeeder::class);

        $page = $this->get('/tips');
        $page->assertOk();
        $page->assertSee(__('site.tips.title'));

        $safety = __('site.tips.topics.safety');
        $storage = __('site.tips.topics.storage');
        $page->assertSee($safety);
        $page->assertSee($storage);

        $html = $page->getContent();
        $this->assertLessThan(mb_strpos($html, $storage), mb_strpos($html, $safety), 'the safety group comes first');

        $this->assertGreaterThan(0, Tip::query()->where('topic', 'safety')->count());
        $page->assertSee('الميثانول (روح النار) سام', false);
    }

    public function test_an_admin_adds_a_tip_and_it_is_live_without_a_deploy(): void
    {
        $admin = User::factory()->create([
            'username' => 'admin_'.str()->random(6),
            'is_admin' => true,
        ]);

        $this->actingAs($admin)->post('/admin/tips', [
            'topic' => 'ratios',
            'body' => 'جرب نسبة واحدة في كل مرة، وبعدها غيّر حاجة واحدة بس.',
            'position' => 5,
            'is_published' => 1,
        ])->assertRedirect();

        $this->assertSame(1, Tip::count());

        $this->get('/tips')->assertOk()->assertSee('جرب نسبة واحدة في كل مرة', false);
    }

    public function test_a_tip_from_a_thread_keeps_its_source_link(): void
    {
        Tip::query()->create([
            'topic' => 'performance',
            'body' => 'لو الفوحان ضعيف نزّل نسبة الزيت شوية.',
            'source_url' => 'https://www.facebook.com/groups/658672759525736/posts/1459386699454334/',
            'source_label' => 'مستلزمات وعطور الجامع الاحمر — جروب فيسبوك عام',
            'is_site_knowledge' => false,
            'is_published' => true,
        ]);

        $this->get('/tips')
            ->assertOk()
            ->assertSee('https://www.facebook.com/groups/658672759525736/posts/1459386699454334/', false)
            ->assertSee('مستلزمات وعطور الجامع الاحمر', false);
    }
}
