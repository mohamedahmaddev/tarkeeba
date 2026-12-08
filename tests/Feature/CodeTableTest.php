<?php

namespace Tests\Feature;

use App\Models\CodeHouseMatch;
use App\Models\House;
use App\Models\Oil;
use App\Models\PerfumeCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CodeTableTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->seed(\Database\Seeders\MarketHousesSeeder::class);
        $this->seed(\Database\Seeders\CodeMatchSeeder::class);
    }

    public function test_the_code_table_lists_codes_with_their_houses(): void
    {
        $this->get('/codes')
            ->assertStatus(200)
            ->assertSee('سوفاج')
            ->assertSee('لوزي')
            ->assertSee('21%')
            ->assertSee(__('codes.source'));
    }

    public function test_a_code_page_shows_the_house_and_the_ratio(): void
    {
        $this->get('/codes/sauvage')
            ->assertStatus(200)
            ->assertSee('سوفاج')
            ->assertSee('لوزي')
            ->assertSee('21%')
            ->assertSee(__('codes.evidence.comparison'));
    }

    public function test_a_code_with_no_answer_is_shown_as_open(): void
    {
        $this->get('/codes/pink-sugar')
            ->assertStatus(200)
            ->assertSee('بينك شوجر')
            ->assertSee(__('codes.evidence.open'));

        $this->get('/codes')->assertSee(__('codes.labels.open'));
    }

    public function test_the_house_filter_narrows_the_table(): void
    {
        $this->get('/codes?house=labron')
            ->assertStatus(200)
            ->assertSee('روسنتو ماتيو')
            ->assertDontSee('جوكر');
    }

    public function test_a_house_page_lists_the_codes_it_is_named_for(): void
    {
        $house = House::query()->where('slug', 'labron')->firstOrFail();

        $this->get($house->url())
            ->assertStatus(200)
            ->assertSee('جود فاير');
    }

    public function test_an_oil_page_links_to_the_code_table(): void
    {
        $oil = Oil::query()->create([
            'slug' => 'test-sauvage-clone',
            'name' => 'سوفاج',
            'name_en' => 'Sauvage',
            'is_published' => true,
            'kind' => 'clone',
        ]);

        $this->get($oil->url())
            ->assertStatus(200)
            ->assertSee(route('codes.index'), false)
            ->assertSee(route('codes.show', 'sauvage'), false);
    }

    public function test_the_troubleshooting_guide_loads_with_the_causes(): void
    {
        $this->get('/guide/troubleshooting')
            ->assertStatus(200)
            ->assertSee(__('guide.troubleshooting.title'))
            ->assertSee('DPG')
            ->assertSee(__('guide.troubleshooting.causes_title'));
    }

    public function test_seeding_twice_does_not_duplicate_rows(): void
    {
        $before = CodeHouseMatch::query()->count();

        $this->seed(\Database\Seeders\CodeMatchSeeder::class);

        $this->assertSame($before, CodeHouseMatch::query()->count());
        $this->assertSame(20, PerfumeCode::query()->count());
    }

    public function test_the_english_copy_exists(): void
    {
        app()->setLocale('en');

        $this->assertSame('Perfume codes: which house is closest', __('codes.title'));
        $this->assertSame('Codes', __('codes.nav'));
    }
}
