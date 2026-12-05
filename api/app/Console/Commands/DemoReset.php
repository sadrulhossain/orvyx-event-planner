<?php

namespace App\Console\Commands;

use Database\Seeders\Site\SiteDataSeeder;
use Illuminate\Console\Command;

/**
 * Wipes the database and loads the demo (the normal seeders, then the sample data). Development and demo servers only:
 * it refuses to run when APP_ENV is production.
 */
class DemoReset extends Command
{
    protected $signature = 'demo:reset {--force : Do not ask for confirmation}';

    protected $description = 'Drop every table, migrate, seed and load the demo data (never in production)';

    public function handle(): int
    {
        if ($this->laravel->isProduction()) {
            $this->error('demo:reset is disabled when APP_ENV=production.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('This DELETES all data in the database. Continue?')) {
            $this->line('Cancelled.');

            return self::FAILURE;
        }

        $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
        $this->call('db:seed', ['--class' => SiteDataSeeder::class, '--force' => true]);
        $this->info('Demo data loaded.');

        return self::SUCCESS;
    }
}
