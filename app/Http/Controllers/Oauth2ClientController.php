<?php

namespace App\Http\Controllers;

use App\Models\Oauth2Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class Oauth2ClientController extends Controller
{
    /**
     * Display OAuth2 clients management page.
     */
    public function index(Request $request)
    {
        $clients = Oauth2Client::orderBy('service')->get();

        $data = $clients->map(function (Oauth2Client $client) {
            return [
                'id' => $client->id,
                'service' => $client->service,
                'service_slug' => $client->service_slug,
                'client_id' => $client->client_id,
                'client_secret' => $client->client_secret,
                'authorize_url' => $client->authorize_url,
                'access_token_url' => $client->access_token_url,
                'refresh_token_url' => $client->refresh_token_url,
                'revoke_token_url' => $client->revoke_token_url,
                'scopes' => $client->scopes,
                'access_token' => $client->access_token,
                'refresh_token' => $client->refresh_token,
                'expires_at' => $client->expires_at,
                'status' => $client->status,
                'created_at' => $client->created_at,
            ];
        });

        return Inertia::render('oauth2', [
            'clients' => $data,
        ]);
    }

    /**
     * Store a new OAuth2 client.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'service' => 'required|string|max:255',
            'service_slug' => 'required|string|max:255|unique:oauth2_clients,service_slug',
            'client_id' => 'required|string',
            'client_secret' => 'required|string',
            'authorize_url' => 'required|url',
            'access_token_url' => 'required|url',
            'refresh_token_url' => 'required|url',
            'revoke_token_url' => 'nullable|url',
            'scopes' => 'nullable|array',
            'scopes.*' => 'string',
            'status' => 'nullable|in:active,revoked,expired',
        ]);

        $client = new Oauth2Client();
        $client->fill($validated);
        $client->created_by = Auth::id();
        $client->save();

        return back()->with([
            'flash' => [
                'status' => 'success',
                'message' => 'OAuth2 client created',
            ],
        ]);
    }

    /**
     * Update an existing OAuth2 client.
     */
    public function update(Request $request, int $id)
    {
        $client = Oauth2Client::findOrFail($id);

        $validated = $request->validate([
            'service' => 'sometimes|required|string|max:255',
            'service_slug' => 'sometimes|required|string|max:255|unique:oauth2_clients,service_slug,' . $client->id,
            'client_id' => 'sometimes|required|string',
            'client_secret' => 'sometimes|required|string',
            'authorize_url' => 'sometimes|required|url',
            'access_token_url' => 'sometimes|required|url',
            'refresh_token_url' => 'sometimes|required|url',
            'revoke_token_url' => 'nullable|url',
            'scopes' => 'nullable|array',
            'scopes.*' => 'string',
            'status' => 'nullable|in:active,revoked,expired',
        ]);

        $client->fill($validated);
        $client->save();

        return back()->with([
            'flash' => [
                'status' => 'success',
                'message' => 'OAuth2 client updated',
            ],
        ]);
    }

    /**
     * Delete an OAuth2 client (cascades to tokens).
     */
    public function destroy(int $id)
    {
        $client = Oauth2Client::findOrFail($id);
        $client->delete();

        return back()->with([
            'flash' => [
                'status' => 'success',
                'message' => 'OAuth2 client deleted',
            ],
        ]);
    }

    /**
     * Get the authorization URL for a client (used by frontend to open popup).
     */
    public function getAuthUrl(Request $request, int $id)
    {
        $client = Oauth2Client::findOrFail($id);
        
        // Generate a state token for security
        $state = Str::random(40);
        
        // Store state in session with client ID
        session()->put('oauth_state', $state);
        session()->put('oauth_client_id', $client->id);
        
        // Build the callback URL (web route for session access) - use config to ensure correct URL
        $callbackUrl = config('app.url') . '/oauth/callback';
        
        // Build authorization URL
        // Scopes is stored as array, convert to comma-separated string for OAuth
        $scopeString = '';
        if ($client->scopes) {
            $scopeString = is_array($client->scopes) 
                ? implode(',', $client->scopes) 
                : $client->scopes;
        }
        
        $params = [
            'response_type' => 'code',
            'client_id' => $client->client_id,
            'redirect_uri' => $callbackUrl,
            'scope' => $scopeString,
            'state' => $state,
            'access_type' => 'offline',
            'prompt' => 'consent',
        ];
        
        $authUrl = $client->authorize_url . '?' . http_build_query($params);
        
        return response()->json([
            'auth_url' => $authUrl,
            'state' => $state,
        ]);
    }

    /**
     * Handle OAuth callback - exchange code for tokens.
     */
    public function handleCallback(Request $request)
    {
        $code = $request->query('code');
        $state = $request->query('state');
        $error = $request->query('error');
        
        // Check for OAuth error
        if ($error) {
            return $this->renderCallbackResult(false, 'OAuth error: ' . $error);
        }
        
        if (!$code) {
            return $this->renderCallbackResult(false, 'No authorization code received');
        }
        
        // Verify state
        $sessionState = session()->get('oauth_state');
        $clientId = session()->get('oauth_client_id');
        
        if (!$sessionState || $state !== $sessionState) {
            return $this->renderCallbackResult(false, 'Invalid state parameter');
        }
        
        if (!$clientId) {
            return $this->renderCallbackResult(false, 'No client ID in session');
        }
        
        // Get client
        $client = Oauth2Client::find($clientId);
        if (!$client) {
            return $this->renderCallbackResult(false, 'OAuth client not found');
        }
        
        // Build callback URL (same as used in auth request) - use config to ensure correct URL
        $callbackUrl = config('app.url') . '/oauth/callback';
        
        // Exchange code for tokens
        try {
            $response = Http::asForm()->post($client->access_token_url, [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $callbackUrl,
                'client_id' => $client->client_id,
                'client_secret' => $client->client_secret,
            ]);
            
            if (!$response->ok()) {
                Log::error('OAuth token exchange failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return $this->renderCallbackResult(false, 'Failed to exchange code for token');
            }
            
            $payload = $response->json();
            Log::debug('oauth2.callback.token_response', ['payload' => $payload]);
            
            // Parse expiration
            $expiresAt = null;
            if (isset($payload['expires_in'])) {
                $expiresAt = now()->addSeconds((int) $payload['expires_in']);
            } elseif (isset($payload['expires_at'])) {
                $expiresAt = Carbon::parse($payload['expires_at']);
            }
            
            // Save tokens
            $client->access_token = $payload['access_token'] ?? '';
            $client->refresh_token = $payload['refresh_token'] ?? null;
            $client->expires_at = $expiresAt;
            $client->status = 'active';
            $client->save();
            
            // Clear session
            session()->forget(['oauth_state', 'oauth_client_id']);
            
            return $this->renderCallbackResult(true, 'Connected successfully!');
            
        } catch (\Exception $e) {
            Log::error('OAuth callback exception', ['error' => $e->getMessage()]);
            return $this->renderCallbackResult(false, 'Error: ' . $e->getMessage());
        }
    }
    
    /**
     * Render a simple HTML page that communicates result to parent window.
     */
    private function renderCallbackResult(bool $success, string $message)
    {
        $status = $success ? 'success' : 'error';
        
        return response()->make("
            <!DOCTYPE html>
            <html>
            <head>
                <title>OAuth Callback</title>
                <style>
                    body {
                        font-family: system-ui, -apple-system, sans-serif;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        height: 100vh;
                        margin: 0;
                        background: #f5f5f5;
                    }
                    .container {
                        text-align: center;
                        padding: 2rem;
                        background: white;
                        border-radius: 8px;
                        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                    }
                    .success { color: #10b981; }
                    .error { color: #ef4444; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <h2 class='{$status}'>" . ($success ? '✓' : '✗') . " {$message}</h2>
                    <p>This window will close automatically...</p>
                </div>
                <script>
                    // Send message to parent window
                    if (window.opener) {
                        window.opener.postMessage({
                            type: 'oauth_callback',
                            status: '{$status}',
                            message: '{$message}'
                        }, window.location.origin);
                    }
                    // Close popup after a short delay
                    setTimeout(() => window.close(), 2000);
                </script>
            </body>
            </html>
        ", 200, ['Content-Type' => 'text/html']);
    }

    /**
     * Disconnect/revoke OAuth client tokens.
     */
    public function disconnect(Request $request, int $id)
    {
        $client = Oauth2Client::findOrFail($id);
        
        // Optionally call revoke endpoint if available
        if ($client->revoke_token_url && $client->access_token) {
            try {
                Http::asForm()->post($client->revoke_token_url, [
                    'token' => $client->access_token,
                    'client_id' => $client->client_id,
                    'client_secret' => $client->client_secret,
                ]);
            } catch (\Exception $e) {
                Log::warning('Failed to revoke token', ['error' => $e->getMessage()]);
            }
        }
        
        // Clear tokens
        $client->access_token = null;
        $client->refresh_token = null;
        $client->expires_at = null;
        $client->status = 'revoked';
        $client->save();
        
        return back()->with([
            'flash' => [
                'status' => 'success',
                'message' => 'Disconnected successfully',
            ],
        ]);
    }
}


