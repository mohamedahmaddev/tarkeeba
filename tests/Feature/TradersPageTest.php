<?php

namespace Tests\Feature;

use App\Models\House;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TradersPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_traders_page_shows_a_supplier_with_what_it_stocks_and_its_post(): void
    {
        House::query()->create([
            'slug' => 'mward-alkhwl-alsham',
            'name' => 'مورد الكحول الشام',
            'kind' => House::KIND_SUPPLIER,
            'area' => 'العباسية',
            'stocks' => 'كحول 96، كحول 70',
            'source_url' => 'https://www.facebook.com/groups/658672759525736/posts/1449503920442612',
        ]);

        $page = $this->get('/traders');
        $page->assertOk();
        $page->assertSee(__('site.traders.title'));
        $page->assertSee('مورد الكحول الشام');
        $page->assertSee('العباسية');
        $page->assertSee('كحول 96');
        $page->assertSee(__('site.traders.source'));
        $page->assertSee('posts/1449503920442612', false);
    }

    public function test_the_old_shops_address_goes_to_the_traders_page(): void
    {
        $this->get('/shops')->assertRedirect('/traders');
    }

    public function test_a_supplier_page_is_not_presented_as_a_perfume_house(): void
    {
        House::query()->create([
            'slug' => 'mward-zywt',
            'name' => 'مورد زيوت',
            'kind' => House::KIND_SUPPLIER,
        ]);

        $this->get('/traders')->assertSee(__('site.house.kind.supplier'));
    }

    public function test_the_import_keeps_phone_numbers_and_prices_out(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'traders').'.json';

        file_put_contents($file, json_encode(['records' => [
            [
                'name' => 'مورد كحول',
                'kind' => 'supplier',
                'area' => 'الموسكي',
                'stocks' => 'كحول 96',
                'source_url' => 'https://www.facebook.com/groups/658672759525736/posts/1',
            ],
            [
                'name' => 'مورد بضاعة',
                'kind' => 'supplier',
                'stocks' => 'كحول 96 بسعر 40 جنيه',
                'source_url' => 'https://www.facebook.com/groups/658672759525736/posts/2',
            ],
            [
                'name' => 'مورد مقفول',
                'kind' => 'supplier',
                'source_url' => 'https://www.facebook.com/groups/658672759525736/posts/3',
                'readable_without_joining' => false,
            ],
        ]], JSON_UNESCAPED_UNICODE));

        $this->artisan('traders:import', ['file' => $file])->assertSuccessful();

        $this->assertSame(1, House::query()->where('kind', House::KIND_SUPPLIER)->count());
        $this->assertSame('مورد كحول', House::query()->first()->name);
        $this->assertNull(House::query()->where('name', 'مورد مقفول')->first());

        @unlink($file);
    }
}
