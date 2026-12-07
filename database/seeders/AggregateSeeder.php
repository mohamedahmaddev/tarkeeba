<?php

namespace Database\Seeders;

use App\Models\Formula;
use App\Models\Oil;
use App\Models\OilOffer;
use App\Models\User;
use App\Services\ReputationService;
use App\Services\ReviewService;
use Illuminate\Database\Seeder;

class AggregateSeeder extends Seeder
{
    public function run(): void
    {
        $reviews = app(ReviewService::class);
        $reputation = app(ReputationService::class);

        foreach (Oil::query()->withCount(['offers', 'formulas'])->get() as $oil) {
            $oil->forceFill([
                'offers_count' => $oil->offers_count,
                'formulas_count' => $oil->formulas_count,
            ])->save();

            $reviews->refreshAggregate($oil);
        }

        foreach (OilOffer::query()->get() as $offer) {
            $reviews->refreshAggregate($offer);
        }

        foreach (Formula::query()->get() as $formula) {
            $reviews->refreshAggregate($formula);
        }

        foreach (User::query()->get() as $user) {
            $reputation->recalculate($user);
        }

        cache()->forget('site.stats');
    }
}
