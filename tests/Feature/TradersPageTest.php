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
            'is_verified' => true,
            'source_kind' => House::SOURCE_GROUP,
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
            'is_verified' => true,
            'source_kind' => House::SOURCE_WEB,
            'source_url' => 'https://example.com/listing',
        ]);

        $this->get('/traders')
            ->assertSee(__('site.house.kind.supplier'))
            ->assertSee(__('site.traders.source_web'));
    }

    public function test_two_shops_from_one_directory_page_both_land(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'traders').'.json';

        file_put_contents($file, json_encode(['records' => [
            [
                'name' => 'محل أول',
                'kind' => 'shop',
                'area' => 'العتبة',
                'source_url' => 'https://invest.albanknote.com/selling-wholesale-perfumes',
            ],
            [
                'name' => 'محل تاني',
                'kind' => 'shop',
                'area' => 'الموسكي',
                'source_url' => 'https://invest.albanknote.com/selling-wholesale-perfumes',
            ],
        ]], JSON_UNESCAPED_UNICODE));

        $this->artisan('traders:import', ['file' => $file])->assertSuccessful();

        $this->assertSame(2, House::query()->where('kind', House::KIND_SHOP)->count());

        @unlink($file);
    }

    public function test_a_directory_name_shows_without_a_badge(): void
    {
        House::query()->create([
            'slug' => 'mhl-mn-aldlyl',
            'name' => 'محل من الدليل',
            'kind' => House::KIND_SHOP,
            'area' => 'شبرا',
            'is_verified' => false,
            'source_url' => 'https://invest.albanknote.com/selling-wholesale-perfumes',
        ]);

        $this->get('/traders')
            ->assertSee('محل من الدليل')
            ->assertDontSee(__('site.traders.source_web_unchecked'))
            ->assertDontSee('chip-ok', false);
    }

    public function test_a_supplier_whose_website_is_dead_is_not_published_as_verified(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'traders').'.csv';

        file_put_contents($path, implode("\n", [
            'الاسم,النوع,بيبيع إيه,المنطقة/المحافظة,العنوان,موقع,لينك المصدر,نوع المصدر,التحقق,ملاحظات',
            'شركة شام,مورد مواد خام,زيوت عطرية,,,https://shamperfeme.com,https://example.com/dir,دليل تجار (albanknote),directory,',
            'شركة سقارة,مورد مواد خام,زيوت عطرية,,,https://sakkaraessentialoil.com,https://example.com/dir,دليل تجار (albanknote),directory,',
        ]));

        $this->artisan('traders:import', ['file' => $path])->assertSuccessful();

        $sham = House::query()->where('name', 'شركة شام')->firstOrFail();
        $this->assertFalse($sham->is_verified);
        $this->assertNull($sham->website);

        // A site that answers still counts.
        $sakkara = House::query()->where('name', 'شركة سقارة')->firstOrFail();
        $this->assertTrue($sakkara->is_verified);
        $this->assertSame('https://sakkaraessentialoil.com', $sakkara->website);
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
