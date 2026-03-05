<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ZohoPeopleForm extends Model
{
    use HasFactory;

    protected $table = 'zoho_people_forms';

    public $timestamps = false;

    protected $fillable = [
        'id',
        'form_link_name',
        'form_name',
        'form_description',
        'iscustom',
        'isVisible',
        'is_sync_enabled',
        'last_sync_at',
        'last_sync_records_count',
        'last_sync_status',
        'folder_group_mode',
        'folder_group_field_id',
    ];

    protected $casts = [
        'id' => 'string',
        'iscustom' => 'boolean',
        'isVisible' => 'boolean',
        'is_sync_enabled' => 'boolean',
        'last_sync_at' => 'datetime',
        'last_sync_records_count' => 'integer',
        'folder_group_field_id' => 'string',
    ];

    /**
     * Sync status constants
     */
    const SYNC_STATUS_SUCCESS = 'success';
    const SYNC_STATUS_FAILED = 'failed';
    const SYNC_STATUS_IN_PROGRESS = 'in_progress';

    /**
     * Mark sync as started
     */
    public function markSyncStarted(): void
    {
        $this->update([
            'last_sync_status' => self::SYNC_STATUS_IN_PROGRESS,
        ]);
    }

    /**
     * Mark sync as completed successfully
     */
    public function markSyncCompleted(int $recordsCount = 0): void
    {
        $this->update([
            'last_sync_at' => now(),
            'last_sync_records_count' => $recordsCount,
            'last_sync_status' => self::SYNC_STATUS_SUCCESS,
        ]);
    }

    /**
     * Mark sync as failed
     */
    public function markSyncFailed(): void
    {
        $this->update([
            'last_sync_status' => self::SYNC_STATUS_FAILED,
        ]);
    }

    /**
     * Check if form is currently syncing
     */
    public function isSyncing(): bool
    {
        return $this->last_sync_status === self::SYNC_STATUS_IN_PROGRESS;
    }

    /**
     * Get the tabular sections for the form.
     */
    public function tabularSections(): HasMany
    {
        return $this->hasMany(ZohoPeopleTabularSection::class, 'form_id', 'id');
    }

    /**
     * Get the fields for the form.
     */
    public function fields(): HasMany
    {
        return $this->hasMany(ZohoPeopleField::class, 'form_id', 'id');
    }

     /**
     * Get the general fields for the form.
     */
    public function generalFields(): HasMany
    {
        return $this->hasMany(ZohoPeopleField::class, 'form_id', 'id')->where('tabular_section_id', null);
    }
}