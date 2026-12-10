<?php

namespace Tests\Feature;

use App\Models\AlcoholType;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The «قبل ما تختار» block on the alcohol page: what it says, where each
 * line's source is named, and that it can be pulled from إعدادات الموقع.
 */
class AlcoholGuideTest extends TestCase
{
    use RefreshDatabase;

    private function seedOneType(): void
    {
        AlcoholType::query()->create([
            'slug' => 'test-96',
            'name_ar' => 'كحول تجريبي 96%',
            'name_en' => 'Test alcohol 96%',
            'strength' => '96%',
            'status' => 'recommended',
            'summary_ar' => 'سطر تجريبي.',
            'summary_en' => 'A test line.',
            'source_note' => 'r/EgyFragrance',
            'position' => 1,
        ]);
    }

    public function test_the_guide_is_on_the_alcohol_page_by_default(): void
    {
        $this->seedOneType();

        $response = $this->get('/alcohols');

        $response->assertOk();
        $response->assertSee(__('site.alcohol.guide.title'), false);
        $response->assertSee(__('site.alcohol.guide.uses_title'), false);
        $response->assertSee(__('site.alcohol.guide.dilution_title'), false);
        $response->assertSee(__('site.alcohol.guide.safety_title'), false);
    }

    public function test_every_line_names_a_source(): void
    {
        $this->seedOneType();

        $html = $this->get('/alcohols')->getContent();

        foreach (['uses', 'dilution', 'safety'] as $part) {
            foreach (__('site.alcohol.guide.'.$part) as $item) {
                $this->assertNotEmpty($item['source'], "a {$part} line has no source");
                $this->assertStringContainsString(e($item['source']), $html);
            }
        }
    }

    public function test_the_switch_hides_the_guide(): void
    {
        $this->seedOneType();
        app(Settings::class)->set('alcohol_guide', false);

        $response = $this->get('/alcohols');

        $response->assertOk();
        $response->assertDontSee(__('site.alcohol.guide.title'), false);
        $response->assertSee(__('site.alcohol.title'), false);
    }

}
