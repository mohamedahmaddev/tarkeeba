<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\User;
use App\Services\Settings;
use App\Support\SiteSwitches;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['username' => 'admin_'.str()->random(6), 'is_admin' => true]);
    }

    /** The form posts every switch, so a key left out of $on is posted as off. */
    private function saveSettings(array $on = []): void
    {
        $payload = [];

        foreach (array_keys(SiteSwitches::all()) as $key) {
            $payload[$key] = in_array($key, $on, true) ? '1' : '0';
        }

        $this->actingAs($this->admin())->patch('/admin/settings', $payload)->assertRedirect();
    }

    private function trader(): House
    {
        return House::query()->create([
            'slug' => 'mhl-llakhbar',
            'name' => 'محل للاختبار',
            'kind' => House::KIND_SHOP,
            'area' => 'العتبة',
            'stocks' => 'كحول 96',
            'is_verified' => true,
            'source_kind' => House::SOURCE_WEB,
            'source_url' => 'https://example.com/shop',
        ]);
    }

    public function test_the_settings_screen_lists_every_switch_in_arabic(): void
    {
        $page = $this->actingAs($this->admin())->get('/admin/settings');
        $page->assertOk();
        $page->assertSee('إعدادات الموقع');
        $page->assertDontSee('site.admin.');

        foreach (SiteSwitches::all() as $key => $definition) {
            $page->assertSee($key);
            $page->assertSee($definition['label']);
        }
    }

    public function test_the_question_and_oil_notes_are_switched_from_the_admin_screen(): void
    {
        $this->get('/questions')->assertOk()->assertSee(__('site.safety.ratios_body'));
        $this->get('/oils')->assertOk()->assertSee(__('site.safety.reference_scope'));

        $payload = array_fill_keys(array_keys(SiteSwitches::all()), '1');
        $payload['questions_safety_line'] = '0';
        $payload['questions_stats'] = '0';
        $payload['oils_reference_scope'] = '0';
        $payload['codes_numbers_note'] = '0';
        $payload['codes_source_note'] = '0';

        $this->actingAs($this->admin())->patch('/admin/settings', $payload)->assertRedirect();

        $this->get('/questions')->assertOk()
            ->assertDontSee(__('site.safety.ratios_body'))
            ->assertDontSee('qa-stats', false);
        $this->get('/oils')->assertOk()->assertDontSee(__('site.safety.reference_scope'));
        $this->get('/codes')->assertOk()
            ->assertDontSee(__('codes.numbers.lead'))
            ->assertDontSee(__('codes.source'))
            ->assertDontSee(__('codes.caveat'));
    }

    public function test_the_traders_note_is_off_by_default_and_can_be_switched_on(): void
    {
        $this->trader();

        $this->get('/traders')->assertOk()->assertDontSee(__('site.traders.directory_note'));

        $this->saveSettings(['traders_note', ...array_keys(SiteSwitches::group('أقسام الموقع'))]);

        $this->assertTrue(app(Settings::class)->on('traders_note'));
        $this->get('/traders')->assertSee(__('site.traders.directory_note'));
    }

    public function test_the_verified_badge_can_be_switched_off_without_a_deploy(): void
    {
        $this->trader();

        $this->get('/traders')->assertSee(__('site.traders.verified'));

        $this->saveSettings(array_keys(SiteSwitches::group('أقسام الموقع')));

        $page = $this->get('/traders');
        $page->assertOk();
        $page->assertDontSee(__('site.traders.verified'));
        $page->assertDontSee('العتبة');
        $page->assertDontSee('كحول 96');
    }

    public function test_a_switched_off_section_leaves_the_nav_and_answers_404(): void
    {
        $this->get('/traders')->assertOk();

        $this->saveSettings(array_values(array_filter(
            array_keys(SiteSwitches::all()),
            fn (string $key) => $key !== 'section_traders',
        )));

        $this->get('/traders')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee(route('traders.index'), false);
    }
}
