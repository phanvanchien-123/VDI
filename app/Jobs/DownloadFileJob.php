<?php

namespace App\Jobs;

use App\Services\FileStorage\FileRecordService;
use App\Services\FileStorage\FileStorageManager;
use App\Traits\SyncJobTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use ZohoPeople\RecordOperation as ZohoRecordOperation;

/**
 * Download a single file from Zoho and store it in the given folder.
 * No data fetching - only download and save.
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
    protected string $module = 'DownloadFile';

    protected FileStorageManager $fileStorageManager;
    protected FileRecordService $fileRecordService;

    public function __construct(
        int $folderId,
        string $downloadLink,
        array $metadata = [],
        array $recordDetails = [],
        ?string $storageDriver = null,
        int $userId = 1
    ) {
        $this->folderId = $folderId;
        $this->downloadLink = $downloadLink;
        $this->metadata = $metadata;
        $this->recordDetails = $recordDetails;
        $this->storageDriver = $storageDriver;
        $this->userId = $userId;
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
        } catch (\Throwable $e) {
            $this->handleJobException($e, $this->userId, 'Tải file', [
                'folder_id' => $this->folderId,
                'download_link' => $this->downloadLink,
            ]);
            throw $e;
        }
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
