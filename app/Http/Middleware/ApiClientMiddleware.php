<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\ApiClient;

class ApiClientMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();
        if (! $token) {
            return response()->json([
                'message' => 'AUTHORIZATION_REQUIRED'
            ], 401);
        }
        $client = ApiClient::where('token_hash', $token)
            ->where('is_active', true)
            ->first();

        if (! $client) {
            return response()->json([
                'message' => 'INVALID_TOKEN'
            ], 401);
        }

        $request->attributes->set('api_client', $client);

        return $next($request);
    }
}
