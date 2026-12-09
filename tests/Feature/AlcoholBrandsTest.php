<?php

namespace Tests\Feature;

use App\Models\AlcoholBrand;
use Database\Seeders\AlcoholBrandsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlcoholBrandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_alcohol_page_lists_brands_by_strength_only(): void
    {
        $this->seed(AlcoholBrandsSeeder::class);

        $page = $this->get('/alcohols');
        $page->assertOk();
        $page->assertSee(__('site.alcohol.brands.title'));

        foreach (['بيراميدز كيميكالز', 'فيوتشر فارما', 'العالمية', 'فيلار', 'أرومايكا'] as $name) {
            $page->assertSee($name);
        }

        $page->assertSee('96% و99%');
        $page->assertSee('97%');
        $this->assertSame(5, AlcoholBrand::count());
    }

    public function test_a_brand_with_no_stated_strength_says_so_and_is_not_guessed(): void
    {
        $this->seed(AlcoholBrandsSeeder::class);

        $aroma = AlcoholBrand::query()->where('name_ar', 'أرومايكا')->firstOrFail();
        $this->assertNull($aroma->strength);

        $this->get('/alcohols')->assertSee(__('site.alcohol.brands.unknown'));
    }

    public function test_no_pack_size_or_price_appears_in_the_brand_rows(): void
    {
        $this->seed(AlcoholBrandsSeeder::class);

        // The rows themselves are checked, not the whole page: the type cards
        // above quote what makers said, and a litre comes up there.
        $html = $this->get('/alcohols')->getContent();
        $start = strpos($html, __('site.alcohol.brands.title'));
        $this->assertNotFalse($start);

        $rows = substr($html, $start);
        $body = substr($rows, (int) strpos($rows, '<tbody>'), (int) strpos($rows, '</tbody>') - (int) strpos($rows, '<tbody>'));

        $this->assertStringContainsString('بيراميدز', $body);
        foreach (['لتر', 'جنيه', 'سعر'] as $banned) {
            $this->assertStringNotContainsString($banned, $body);
        }
    }
}
