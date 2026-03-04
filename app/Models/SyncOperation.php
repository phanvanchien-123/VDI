<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SyncOperation extends Model
{
    use HasFactory;

    protected $fillable = [
        'operation_type',
        'operation_id',
        'user_id',
        'status',
        'metadata',
        'started_at',
        'completed_at',
        'error_message',
    ];

    protected $casts = [
        'metadata' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    // Operation types
    public const TYPE_ALL_FORMS = 'all_forms';
    public const TYPE_FIELDS_SECTIONS = 'fields_sections';
    public const TYPE_SINGLE_FORM = 'single_form';
    public const TYPE_PULL_FILES = 'pull_files';

    // Status constants
    public const STATUS_PENDING = 'pending';
    public const STATUS_RUNNING = 'running';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    /**
     * Get the user that owns the sync operation.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if operation is active (pending or running).
     */
    public function isActive(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_RUNNING]);
    }

    /**
     * Check if operation is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * Check if operation failed.
     */
    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    /**
     * Mark operation as started.
     */
    public function markAsStarted(): void
    {
        $this->update([
            'status' => self::STATUS_RUNNING,
            'started_at' => now(),
        ]);
    }

    /**
     * Mark operation as completed.
     */
    public function markAsCompleted(): void
    {
        $this->update([
            'status' => self::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);
    }

    /**
     * Mark operation as failed.
     */
    public function markAsFailed(?string $errorMessage = null): void
    {
        $this->update([
            'status' => self::STATUS_FAILED,
            'completed_at' => now(),
            'error_message' => $errorMessage,
        ]);
    }

    /**
     * Get all active operations for a user.
     */
    public static function getActiveOperationsForUser(int $userId): \Illuminate\Database\Eloquent\Collection
    {
        return self::where('user_id', $userId)
            ->whereIn('status', [self::STATUS_PENDING, self::STATUS_RUNNING])
            ->get();
    }

    /**
     * Check if a specific operation type is active for a user.
     */
    public static function isOperationTypeActive(int $userId, string $operationType, array $metadata = []): bool
    {
        $query = self::where('user_id', $userId)
            ->where('operation_type', $operationType)
            ->whereIn('status', [self::STATUS_PENDING, self::STATUS_RUNNING]);

        // Add metadata filtering if provided
        if (!empty($metadata)) {
            foreach ($metadata as $key => $value) {
                $query->whereJsonContains("metadata->{$key}", $value);
            }
        }

        return $query->exists();
    }

    /**
     * Create a new sync operation.
     */
    public static function createOperation(int $userId, string $operationType, array $metadata = []): self
    {
        return self::create([
            'operation_type' => $operationType,
            'operation_id' => uniqid($operationType . '_'),
            'user_id' => $userId,
            'status' => self::STATUS_PENDING,
            'metadata' => $metadata,
        ]);
    }
}