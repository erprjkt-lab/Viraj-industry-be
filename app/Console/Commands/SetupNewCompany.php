<?php

namespace App\Console\Commands;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;

class SetupNewCompany extends Command
{
    protected $signature = 'company:setup
                            {--fresh : Drop all tables and re-migrate before seeding (destructive)}';

    protected $description = 'Set up a blank database for a new company: run migrations and seed all master data';

    public function handle(): int
    {
        if ($this->option('fresh')) {
            $this->warn('Dropping all tables and re-migrating...');
            $this->call('migrate:fresh');
        } else {
            $this->call('migrate');
        }

        $this->call('db:seed', ['--class' => DatabaseSeeder::class]);

        $this->newLine();
        $this->info('New company setup complete. Master data is ready.');
        $this->line('Default login: admin@example.com / password');

        return self::SUCCESS;
    }
}
