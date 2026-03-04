<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ApiClient extends Model
{
    use HasFactory;
    protected $table = 'api_clients';
    protected $fillable = [
        'name',
        'token_hash',
    ];
}
