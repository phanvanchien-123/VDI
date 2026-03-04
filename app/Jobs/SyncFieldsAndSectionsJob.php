<?php

namespace App\Jobs;

use App\Models\ZohoPeopleField;
use App\Models\ZohoPeopleForm;
use App\Models\ZohoPeopleTabularSection;
use App\Traits\SyncJobTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use ZohoPeople\RecordOperation as ZohoRecordOperation;

class SyncFieldsAndSectionsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use SyncJobTrait;

    public $timeout = 300; // 5 minutes
    public int $tries = 2;

    protected int $userId;
    protected string $module = 'SyncFieldsAndSections';

    public function __construct(int $userId = 1, bool $notify = false)
    {
        $this->userId = $userId;
        $this->queue = 'zoho-forms'; // Dedicated queue for form-related sync
        $this->shouldNotify = $notify;
    }

    public function handle(): void
    {
        $this->logInfo("Starting sync fields and sections for all forms");

        try {
            $forms = ZohoPeopleForm::all();

            if ($forms->isEmpty()) {
                $this->logInfo("No forms found in database");
                $this->notifyUser($this->userId, 'Đồng bộ', 'Không tìm thấy form nào trong database', 'warning');
                return;
            }

            $zohoRecordOperation = new ZohoRecordOperation('zoho-people');
            $sectionsData = [];
            $fieldsData = [];
            $processedForms = 0;

            foreach ($forms as $form) {
                try {
                    $this->logInfo("Processing form: {$form->form_name}");
                    $result = $this->processForm($form, $zohoRecordOperation);
                    $sectionsData = array_merge($sectionsData, $result['sections']);
                    $fieldsData = array_merge($fieldsData, $result['fields']);
                    $processedForms++;
                } catch (\Exception $e) {
                    $this->logError("Error processing form {$form->form_name}", ['error' => $e->getMessage()]);
                }
            }

            $this->upsertData($sectionsData, $fieldsData);

            $this->handleJobSuccess(
                $this->userId,
                'Đồng bộ fields và sections',
                "Đã xử lý {$processedForms} forms, " . count($sectionsData) . " sections, " . count($fieldsData) . " fields"
            );
        } catch (\Throwable $e) {
            $this->handleJobException($e, $this->userId, 'Đồng bộ fields và sections');
            throw $e;
        }
    }

    protected function processForm(ZohoPeopleForm $form, ZohoRecordOperation $zohoRecordOperation): array
    {
        $sectionsData = [];
        $fieldsData = [];

        $components = $zohoRecordOperation->fetchComponents($form->form_link_name);

        $componentList = $components['response']['result'] ?? [];
        if (empty($componentList)) {
            $this->logInfo("No components found for form: {$form->form_name}");
            return ['sections' => [], 'fields' => []];
        }

        foreach ($componentList as $component) {
            // Process tabular sections
            if (!isset($component['comptype']) && isset($component['tabularSections'])) {
                $tabularResult = $this->processTabularSections($component['tabularSections'], $form->id);
                $sectionsData = array_merge($sectionsData, $tabularResult['sections']);
                $fieldsData = array_merge($fieldsData, $tabularResult['fields']);
            }

            // Process regular fields
            if (isset($component['comptype']) && $component['comptype'] == "File_Upload") {
                $fieldsData[] = $this->buildFieldData($component, $form->id, null);
            }
        }

        return ['sections' => $sectionsData, 'fields' => $fieldsData];
    }

    protected function processTabularSections(array $tabularSections, string $formId): array
    {
        $sectionsData = [];
        $fieldsData = [];

        foreach ($tabularSections as $tabularFields) {
            $keys = array_keys($tabularFields);
            $sectionIdKey = null;
            $sectionLabelKey = null;

            foreach ($keys as $key) {
                if ($key === 'sectionId') {
                    $sectionIdKey = $key;
                } else {
                    $sectionLabelKey = $key;
                }
            }

            if (!$sectionIdKey || !$sectionLabelKey) {
                continue;
            }

            $tabularSectionLabel = $sectionLabelKey;
            $tabularSectionId = $tabularFields[$sectionIdKey];

            $sectionsData[] = [
                'id' => $tabularSectionId,
                'form_id' => $formId,
                'section_name' => $tabularSectionLabel,
                'section_label' => $tabularSectionLabel,
            ];

            foreach ($tabularFields[$tabularSectionLabel] as $tabularField) {
                if (!isset($tabularField['comptype']) || $tabularField['comptype'] != "File_Upload") {
                    continue;
                }

                $fieldsData[] = $this->buildFieldData($tabularField, $formId, $tabularSectionId);
            }
        }

        return ['sections' => $sectionsData, 'fields' => $fieldsData];
    }

    protected function buildFieldData(array $component, string $formId, ?string $tabularSectionId): array
    {
        return [
            'id' => $component['formcomponentid'],
            'form_id' => $formId,
            'tabular_section_id' => $tabularSectionId,
            'field_name' => $component['displayname'],
            'field_label' => $component['labelname'],
            'field_type' => $component['comptype'],
            'field_maxlength' => $component['maxLength'] ?? null,
            'field_maxsize' => $component['maxSize'] ?? null,
            'field_autofillvalue' => $component['autofillvalue'] ?? '',
            'ismandatory' => $component['ismandatory'] ?? false,
        ];
    }

    protected function upsertData(array $sectionsData, array $fieldsData): void
    {
        if (!empty($sectionsData)) {
            $this->logInfo("Upserting " . count($sectionsData) . " sections");
            // Only update form_id and section_label, keep section_name if already exists
            ZohoPeopleTabularSection::upsert($sectionsData, ['id'], [
                'form_id', 'section_label'
            ]);
        }

        if (!empty($fieldsData)) {
            $this->logInfo("Upserting " . count($fieldsData) . " fields");
            ZohoPeopleField::upsert($fieldsData, ['id'], [
                'form_id', 'tabular_section_id', 'field_name', 'field_label',
                'field_type', 'field_maxlength', 'field_maxsize', 'field_autofillvalue', 'ismandatory'
            ]);
        }
    }

    public function failed(\Throwable $exception): void
    {
        $this->logError("Sync fields and sections job failed permanently", [
            'error' => $exception->getMessage(),
        ]);
    }
}
