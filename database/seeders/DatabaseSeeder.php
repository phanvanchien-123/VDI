<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(SuperAdminSeeder::class);
        $this->call(Oauth2Seeder::class);
        $this->call(ApiClientSeeder::class);
        // Reset PostgreSQL sequences after seeding
        if (config('database.default') === 'pgsql') {
            Artisan::call('db:reset-sequences');
            $this->command->info('PostgreSQL sequences have been reset.');
        }
    }
}
