<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    /**
     * Initial content. Safe to run more than once: nothing is duplicated or overwritten.
     * No user accounts are created here: create the Super Admin with
     *   php artisan admin:create-super-admin
     */
    public function run(): void
    {
        $this->call(ContentSeeder::class);

        Artisan::call('content:import-tours');
        $this->command?->info(trim(Artisan::output()));
    }
}
