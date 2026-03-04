<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Oauth2Client extends Model
{
    protected $table = 'oauth2_clients';

    protected $fillable = [
        'service',
        'service_slug',
        'client_id',
        'client_secret',
        'authorize_url',
        'access_token_url',
        'refresh_token_url',
        'revoke_token_url',
        'scopes',
        'access_token',
        'refresh_token',
        'expires_at',
        'status',
        'created_by',
    ];

    protected $casts = [
        'scopes' => 'array',
        'expires_at' => 'datetime',
    ];
}
