<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Models\ApiClient;

class ApiClientSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tokenHash = env('INIT_TOKEN_API');
        
        if (!$tokenHash) {
            $this->command->warn('INIT_TOKEN_API not set in .env file. Skipping API client seeding.');
            return;
        }

        ApiClient::updateOrCreate(
            ['token_hash' => $tokenHash],
            ['name' => 'API 1']
        );
        
        $this->command->info('API client seeded successfully.');
    }
}
