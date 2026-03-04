<?php

namespace App\Jobs;

use App\Models\Employee;
use App\Models\Folder;
use App\Models\ZohoPeopleForm;
use App\Services\FileStorage\FileRecordService;
use App\Traits\SyncJobTrait;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use ZohoPeople\RecordOperation as ZohoRecordOperation;

/**
 * Pull files for a single record (manual pull from UI).
 * Creates folder structure, then dispatches DownloadFileJob per file.
 */
class PullFilesForRecordJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use SyncJobTrait;

    public $timeout = 1800; // 30 minutes
    public int $tries = 2;

    protected string $formLinkName;
    protected string $recordId;
    protected int $userId;
    protected string $module = 'PullFilesForRecord';

    public function __construct(string $formLinkName, string $recordId, int $userId = 1)
    {
        $this->formLinkName = $formLinkName;
        $this->recordId = $recordId;
        $this->userId = $userId;
        $this->queue = 'zoho-downloads';
        $this->shouldNotify = true;
    }

    public function handle(FileRecordService $fileRecordService): void
    {
        $this->logInfo("Starting pull files for record", [
            'form_link_name' => $this->formLinkName,
            'record_id' => $this->recordId,
        ]);

        $form = ZohoPeopleForm::where('form_link_name', $this->formLinkName)
            ->with(['tabularSections', 'tabularSections.fields', 'generalFields'])
            ->first();

        if (!$form) {
            throw new \Exception("Form not found: {$this->formLinkName}");
        }

        $zoho = new ZohoRecordOperation('zoho-people');
        $record = $zoho->getRecordByID($this->formLinkName, (int) $this->recordId);

        if (empty($record)) {
            throw new \Exception("Record not found: {$this->recordId}");
        }

        $recordMetadata = $this->extractRecordMetadata($record);
        $targetFolder = $this->ensureFolderStructureAndGetTarget($form, $recordMetadata);

        $fileItems = $this->extractFileItemsFromRecord($form, $record, $this->recordId);

        if (empty($fileItems)) {
            $this->handleJobSuccess($this->userId, 'Pull Files', 'Không có file nào để tải.', [
                'form_link_name' => $this->formLinkName,
                'record_id' => $this->recordId,
            ]);
            return;
        }

        $dispatched = 0;
        foreach ($fileItems as $item) {
            if ($fileRecordService->findExistingFile($targetFolder->id, $item['metadata'])) {
                continue;
            }
            DownloadFileJob::dispatch(
                $targetFolder->id,
                $item['download_link'],
                $item['metadata'],
                $item['record_details'],
                null,
                $this->userId
            );
            $dispatched++;
        }

        $message = $dispatched > 0 ? 'Đã bắt đầu tải file.' : 'Tất cả file đã tồn tại.';
        $this->handleJobSuccess($this->userId, 'Pull Files', $message, [
            'form_link_name' => $this->formLinkName,
            'record_id' => $this->recordId,
            'file_count' => $dispatched,
        ]);
    }

    protected function extractRecordMetadata(array $record): array
    {
        $year = null;
        $addedById = $record['AddedBy.ID'] ?? null;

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

        $result = [
            'year' => null,
            'added_by' => $addedBy,
            'added_by_id' => $addedById ? (string) $addedById : null,
        ];

        if (!empty($record['AddedTime'])) {
            try {
                $year = Carbon::createFromFormat('d-M-Y H:i:s', $record['AddedTime'])->year;
            } catch (\Exception $e) {
                // ignore
            }
        }

        if ($year === null && !empty($record['ModifiedTime'])) {
            try {
                $year = Carbon::createFromFormat('d-M-Y H:i:s', $record['ModifiedTime'])->year;
            } catch (\Exception $e) {
                // ignore
            }
        }

        if ($year === null) {
            $year = Carbon::now()->year;
        }

        $result['year'] = (string) $year;
        return $result;
    }

    protected function ensureFolderStructureAndGetTarget(ZohoPeopleForm $form, array $recordMetadata): Folder
    {
        $formLinkName = $form->form_link_name;
        $year = $recordMetadata['year'];
        $addedById = $recordMetadata['added_by_id'] ?? null;
        $addedByKey = $addedById ?? 'noid_';

        $rootFolderId = Folder::getRootFolderId();
        $formIdentifyId = Folder::buildZohoIdentifyId($formLinkName);
        $yearIdentifyId = Folder::buildZohoIdentifyId($formLinkName, $year);
        $addedByIdentifyId = Folder::buildZohoIdentifyId($formLinkName, $year, $addedByKey);

        Folder::findOrCreateFolder(
            $form->form_name,
            $rootFolderId,
            [
                'identify_id' => $formIdentifyId,
                'name_normalized' => Str::ascii($form->form_name),
                'metadata' => ['source' => 'zoho-people'],
            ]
        );

        $formFolder = Folder::findByIdentifyId($formIdentifyId);
        if (!$formFolder) {
            throw new \Exception("Failed to create or find form folder: {$form->form_name}");
        }

        Folder::findOrCreateFolder(
            $year,
            $formFolder->id,
            [
                'identify_id' => $yearIdentifyId,
                'name_normalized' => Str::ascii($year),
                'metadata' => ['source' => 'zoho-people'],
            ]
        );

        Folder::findOrCreateFolder(
            $recordMetadata['added_by'],
            Folder::findByIdentifyId($yearIdentifyId)->id,
            [
                'identify_id' => $addedByIdentifyId,
                'name_normalized' => Str::ascii($recordMetadata['added_by']),
                'metadata' => ['source' => 'zoho-people'],
            ]
        );

        $folder = Folder::findByIdentifyId($addedByIdentifyId);
        if (!$folder) {
            throw new \Exception("Target folder not found: {$addedByIdentifyId}");
        }

        return $folder;
    }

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

    public function failed(\Throwable $exception): void
    {
        $this->logError("Pull files for record failed permanently", [
            'form_link_name' => $this->formLinkName,
            'record_id' => $this->recordId,
            'error' => $exception->getMessage(),
        ]);
    }
}
