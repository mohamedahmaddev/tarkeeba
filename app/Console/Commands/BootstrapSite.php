<?php

namespace App\Console\Commands;

use App\Models\Formula;
use App\Models\Question;
use App\Models\User;
use App\Services\BadgeService;
use Illuminate\Console\Command;

class BootstrapSite extends Command
{
    protected $signature = 'site:bootstrap';

    protected $description = 'Seed the example content the first time the database is empty';

    public function handle(): int
    {
        $admin = User::query()->where('is_admin', true)->exists();

        if (! Formula::query()->exists() || ! $admin) {
            $this->call('db:seed', ['--force' => true]);
            $this->info('Seeded the catalog and the community examples.');
        } else {
            $this->info('Content already present, nothing to seed.');
        }

        // These run on every boot. Each is idempotent, and the team seeder also
        // removes any editorial thread outside the published list, so the site
        // always shows the count the owner set.
        $this->call('db:seed', ['--class' => 'Database\\Seeders\\QaSeeder', '--force' => true]);
        $this->call('db:seed', ['--class' => 'Database\\Seeders\\TeamContentSeeder', '--force' => true]);
        $this->call('db:seed', ['--class' => 'Database\\Seeders\\TeamContentMoreSeeder', '--force' => true]);
        $this->call('db:seed', ['--class' => 'Database\\Seeders\\EgyptianThreadsSeeder', '--force' => true]);
        $this->call('db:seed', ['--class' => 'Database\\Seeders\\CommunityAccountsSeeder', '--force' => true]);
        $this->call('db:seed', ['--class' => 'Database\\Seeders\\TipsSeeder', '--force' => true]);

        $this->call('oils:import-reference');
        $this->call('oils:link-components');
        $this->call('oils:import-hamed');
        $this->call('oils:import-ew');
        $this->call('db:seed', ['--class' => 'Database\Seeders\RequestedCatalogueSeeder', '--force' => true]);
        $this->call('db:seed', ['--class' => 'Database\\Seeders\\AlcoholTypesSeeder', '--force' => true]);
        $this->call('db:seed', ['--class' => 'Database\\Seeders\\MakersSeeder', '--force' => true]);
        $this->call('db:seed', ['--class' => 'Database\\Seeders\\MarketHousesSeeder', '--force' => true]);
        $this->call('db:seed', ['--class' => 'Database\\Seeders\\MarketAlcoholsSeeder', '--force' => true]);
        $this->call('db:seed', ['--class' => 'Database\\Seeders\\AlcoholBrandsSeeder', '--force' => true]);
        $this->call('db:seed', ['--class' => 'Database\\Seeders\\CodeMatchSeeder', '--force' => true]);
        $this->call('db:seed', ['--class' => 'Database\Seeders\CodeOriginalsSeeder', '--force' => true]);
        $this->call('search:rebuild');

        app(BadgeService::class)->ensureDefinitions();

        return self::SUCCESS;
    }
}
