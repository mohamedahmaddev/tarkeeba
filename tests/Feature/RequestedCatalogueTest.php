<?php

namespace Tests\Feature;

use App\Models\Oil;
use App\Models\Section;
use Database\Seeders\RequestedCatalogueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequestedCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_zara_gold_is_sourced_and_reseeding_does_not_duplicate_it(): void
    {
        Section::create(['slug' => 'tarkeebat', 'name_ar' => 'تركيبات عطرية', 'name_en' => 'Compositions']);
        $this->seed(RequestedCatalogueSeeder::class);
        $this->seed(RequestedCatalogueSeeder::class);
        $oil = Oil::query()->where('slug', 'zara-gold')->sole();
        $this->assertSame(1, $oil->sources()->count());
        $this->assertNull($oil->inspired_by);
        $this->get($oil->url())->assertOk()->assertSee('زارا جولد')->assertSee($oil->sources()->first()->url, false);
        $this->get('/search?q=zara+gold&type=oils')->assertOk()->assertSee($oil->url(), false);
    }
}
