<?php

namespace App\Jobs;

use App\Models\Employee;
use App\Models\FileDownloadRun;
use App\Models\Folder;
use App\Models\ZohoPeopleForm;
use App\Services\FileStorage\FileRecordService;
use App\Traits\SyncJobTrait;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use ZohoPeople\RecordOperation;

/**
 * Sync files for a specific form from Zoho People.
 *
 * Creates all folder paths before dispatching download jobs.
 * Each file is downloaded by DownloadFileJob (folder_id + download_link).
 *
 * Uses date-based filtering for performance:
 * - First sync: Gets all records modified before current time
 * - Subsequent syncs: Gets records modified between last sync time and current time
 */
class SyncFormJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;
    use SyncJobTrait;

    public $timeout = 1800; // 30 minutes
    public int $tries = 2;

    protected string $formLinkName;
    protected int $userId;
    protected string $module = 'SyncForm';
    protected ?Carbon $syncStartTime = null;

    public function __construct(string $formLinkName, int $userId = 1, bool $notify = false)
    {
        $this->formLinkName = $formLinkName;
        $this->userId = $userId;
        $this->queue = 'zoho-files';
        $this->shouldNotify = $notify;
    }

    public function handle(FileRecordService $fileRecordService): void
    {
        $this->syncStartTime = now();
        
        $form = ZohoPeopleForm::where('form_link_name', $this->formLinkName)->first();
        
        if (!$form) {
            $this->logError("Form not found", ['form_link_name' => $this->formLinkName]);
            return;
        }

        $lastSyncAt = $form->last_sync_at;
        $isFirstSync = is_null($lastSyncAt);
        
        $this->logInfo("Starting form sync", [
            'form_link_name' => $this->formLinkName,
            'is_first_sync' => $isFirstSync,
            'last_sync_at' => $lastSyncAt?->toDateTimeString(),
            'sync_start_time' => $this->syncStartTime->toDateTimeString(),
        ]);

        $form->markSyncStarted();

        $formWithRelations = ZohoPeopleForm::where('form_link_name', $this->formLinkName)
            ->with(['tabularSections', 'tabularSections.fields', 'generalFields'])
            ->first();

        if (!$formWithRelations) {
            $form->markSyncFailed();
            $this->logError("Form with relations not found", ['form_link_name' => $this->formLinkName]);
            return;
        }

        try {
            $zoho = new RecordOperation('zoho-people');

            // Build search criteria based on sync type
            $searchCriteria = $this->buildSearchCriteria($lastSyncAt);

            $limit = 200;
            $page = 0;
            $totalRecords = 0;
            $totalDispatched = 0;
            $failedBatches = 0;
            $recordsSkippedDueToError = 0;
            $itemsToDispatch = [];
            $this->logInfo("Processing form with date filter", [
                'form_link_name' => $this->formLinkName,
                'search_criteria' => $searchCriteria,
            ]);

            while (true) {
                $index = $page * $limit + 1;

                try {
                    $recordsResponse = $zoho->getRecords(
                        $this->formLinkName,
                        $index,
                        $limit,
                        $searchCriteria
                    );

                    $batch = $recordsResponse['response']['result'] ?? [];

                    if (empty($batch)) {
                        break;
                    }

                    $batchDispatched = 0;

                    foreach ($batch as $recordGroup) {
                        $recordId = $this->extractRecordId($recordGroup);

                        if (!$recordId) {
                            continue;
                        }

                        // Use record from getRecords (already contains tabularSections, download URLs, etc.)
                        $fullRecord = $this->extractRecordFromGroup($recordGroup);

                        if (empty($fullRecord)) {
                            continue;
                        }

                        // Create folder structure before dispatching download jobs
                        $targetFolder = $this->prepareFolderStructureAndGetTarget($recordGroup);
                        if (!$targetFolder) {
                            $recordsSkippedDueToError++;
                            continue;
                        }

                        $fileItems = $this->extractFileItemsFromRecord($formWithRelations, $fullRecord, (string) $recordId);
                        foreach ($fileItems as $item) {
                            // Skip if file already downloaded (avoids re-dispatch on retry)
                            if ($fileRecordService->findExistingFile($targetFolder->id, $item['metadata'])) {
                                continue;
                            }
                            $itemsToDispatch[] = [
                                'folder_id' => $targetFolder->id,
                                'download_link' => $item['download_link'],
                                'metadata' => $item['metadata'],
                                'record_details' => $item['record_details'],
                            ];
                            $totalDispatched++;
                            $batchDispatched++;
                        }
                        $totalRecords++;
                    }

                    if ($batchDispatched > 0) {
                        $this->logInfo("Dispatched batch", [
                            'form_link_name' => $this->formLinkName,
                            'page' => $page,
                            'batch_size' => $batchDispatched,
                            'total_dispatched' => $totalDispatched,
                        ]);
                    }

                    if (count($batch) < $limit) {
                        break;
                    }

                    $page++;
                } catch (\Throwable $e) {
                    $failedBatches++;
                    $this->logError("Batch failed", [
                        'form_link_name' => $this->formLinkName,
                        'page' => $page,
                        'error' => $e->getMessage(),
                    ]);
                    
                    if ($failedBatches >= 3) {
                        $this->logError("Too many batch failures, stopping", [
                            'form_link_name' => $this->formLinkName,
                            'failed_batches' => $failedBatches,
                        ]);
                        break;
                    }
                }
            }

            // Nếu có lỗi API hoặc lỗi tạo folder, không tạo batch DownloadFileJob
            if ($failedBatches > 0 || $recordsSkippedDueToError > 0) {
                $form->markSyncFailed();
                $errorContext = [
                    'form_link_name' => $this->formLinkName,
                    'total_records' => $totalRecords,
                    'total_dispatched' => $totalDispatched,
                    'failed_batches' => $failedBatches,
                    'records_skipped_due_to_error' => $recordsSkippedDueToError,
                ];
                $this->logError("Form sync failed", $errorContext);

                // Thông báo lỗi nếu job này được gọi với shouldNotify = true
                $this->notifyUser(
                    $this->userId,
                    'Đồng bộ file thất bại',
                    "Đồng bộ file cho form {$form->form_name} gặp lỗi. Vui lòng kiểm tra log chi tiết.",
                    'error'
                );

                return;
            }

            // Không có file mới để tải
            if (empty($itemsToDispatch)) {
                $form->markSyncCompleted($totalRecords);
                $context = [
                    'form_link_name' => $this->formLinkName,
                    'is_first_sync' => $isFirstSync,
                    'total_records' => $totalRecords,
                    'total_dispatched' => 0,
                    'duration_seconds' => now()->diffInSeconds($this->syncStartTime),
                ];
                $this->logInfo("Form sync completed (no files to download)", $context);

                $this->handleJobSuccess(
                    $this->userId,
                    'Đồng bộ file',
                    "Form {$form->form_name} không có file mới để tải.",
                    $context
                );

                return;
            }

            // Tạo run: khi tất cả DownloadFileJob xong, job cuối sẽ gửi 1 notification
            $run = FileDownloadRun::create([
                'type' => 'sync_form',
                'form_link_name' => $this->formLinkName,
                'form_name' => $form->form_name,
                'form_id' => $form->id,
                'total_records' => $totalRecords,
                'expected_count' => count($itemsToDispatch),
                'processed_count' => 0,
                'user_id' => $this->userId,
            ]);

            foreach ($itemsToDispatch as $item) {
                DownloadFileJob::dispatch(
                    $item['folder_id'],
                    $item['download_link'],
                    $item['metadata'],
                    $item['record_details'],
                    null,
                    $this->userId,
                    $run->id
                );
            }
            
        } catch (\Throwable $e) {
            $form->markSyncFailed();
            $this->handleJobException($e, $this->userId, "Sync form {$this->formLinkName}");
            throw $e;
        }
    }

    /**
     * Build search criteria for Zoho API based on last sync time.
     * 
     * @param Carbon|null $lastSyncAt Last sync timestamp
     * @return array|null Search criteria array or null for no filter
     */
    protected function buildSearchCriteria(?Carbon $lastSyncAt): ?array
    {
        // Zoho date format: dd-MMM-yyyy HH:mm:ss (e.g., 01-Dec-2020 09:31:03)
        $zohoDateFormat = 'd-M-Y H:i:s';
        $currentTime = $this->syncStartTime->format($zohoDateFormat);

        if (is_null($lastSyncAt)) {
            // First sync: Get all records modified before current time
            return [
                [
                    'searchField' => 'ModifiedTime',
                    'searchOperator' => 'Before',
                    'searchText' => $currentTime,
                ]
            ];
        }

        // Subsequent sync: Get records modified between last sync and now
        $fromTime = $lastSyncAt->format($zohoDateFormat);
        
        return [
            [
                'searchField' => 'ModifiedTime',
                'searchOperator' => 'Between',
                'searchText' => "{$fromTime};{$currentTime}",
            ]
        ];
    }

    protected function extractRecordId(array $recordGroup): ?string
    {
        if (empty($recordGroup)) {
            return null;
        }

        $firstKey = array_key_first($recordGroup);
        if (!$firstKey) {
            return null;
        }

        $record = $recordGroup[$firstKey][0] ?? null;
        if (!$record) {
            return null;
        }

        return $record['Zoho_ID'] ?? null;
    }

    /**
     * Create folder structure and return target folder for file downloads.
     *
     * @param array $recordGroup Record group from Zoho API
     * @return Folder|null Target folder (form/year/added_by) or null on failure
     */
    protected function prepareFolderStructureAndGetTarget(array $recordGroup): ?Folder
    {
        try {
            $record = $this->extractRecordFromGroup($recordGroup);
            if (!$record) {
                return null;
            }

            $form = ZohoPeopleForm::where('form_link_name', $this->formLinkName)->first();
            if (!$form) {
                return null;
            }

            $recordMetadata = $this->extractRecordMetadataForFolder($form, $record);
            $this->logInfo('Folder grouping resolved', [
                'form_link_name' => $this->formLinkName,
                'mode' => $recordMetadata['folder_group_mode'] ?? 'default',
                'group_name' => $recordMetadata['folder_group_name'] ?? null,
                'group_key' => $recordMetadata['folder_group_key'] ?? null,
                'added_by_id' => $recordMetadata['added_by_id'] ?? null,
            ]);
            $this->ensureFolderStructure($form, $recordMetadata);

            return $this->getTargetFolder($form, $recordMetadata);
        } catch (\Throwable $e) {
            $this->logError("Failed to prepare folder structure", [
                'form_link_name' => $this->formLinkName,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Get target folder (form/year/added_by) for file downloads.
     */
    protected function getTargetFolder(ZohoPeopleForm $form, array $recordMetadata): Folder
    {
        $formLinkName = $form->form_link_name;
        $year = $recordMetadata['year'];
        $addedById = $recordMetadata['added_by_id'] ?? null;
        $groupKey = $recordMetadata['folder_group_key'] ?? ($addedById ?? 'noid_');
        $identifyId = Folder::buildZohoIdentifyId($formLinkName, $year, $groupKey);
        $folder = Folder::findByIdentifyId($identifyId);

        if (!$folder) {
            throw new \Exception("Target folder not found: {$identifyId}");
        }

        return $folder;
    }

    /**
     * Extract file items (download_link, metadata, record_details) from a record.
     *
     * @return array<int, array{download_link: string, metadata: array, record_details: array}>
     */
    protected function extractFileItemsFromRecord(ZohoPeopleForm $form, array $record, string $recordId): array
    {
        $items = [];

        foreach ($form->generalFields as $field) {
            $downloadLink = $record[$field->field_label . '_downloadUrl'] ?? null;
            if (empty($downloadLink)) {
                continue;
            }

            $fileName = $record[$field->field_label] ?? null;
            $metadata = $this->buildFileMetadata($record, $downloadLink, $fileName, null, null, $field->field_label, $recordId);
            $items[] = [
                'download_link' => $downloadLink,
                'metadata' => $metadata,
                'record_details' => $record,
            ];
        }

        foreach ($form->tabularSections as $section) {
            if ($section->fields->count() <= 0) {
                continue;
            }

            $sectionData = $record['tabularSections'][$section->section_name] ?? null;
            if ($sectionData === null) {
                continue;
            }

            foreach ($sectionData as $row) {
                foreach ($section->fields as $field) {
                    $downloadLink = $row[$field->field_label . '_downloadUrl'] ?? null;
                    if (empty($downloadLink)) {
                        continue;
                    }

                    $fileName = $row[$field->field_label] ?? null;
                    $metadata = $this->buildFileMetadata($record, $downloadLink, $fileName, $section->section_name, $row, $field->field_label, $recordId);
                    $items[] = [
                        'download_link' => $downloadLink,
                        'metadata' => $metadata,
                        'record_details' => $record,
                    ];
                }
            }
        }

        return $items;
    }

    protected function buildFileMetadata(array $recordDetails, string $downloadLink, ?string $fileName, ?string $section, ?array $rowData, ?string $fieldName, string $recordId): array
    {
        $metadata = [
            'zohoid' => $recordId,
            'zohofilename' => $fileName,
            'zohorecordnumber' => $recordDetails['Request_ID1'] ?? null,
            'zohoaddedby' => $recordDetails['AddedBy'] ?? null,
            'zohoaddedby_id' => $recordDetails['AddedBy.ID'] ?? null,
            'zohomodifiedby' => $recordDetails['ModifiedBy'] ?? null,
            'zohomodifiedby_id' => $recordDetails['ModifiedBy.ID'] ?? null,
            'download_link' => $downloadLink,
        ];

        if ($fieldName !== null) {
            $metadata['zohofieldname'] = $fieldName;
        }
        if ($section !== null) {
            $metadata['zohosection'] = $section;
        }
        if (is_array($rowData) && isset($rowData['tabular.ROWID'])) {
            $metadata['zohorowid'] = $rowData['tabular.ROWID'];
        }

        return array_filter($metadata, fn ($v) => $v !== null);
    }

    /**
     * Extract record data from record group.
     *
     * @param array $recordGroup
     * @return array|null
     */
    protected function extractRecordFromGroup(array $recordGroup): ?array
    {
        if (empty($recordGroup)) {
            return null;
        }

        $firstKey = array_key_first($recordGroup);
        if (!$firstKey) {
            return null;
        }

        return $recordGroup[$firstKey][0] ?? null;
    }

    /**
     * Extract metadata needed for folder structure from record.
     *
     * @param \App\Models\ZohoPeopleForm $form
     * @param array $record
     * @return array
     */
    protected function extractRecordMetadataForFolder(ZohoPeopleForm $form, array $record): array
    {
        $year = null;
        $addedById = $record['AddedBy.ID'] ?? null;

        // Prefer employee table for consistent folder naming (avoids unicode/display variations)
        $addedBy = 'Unknown';
        if ($addedById) {
            $employee = Employee::find((string) $addedById);
            if ($employee) {
                $addedBy = $employee->getFolderDisplayName();
            }
        }
        if ($addedBy === 'Unknown') {
            $addedBy = trim($record['AddedBy'] ?? '') ?: 'Unknown';
        }

        // Try to parse AddedTime
        if (!empty($record['AddedTime'])) {
            try {
                $year = \Carbon\Carbon::createFromFormat('d-M-Y H:i:s', $record['AddedTime'])->year;
            } catch (\Exception $e) {
                // Ignore parse errors
            }
        }

        // Fallback to ModifiedTime
        if ($year === null && !empty($record['ModifiedTime'])) {
            try {
                $year = \Carbon\Carbon::createFromFormat('d-M-Y H:i:s', $record['ModifiedTime'])->year;
            } catch (\Exception $e) {
                // Ignore parse errors
            }
        }

        // Default to current year
        if ($year === null) {
            $year = \Carbon\Carbon::now()->year;
        }
        $groupName = $addedBy;
        $groupKey = $addedById ? (string) $addedById : 'noid_';
        // Custom grouping by form field (Form / Year / field value)
        if ($form->folder_group_mode === 'field' && $form->folder_group_field_id) {
            $field = $form->fields()->where('id', $form->folder_group_field_id)->first();
            if ($field) {
                $rawValue = $record[$field->field_label] ?? $record[$field->field_name] ?? null;
                if (is_array($rawValue)) {
                    // Prefer common scalar keys; otherwise flatten safely.
                    $rawValue = $rawValue['displayValue'] ?? $rawValue['name'] ?? $rawValue['value'] ?? json_encode($rawValue);
                }
                $resolvedName = trim((string) ($rawValue ?? ''));
                if ($resolvedName === '') {
                    $resolvedName = 'Unknown';
                }
                $groupName = $resolvedName;
                // Use a normalized ASCII key for identify_id to avoid unicode issues
                $normalized = \Illuminate\Support\Str::ascii($resolvedName);
                $slug = strtolower(preg_replace('/[^A-Za-z0-9]+/', '_', $normalized));
                $groupKey = $slug !== '' ? $slug : 'unknown';
            }
        }
        return [
            'year' => (string) $year,
            // Keep old metadata keys for backward compatibility
            'added_by' => $addedBy,
            'added_by_id' => $addedById ? (string) $addedById : null,
            // New generic grouping metadata
            'folder_group_name' => $groupName,
            'folder_group_key' => $groupKey,
            'folder_group_mode' => $form->folder_group_mode ?? 'default',
        ];
    }

    /**
     * Ensure folder structure exists for a form and record metadata.
     *
     * @param \App\Models\ZohoPeopleForm $form
     * @param array $recordMetadata
     * @return void
     */
    protected function ensureFolderStructure(\App\Models\ZohoPeopleForm $form, array $recordMetadata): void
    {
        $rootFolderId = \App\Models\Folder::getRootFolderId();
        $formLinkName = $form->form_link_name;
        $year = $recordMetadata['year'];
        $addedById = $recordMetadata['added_by_id'] ?? null;

        // Create form folder (identify_id: zoho_form_{formLinkName})
        \App\Models\Folder::findOrCreateFolder(
            $form->form_name,
            $rootFolderId,
            [
                'identify_id' => \App\Models\Folder::buildZohoIdentifyId($formLinkName),
                'name_normalized' => \Illuminate\Support\Str::ascii($form->form_name),
                'metadata' => ['source' => 'zoho-people'],
            ]
        );

        // Create year folder (identify_id: zoho_form_{formLinkName}_{year})
        $formIdentifyId = \App\Models\Folder::buildZohoIdentifyId($formLinkName);
        $yearIdentifyId = \App\Models\Folder::buildZohoIdentifyId($formLinkName, $year);
        $formFolder = \App\Models\Folder::findByIdentifyId($formIdentifyId);
        if (!$formFolder) {
            throw new \Exception("Failed to create or find form folder: {$form->form_name}");
        }

        \App\Models\Folder::findOrCreateFolder(
            $year,
            $formFolder->id,
            [
                'identify_id' => $yearIdentifyId,
                'name_normalized' => \Illuminate\Support\Str::ascii($year),
                'metadata' => ['source' => 'zoho-people'],
            ]
        );

        // Create final level folder (identify_id: zoho_form_{formLinkName}_{year}_{groupKey})
        $groupName = $recordMetadata['folder_group_name'] ?? $recordMetadata['added_by'];
        $groupKey = $recordMetadata['folder_group_key'] ?? ($addedById ?? 'noid_');
        $addedByIdentifyId = \App\Models\Folder::buildZohoIdentifyId($formLinkName, $year, $groupKey);
        $yearFolder = \App\Models\Folder::findByIdentifyId($yearIdentifyId);
        if (!$yearFolder) {
            throw new \Exception("Failed to create or find year folder: {$year}");
        }

        \App\Models\Folder::findOrCreateFolder(
            $groupName,
            $yearFolder->id,
            [
                'identify_id' => $addedByIdentifyId,
                'name_normalized' => \Illuminate\Support\Str::ascii($groupName),
                'metadata' => ['source' => 'zoho-people'],
            ]
        );
    }

    public function failed(\Throwable $exception): void
    {
        $this->logError("Form sync job failed permanently", [
            'form_link_name' => $this->formLinkName,
            'error' => $exception->getMessage(),
        ]);
    }
}
