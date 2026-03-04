<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ZohoPeopleField extends Model
{
    use HasFactory;

    protected $table = 'zoho_people_fields';

    public $timestamps = false;

    protected $fillable = [
        'id',
        'form_id',
        'tabular_section_id',
        'field_name',
        'field_label',
        'field_type',
        'field_maxlength',
        'field_maxsize',
        'field_autofillvalue',
        'ismandatory',
    ];

    protected $casts = [
        'id' => 'string',
        'form_id' => 'string',
        'tabular_section_id' => 'string',
        'ismandatory' => 'boolean',
    ];

    /**
     * Get the form that owns the field.
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(ZohoPeopleForm::class, 'form_id', 'id');
    }

    /**
     * Get the tabular section that owns the field.
     */
    public function tabularSection(): BelongsTo
    {
        return $this->belongsTo(ZohoPeopleTabularSection::class, 'tabular_section_id', 'id');
    }
}