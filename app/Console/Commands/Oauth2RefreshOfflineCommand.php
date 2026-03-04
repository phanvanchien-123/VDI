<?php

namespace App\Console\Commands;

use App\Models\Oauth2Client;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use ZohoPeople\RecordOperation;

class Oauth2RefreshOfflineCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:oauth2-refresh-offline';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check and refresh Zoho access tokens before they expire';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🔍 Checking Zoho tokens...');

        try {
            $serviceSlug = 'zoho-people';
            $clients = Oauth2Client::where('service_slug', $serviceSlug)
                ->where('status', 'active')
                ->get();

            if ($clients->isEmpty()) {
                $this->error('No active OAuth2 client found for: ' . $serviceSlug);
                Log::channel('oauth2')->warning('No active OAuth2 client found', [
                    'service_slug' => $serviceSlug,
                ]);
                return Command::FAILURE;
            }

            $overallSuccess = true;

            foreach ($clients as $client) {
                $oldAccessToken = $client->access_token;
                $oldExpiresAt = $client->expires_at;

                $this->info("📋 Client ID: {$client->client_id}");
                $this->info("📅 Expires At: " . ($oldExpiresAt ? Carbon::parse($oldExpiresAt)->toDateTimeString() : 'N/A'));

                // Check if refresh is needed (10 minutes before expiry)
                $needsRefresh = false;
                $reason = '';
                $remainingMinutes = null;

                if (empty($client->access_token)) {
                    $needsRefresh = !empty($client->refresh_token);
                    $reason = $needsRefresh ? 'No access token, needs refresh' : 'No access token and no refresh token';
                } elseif ($client->expires_at) {
                    $expiresAt = Carbon::parse($client->expires_at);
                    $skewedExpiry = $expiresAt->copy()->subMinutes(10);
                    $needsRefresh = now()->greaterThanOrEqualTo($skewedExpiry);
                    $remainingMinutes = now()->diffInMinutes($expiresAt, false);
                    
                    $reason = $needsRefresh 
                        ? "Token expires in {$remainingMinutes} min (refreshing early)"
                        : "Token valid for {$remainingMinutes} more minutes";
                } else {
                    $reason = 'Token has no expiration time';
                }

                $this->info("🔍 Status: {$reason}");

                if (!$needsRefresh) {
                    $this->info("Token still valid, no refresh needed");
                    Log::channel('oauth2')->info('Token valid, skip refresh', [
                        'client_id' => $client->client_id,
                        'expires_at' => $oldExpiresAt?->toDateTimeString(),
                        'remaining_minutes' => $remainingMinutes,
                    ]);
                    continue;
                }

                if (empty($client->refresh_token)) {
                    $this->error("No refresh token available!");
                    Log::channel('oauth2')->error('No refresh token', [
                        'client_id' => $client->client_id,
                    ]);
                    $overallSuccess = false;
                    continue;
                }

                $this->info("Refreshing token...");

                try {
                    $zoho = new RecordOperation($serviceSlug);
                    
                    // Use Reflection to call protected getAccessToken method
                    $reflection = new \ReflectionClass($zoho);
                    $method = $reflection->getMethod('getAccessToken');
                    $method->setAccessible(true);
                    $method->invoke($zoho);
                    
                    // Reload client to get new token info
                    $client->refresh();
                    $newAccessToken = $client->access_token;
                    $newExpiresAt = $client->expires_at;

                    if ($newAccessToken && $newAccessToken !== $oldAccessToken) {
                        $expiresIn = $newExpiresAt ? now()->diffInMinutes($newExpiresAt) : null;
                        
                        $this->info("Token refreshed successfully!");
                        $this->info("📅 New expiry: " . ($newExpiresAt ? Carbon::parse($newExpiresAt)->toDateTimeString() : 'N/A'));
                        if ($expiresIn) {
                            $this->info("⏱️ Expires in: {$expiresIn} minutes");
                        }
                        
                        Log::channel('oauth2')->info('Token refreshed', [
                            'client_id' => $client->client_id,
                            'expires_at' => $newExpiresAt?->toDateTimeString(),
                        ]);
                    } else {
                        $this->warn("Token unchanged (may have been refreshed already)");
                    }

                } catch (\Throwable $e) {
                    $this->error("Refresh failed: " . $e->getMessage());
                    Log::channel('oauth2')->error('Refresh failed', [
                        'client_id' => $client->client_id,
                        'error' => $e->getMessage(),
                    ]);
                    $overallSuccess = false;
                }
            }

            return $overallSuccess ? Command::SUCCESS : Command::FAILURE;

        } catch (\Throwable $e) {
            $this->error('Error: ' . $e->getMessage());
            Log::channel('oauth2')->error('Critical error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return Command::FAILURE;
        }
    }
}
