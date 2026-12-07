<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            StructureSeeder::class,
            PeopleSeeder::class,
            CatalogSeeder::class,
            FormulaSeeder::class,
            ReviewSeeder::class,
            AggregateSeeder::class,
        ]);
    }
}
