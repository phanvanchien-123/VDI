<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ZohoPeopleTabularSection extends Model
{
    use HasFactory;

    protected $table = 'zoho_people_tabular_sections';

    public $timestamps = false;

    protected $fillable = [
        'id',
        'form_id',
        'section_name',
        'section_label',
    ];

    protected $casts = [
        'id' => 'string',
        'form_id' => 'string',
    ];

    /**
     * Get the form that owns the tabular section.
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(ZohoPeopleForm::class, 'form_id', 'id');
    }

    /**
     * Get the fields for the tabular section.
     */
    public function fields(): HasMany
    {
        return $this->hasMany(ZohoPeopleField::class, 'tabular_section_id', 'id');
    }
}