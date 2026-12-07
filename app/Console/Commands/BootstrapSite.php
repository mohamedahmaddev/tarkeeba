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

        // The Q&A examples arrive after the first release, so they are checked
        // on their own and only when there is not a single question yet.
        if (! Question::query()->exists()) {
            $this->call('db:seed', ['--class' => 'Database\\Seeders\\QaSeeder', '--force' => true]);
            $this->info('Seeded the Q&A samples.');
        }

        if (! User::query()->where('is_team', true)->exists()) {
            $this->call('db:seed', ['--class' => 'Database\\Seeders\\TeamContentSeeder', '--force' => true]);
            $this->info('Seeded the team accounts and their questions.');
        }

        app(BadgeService::class)->ensureDefinitions();

        return self::SUCCESS;
    }
}
