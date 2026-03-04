<?php

namespace App\Traits;

use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Support\Facades\Log;

trait SyncJobTrait
{
    /**
     * Whether to send notifications for this job.
     * Set to false for scheduled jobs or child jobs in a chain.
     */
    protected bool $shouldNotify = true;

    /**
     * Get module name for logging
     */
    protected function getModule(): string
    {
        return $this->module ?? 'Sync';
    }

    /**
     * Get the log channel based on module name
     */
    protected function getLogChannel(): string
    {
        $module = $this->getModule();
        
        // Map module names to log channels
        $channelMap = [
            'SyncAllForms' => 'sync-forms',
            'SyncForm' => 'sync-forms',
            'SyncFieldsAndSections' => 'sync-fields',
            'SyncSingleFormFieldsAndSections' => 'sync-fields',
            'SyncAllFiles' => 'sync-files',
            'SyncFiles' => 'sync-files',
            'DownloadFile' => 'sync-files',
            'PullFilesForRecord' => 'sync-files',
            'SyncEmployees' => 'sync-employees',
            'SyncAll-DownloadFiles' => 'download-files',
        ];

        return $channelMap[$module] ?? 'daily';
    }

    /**
     * Send notification to user (only if shouldNotify is true)
     */
    protected function notifyUser(int $userId, string $title, string $message, string $type = 'success'): void
    {
        if (!$this->shouldNotify) {
            return;
        }

        $user = User::find($userId);
        if (!$user) {
            return;
        }

        // Queue notification on the same queue as the job (if defined) to ensure it is processed
        $notification = new SystemNotification($title, $message, $type);
        if (isset($this->queue) && $this->queue) {
            $notification->onQueue($this->queue);
        }

        $user->notify($notification);
    }

    /**
     * Log info message
     */
    protected function logInfo(string $message, array $context = []): void
    {
        Log::channel($this->getLogChannel())->info($message, $context);
    }

    /**
     * Log error message
     */
    protected function logError(string $message, array $context = []): void
    {
        Log::channel($this->getLogChannel())->error($message, $context);
    }

    /**
     * Log warning message
     */
    protected function logWarning(string $message, array $context = []): void
    {
        Log::channel($this->getLogChannel())->warning($message, $context);
    }

    /**
     * Handle job exception with logging
     */
    protected function handleJobException(\Throwable $e, int $userId, string $jobName, array $context = []): void
    {
        $this->logError("{$jobName} failed", array_merge([
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ], $context));
    }

    /**
     * Handle job success with logging and optional notification
     */
    protected function handleJobSuccess(int $userId, string $jobName, string $message, array $context = []): void
    {
        $this->logInfo("{$jobName} completed", $context);
        $this->notifyUser($userId, "{$jobName} thành công", $message, 'success');
    }
}
