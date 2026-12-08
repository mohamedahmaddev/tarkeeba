<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UnitsSeeder::class,
            StructureSeeder::class,
            PeopleSeeder::class,
            CatalogSeeder::class,
            FormulaSeeder::class,
            CommunitySeeder::class,
            QaSeeder::class,
            ReviewSeeder::class,
            AggregateSeeder::class,
            MakersSeeder::class,
        ]);
    }
}
