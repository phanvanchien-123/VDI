<?php

namespace App\Jobs;

use App\Models\ZohoPeopleForm;
use App\Traits\SyncJobTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Orchestrates file sync for all enabled forms.
 * 
 * Dispatches SyncFormJob for each form that:
 * - Is visible (isVisible = true)
 * - Has sync enabled (is_sync_enabled = true)
 */
class SyncAllFilesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use SyncJobTrait;

    public $timeout = 1800; // 30 minutes
    public int $tries = 1;

    protected ?int $userId;
    protected string $module = 'SyncAllFiles';

    public function __construct(int $userId = 1, bool $notify = false)
    {
        $this->userId = $userId;
        $this->queue = 'zoho-files';
        $this->shouldNotify = $notify;
    }

    public function handle(): void
    {
        $this->logInfo("Starting sync all files", ['user_id' => $this->userId]);

        try {
            $forms = ZohoPeopleForm::where('isVisible', true)
                ->where('is_sync_enabled', true)
                ->orderBy('form_link_name')
                ->get();

            if ($forms->isEmpty()) {
                $this->logInfo("No forms enabled for sync");
                $this->handleJobSuccess(
                    $this->userId,
                    "Sync All Files",
                    "Không có form nào được bật để đồng bộ file."
                );
                return;
            }

            $formsWithLastSync = $forms->map(fn($f) => [
                'form' => $f->form_link_name,
                'last_sync' => $f->last_sync_at?->toDateTimeString() ?? 'never',
            ])->toArray();

            $this->logInfo("Dispatching sync jobs", [
                'total_forms' => $forms->count(),
                'forms' => $formsWithLastSync,
            ]);

            foreach ($forms as $form) {
                SyncFormJob::dispatch($form->form_link_name, $this->userId);
            }

            $this->handleJobSuccess(
                $this->userId,
                "Sync All Files",
                "Đã bắt đầu đồng bộ file từ " . $forms->count() . " form."
            );
            
        } catch (\Throwable $e) {
            $this->handleJobException($e, $this->userId, "Sync All Files");
            throw $e;
        }
    }

    public function failed(\Throwable $exception): void
    {
        $this->logError("Sync all files job failed permanently", [
            'user_id' => $this->userId,
            'error' => $exception->getMessage(),
        ]);
    }
}
