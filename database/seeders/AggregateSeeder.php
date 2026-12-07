<?php

namespace Database\Seeders;

use App\Models\Formula;
use App\Models\Oil;
use App\Models\OilOffer;
use App\Services\AggregateService;
use Illuminate\Database\Seeder;

class AggregateSeeder extends Seeder
{
    public function run(): void
    {
        $aggregates = app(AggregateService::class);

        Formula::query()->chunk(50, fn ($formulas) => $formulas->each(fn (Formula $formula) => $aggregates->refreshFormula($formula)));
        OilOffer::query()->chunk(50, fn ($offers) => $offers->each(fn (OilOffer $offer) => $aggregates->refreshOffer($offer)));
        Oil::query()->chunk(50, fn ($oils) => $oils->each(fn (Oil $oil) => $aggregates->refreshOil($oil)));
    }
}
