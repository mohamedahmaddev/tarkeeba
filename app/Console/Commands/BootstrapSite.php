<?php

namespace App\Console\Commands;

use App\Models\Formula;
use App\Models\User;
use Illuminate\Console\Command;

class BootstrapSite extends Command
{
    protected $signature = 'site:bootstrap';

    protected $description = 'Seed the example content the first time the database is empty';

    public function handle(): int
    {
        $admin = User::query()->where('is_admin', true)->exists();

        if (Formula::query()->exists() && $admin) {
            $this->info('Content already present, nothing to seed.');

            return self::SUCCESS;
        }

        $this->call('db:seed', ['--force' => true]);
        $this->info('Seeded.');

        return self::SUCCESS;
    }
}
