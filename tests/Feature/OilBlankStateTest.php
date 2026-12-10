<?php

namespace Tests\Feature;

use App\Models\Oil;
use App\Models\Report;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A row nobody has described yet: the page says so, stays out of search, and
 * a member can send a description into the review queue.
 */
class OilBlankStateTest extends TestCase
{
    use RefreshDatabase;

    private function oil(string $slug, ?string $description): Oil
    {
        return Oil::query()->create([
            'slug' => $slug,
            'name' => 'زيت تجريبي '.$slug,
            'name_en' => 'Test oil '.$slug,
            'description' => $description,
            'is_published' => true,
            'kind' => 'clone',
            'inspired_by' => 'Sauvage',
        ]);
    }

    public function test_a_row_without_a_description_says_so_and_stays_out_of_search(): void
    {
        $oil = $this->oil('blank-oil', null);

        $response = $this->get($oil->url());

        $response->assertOk();
        $response->assertSee(__('site.oil.blank.title'), false);
        $response->assertSee(__('site.oil.blank.original'), false);
        $response->assertSee('noindex,follow', false);
    }

    public function test_a_described_row_has_no_blank_notice_and_no_noindex(): void
    {
        $oil = $this->oil('described-oil', 'عود هندي دخاني وحلو.');

        $response = $this->get($oil->url());

        $response->assertOk();
        $response->assertDontSee(__('site.oil.blank.title'), false);
        $response->assertDontSee('noindex', false);
        $response->assertSee('عود هندي دخاني وحلو.', false);
    }

    public function test_a_visitor_sees_no_form(): void
    {
        $oil = $this->oil('visitor-oil', null);

        $response = $this->get($oil->url());

        $response->assertOk();
        $response->assertDontSee(__('site.oil.blank.submit'), false);
    }

    public function test_a_member_can_send_a_description_into_the_queue(): void
    {
        $oil = $this->oil('member-oil', null);
        $user = User::factory()->create(['username' => 'member_'.str()->random(6)]);

        $response = $this->actingAs($user)->post(route('reports.store', ['type' => 'oil', 'id' => $oil->id]), [
            'reason' => 'description',
            'details' => 'ريحته دخانية وحلوة، وبيثبت في القاعدة.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', __('site.report.thanks'));

        $this->assertDatabaseHas('reports', [
            'user_id' => $user->id,
            'reportable_type' => $oil->getMorphClass(),
            'reportable_id' => $oil->id,
            'reason' => 'description',
        ]);
    }

    public function test_a_second_description_from_the_same_member_does_not_duplicate(): void
    {
        $oil = $this->oil('twice-oil', null);
        $user = User::factory()->create(['username' => 'member_'.str()->random(6)]);

        foreach (['أول وصف', 'تاني وصف'] as $text) {
            $this->actingAs($user)->post(route('reports.store', ['type' => 'oil', 'id' => $oil->id]), [
                'reason' => 'description',
                'details' => $text,
            ]);
        }

        $this->assertSame(1, Report::query()->where('reason', 'description')->count());
    }

    public function test_the_switch_hides_the_form(): void
    {
        $oil = $this->oil('switch-oil', null);
        $user = User::factory()->create(['username' => 'member_'.str()->random(6)]);
        app(Settings::class)->set('oil_description_form', false);

        $response = $this->actingAs($user)->get($oil->url());

        $response->assertOk();
        $response->assertDontSee(__('site.oil.blank.submit'), false);
        $response->assertSee(__('site.oil.blank.title'), false);
    }
}
