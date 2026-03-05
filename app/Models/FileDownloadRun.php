<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FileDownloadRun extends Model
{
    protected $fillable = [
        'type',
        'form_link_name',
        'record_id',
        'form_name',
        'form_id',
        'total_records',
        'expected_count',
        'processed_count',
        'user_id',
    ];

    protected $casts = [
        'expected_count' => 'integer',
        'processed_count' => 'integer',
        'total_records' => 'integer',
        'user_id' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Increment processed_count by 1. Returns true if this call reached expected_count (run complete).
     * Uses lockForUpdate to ensure only one job sends the completion notification.
     */
    public function incrementProcessedAndCheckComplete(): bool
    {
        $run = self::where('id', $this->id)->lockForUpdate()->first();
        if (!$run) {
            return false;
        }
        $run->increment('processed_count');
        $run->refresh();
        return $run->processed_count >= $run->expected_count;
    }
}
