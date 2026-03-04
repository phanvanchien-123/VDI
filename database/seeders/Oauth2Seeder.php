<?php

namespace Database\Seeders;

use App\Models\Oauth2Client;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class Oauth2Seeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $serviceName = 'Zoho People';
        
        // Check if required env variables are set
        if (!env('INIT_ZOHOPEOPLE_CLIENTID')) {
            $this->command->warn('INIT_ZOHOPEOPLE_CLIENTID not set in .env file. Skipping OAuth2 client seeding.');
            return;
        }
        
        // Parse scopes from env - convert comma-separated string to array
        $scopesEnv = env('INIT_ZOHOPEOPLE_SCOPES', '');
        $scopes = $scopesEnv ? array_map('trim', explode(',', $scopesEnv)) : [];
        
        $client = Oauth2Client::updateOrCreate(
            ['service_slug' => Str::slug($serviceName)],
            [
            'service' => $serviceName,
            'client_id' => env('INIT_ZOHOPEOPLE_CLIENTID'),
            'client_secret' => env('INIT_ZOHOPEOPLE_CLIENTSECRET'),
            'authorize_url' => env('INIT_ZOHOPEOPLE_AUTH'),
            'access_token_url' => env('INIT_ZOHOPEOPLE_ACCESSTOKEN'),
            'refresh_token_url' => env('INIT_ZOHOPEOPLE_REFRESHTOKEN'),
            'revoke_token_url' => env('INIT_ZOHOPEOPLE_REVOKETOKEN'),
            'scopes' => $scopes,
            'status' => 'active',
            'created_by' => null,
            ]
        );
        
        $this->command->info('OAuth2 client seeded successfully.');
    }
}