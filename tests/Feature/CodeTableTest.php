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
        $this->seed(\Database\Seeders\CodeOriginalsSeeder::class);
    }

    public function test_the_code_table_lists_codes_with_their_houses(): void
    {
        $this->get('/codes')
            ->assertStatus(200)
            ->assertSee('سوفاج')
            ->assertSee('لوزي')
            ->assertSee(__('codes.source'))
            ->assertSee(__('codes.numbers.lead'));
    }

    public function test_a_poll_code_shows_vote_shares_and_never_a_mixing_ratio(): void
    {
        $this->get('/codes/sauvage')
            ->assertStatus(200)
            ->assertSee('سوفاج')
            ->assertSee('لوزي')
            ->assertSee(__('codes.evidence.poll'))
            ->assertSee(__('codes.labels.poll_share'))
            ->assertSee('آراء الأعضاء')
            ->assertSee('21% من آراء الأعضاء')
            ->assertSee(__('codes.labels.poll_options', ['count' => 24]))
            ->assertDontSee(__('codes.labels.mixing'));

        $code = PerfumeCode::query()->where('slug', 'sauvage')->firstOrFail();

        $this->assertSame(24, $code->poll_options);
        $this->assertSame(24, $code->pollMatches()->count());
        $this->assertSame(0, $code->mixingMatches()->count());
        $this->assertTrue($code->pollMatches()->every(fn ($match) => $match->isPollShare()));
    }

    public function test_a_small_poll_says_how_small_it_is(): void
    {
        $this->get('/codes/rosendo-mateo')
            ->assertStatus(200)
            ->assertSee('روسنتو ماتيو 5')
            ->assertSee('عينة صغيرة: ٣ أصوات بس')
            ->assertSee('38% من آراء الأعضاء')
            ->assertDontSee(__('codes.labels.mixing'));

        $this->assertSame(9, PerfumeCode::query()->where('slug', 'rosendo-mateo')->firstOrFail()->pollMatches()->count());
    }

    public function test_a_mixing_code_shows_its_ratio_and_no_poll_share(): void
    {
        $this->get('/codes/good-fire')
            ->assertStatus(200)
            ->assertSee(__('codes.labels.mixing'))
            ->assertSee('20/100')
            ->assertDontSee(__('codes.labels.poll_share'));

        $code = PerfumeCode::query()->where('slug', 'good-fire')->firstOrFail();

        $this->assertSame(0, $code->pollMatches()->count());
        $this->assertSame('20/100', $code->mixingMatches()->first()->ratio);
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

    public function test_the_guide_explains_projection_and_the_imperial_price_is_shown(): void
    {
        $this->get('/guide/troubleshooting')
            ->assertStatus(200)
            ->assertSee(__('guide.troubleshooting.mechanism_title'))
            ->assertSee('التركيز العالي هو اللي بيكتم الفواحان')
            ->assertSee(__('guide.troubleshooting.mechanism_alt_title'))
            ->assertSee('باندا مست');

        $this->get('/codes/imperial-valley')
            ->assertStatus(200)
            ->assertSee('اتراكتيف')
            ->assertSee('٨١٠٠')
            ->assertSee('٥٠ جم');
    }

    public function test_a_code_page_names_the_original_and_links_the_source(): void
    {
        $this->get('/codes/sauvage')
            ->assertStatus(200)
            ->assertSee(__('codes.labels.original'))
            ->assertSee('Sauvage')
            ->assertSee('Dior')
            ->assertSee('ewperfumes.com/shop/sauvage-dior-inspired', false)
            ->assertSee(__('codes.labels.original_note'));
    }

    public function test_a_compound_maker_is_labelled_instead_of_being_called_an_oil_house(): void
    {
        $givaudan = House::query()->where('name', 'جيفودان')->firstOrFail();
        $this->assertSame(House::KIND_COMPOUND, $givaudan->kind);

        $this->get($givaudan->url())
            ->assertStatus(200)
            ->assertSee(__('site.house.kind.compound'));

        $lozy = House::query()->where('name', 'لوزي')->firstOrFail();
        $this->assertSame(House::KIND_CLONE, $lozy->kind);
    }

    public function test_house_descriptions_are_plain_and_the_source_sits_once_at_the_bottom(): void
    {
        $givaudan = House::query()->where('name', 'جيفودان')->firstOrFail();
        $this->assertStringContainsString('شركة مركبات عطرية', (string) $givaudan->description);
        $this->assertStringNotContainsString('بنسبة', (string) $givaudan->description);
        $this->assertStringNotContainsString('المصدر:', (string) $givaudan->description);

        $page = $this->get($givaudan->url())->assertStatus(200)->getContent();
        $this->assertSame(1, substr_count($page, 'المصدر: مجموعة الجامع الاحمر'));

        $lozy = House::query()->where('name', 'لوزي')->firstOrFail();
        $this->assertStringNotContainsString('%', (string) $lozy->description);
        $this->assertStringNotContainsString('المصدر:', (string) $lozy->description);

        $pollOnly = House::query()->where('name', 'HM')->firstOrFail();
        $this->assertStringContainsString('مفيش كلام مكتوب عنه', (string) $pollOnly->description);
    }
}
