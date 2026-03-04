<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeFieldMapping extends Model
{
    use HasFactory;

    protected $table = 'employee_field_mappings';

    protected $fillable = [
        'zoho_field_id',
        'local_field',
        'local_field_type',
        'is_required',
        'meta',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'meta' => 'array',
    ];
}





