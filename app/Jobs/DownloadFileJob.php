<?php

namespace App\Jobs;

use App\Models\FileDownloadRun;
use App\Models\User;
use App\Models\ZohoPeopleForm;
use App\Notifications\SystemNotification;
use App\Services\FileStorage\FileRecordService;
use App\Services\FileStorage\FileStorageManager;
use App\Traits\SyncJobTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use ZohoPeople\RecordOperation as ZohoRecordOperation;

/**
 * Download a single file from Zoho and store it in the given folder.
 * No data fetching - only download and save.
 * When run_id is set, increments FileDownloadRun; when run is complete, sends one notification.
 */
class DownloadFileJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use SyncJobTrait;

    public $timeout = 600; // 10 minutes per file
    public int $tries = 2;

    protected int $folderId;
    protected string $downloadLink;
    protected array $metadata;
    protected array $recordDetails;
    protected ?string $storageDriver;
    protected int $userId;
    /** @var int|null Run ID for "milestone" notification when all files in run are done */
    protected ?int $runId;
    protected string $module = 'DownloadFile';

    protected FileStorageManager $fileStorageManager;
    protected FileRecordService $fileRecordService;

    public function __construct(
        int $folderId,
        string $downloadLink,
        array $metadata = [],
        array $recordDetails = [],
        ?string $storageDriver = null,
        int $userId = 1,
        ?int $runId = null
    ) {
        $this->folderId = $folderId;
        $this->downloadLink = $downloadLink;
        $this->metadata = $metadata;
        $this->recordDetails = $recordDetails;
        $this->storageDriver = $storageDriver;
        $this->userId = $userId;
        $this->runId = $runId;
        $this->queue = 'zoho-downloads';
        $this->shouldNotify = false;
    }

    public function handle(FileStorageManager $fileStorageManager, FileRecordService $fileRecordService): void
    {
        $this->fileStorageManager = $fileStorageManager;
        $this->fileRecordService = $fileRecordService;

        // Skip if file already downloaded (avoids re-download on SyncFormJob retry)
        $existing = $this->fileRecordService->findExistingFile($this->folderId, $this->metadata);
        if ($existing) {
            $this->logInfo("File already exists, skipping download", [
                'folder_id' => $this->folderId,
                'existing_file_id' => $existing->id,
                'filename' => $existing->name,
            ]);
            $this->maybeCompleteRun();
            return;
        }

        $this->logInfo("Downloading file", [
            'folder_id' => $this->folderId,
            'download_link' => $this->downloadLink,
        ]);

        try {
            $zoho = new ZohoRecordOperation('zoho-people');
            [$filename, $mime, $content] = $zoho->downloadFile($this->downloadLink);

            if (empty($content)) {
                $this->logInfo("Downloaded file is empty", ['filename' => $filename]);
                return;
            }

            $storageInfo = $this->fileStorageManager->store(
                $filename,
                $content,
                $this->storageDriver
            );

            $this->fileRecordService->createOrUpdateRecord(
                $this->folderId,
                $filename,
                $mime,
                $storageInfo,
                $this->metadata,
                $this->recordDetails
            );

            $this->logInfo("File downloaded and stored", [
                'folder_id' => $this->folderId,
                'filename' => $filename,
            ]);

            $this->maybeCompleteRun();
        } catch (\Throwable $e) {
            $this->handleJobException($e, $this->userId, 'Tải file', [
                'folder_id' => $this->folderId,
                'download_link' => $this->downloadLink,
            ]);
            throw $e;
        }
    }

    /**
     * If this job is part of a run, increment processed_count. When run is complete, send one notification.
     */
    protected function maybeCompleteRun(): void
    {
        if ($this->runId === null) {
            return;
        }

        $run = FileDownloadRun::find($this->runId);
        if (!$run) {
            return;
        }

        $completed = DB::transaction(function () use ($run) {
            $r = FileDownloadRun::where('id', $run->id)->lockForUpdate()->first();
            if (!$r) {
                return false;
            }
            $r->increment('processed_count');
            $r->refresh();
            return $r->processed_count >= $r->expected_count;
        });

        if (!$completed) {
            return;
        }

        // Run complete: gửi 1 notification (bỏ qua shouldNotify của job)
        $user = User::find($run->user_id);
        if (!$user) {
            return;
        }

        if ($run->type === 'sync_form') {
            $form = $run->form_id ? ZohoPeopleForm::find($run->form_id) : null;
            if ($form) {
                $form->markSyncCompleted($run->total_records ?? 0);
            }
            $formName = $run->form_name ?? $run->form_link_name;
            $this->logInfo("File download run completed (sync_form)", [
                'run_id' => $run->id,
                'form_link_name' => $run->form_link_name,
                'expected_count' => $run->expected_count,
            ]);
            $notification = new SystemNotification(
                'Đồng bộ file thành công',
                "Đồng bộ file cho form {$formName} thành công.",
                'success'
            );
        } else {
            $this->logInfo("File download run completed (pull_record)", [
                'run_id' => $run->id,
                'form_link_name' => $run->form_link_name,
                'record_id' => $run->record_id,
                'expected_count' => $run->expected_count,
            ]);
            $notification = new SystemNotification(
                'Pull Files thành công',
                "Đã tải xong {$run->expected_count} file.",
                'success'
            );
        }

        $notification->onQueue($this->queue ?? 'zoho-downloads');
        $user->notify($notification);
    }

    public function failed(\Throwable $exception): void
    {
        $this->logError("Download file job failed permanently", [
            'folder_id' => $this->folderId,
            'download_link' => $this->downloadLink,
            'error' => $exception->getMessage(),
        ]);
    }
}
