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

// Job to sync fields and sections for a single Zoho People form
class SyncSingleFormFieldsAndSectionsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use SyncJobTrait;

    public $timeout = 300; // 5 minutes
    public int $tries = 2;

    protected int $userId;
    protected string $formId;
    protected string $module = 'SyncSingleFormFieldsAndSections';

    public function __construct(string $formId, int $userId = 1, bool $notify = true)
    {
        $this->formId = $formId;
        $this->userId = $userId;
        $this->queue = 'zoho-forms';
        $this->shouldNotify = $notify;
    }

    public function handle(): void
    {
        $this->logInfo("Starting sync for single form", ['form_id' => $this->formId]);

        try {
            $form = ZohoPeopleForm::findOrFail($this->formId);
            $zohoRecordOperation = new ZohoRecordOperation('zoho-people');

            $this->logInfo("Processing form: {$form->form_name}");

            $components = $zohoRecordOperation->fetchComponents($form->form_link_name);

            $sectionsData = [];
            $fieldsData = [];

            // Add default Zoho_ID field
            $fieldsData[] = [
                'id' => $form->id,
                'form_id' => $form->id,
                'tabular_section_id' => null,
                'field_name' => 'ZohoID',
                'field_label' => 'Zoho_ID',
                'field_type' => 'bigint',
                'field_maxlength' => null,
                'field_maxsize' => null,
                'field_autofillvalue' => '',
                'ismandatory' => true,
            ];

            $componentList = $components['response']['result'] ?? [];
            if (empty($componentList)) {
                $this->logInfo("No components found for form: {$form->form_name}");
                $this->upsertData($sectionsData, $fieldsData, $form->form_name);
                return;
            }

            foreach ($componentList as $component) {
                // Process tabular sections
                if (!isset($component['comptype']) && isset($component['tabularSections'])) {
                    // dd($component);
                    $result = $this->processTabularSections($component['tabularSections'], $form->id);
                    $sectionsData = array_merge($sectionsData, $result['sections']);
                    $fieldsData = array_merge($fieldsData, $result['fields']);
                }

                // Process regular fields
                if (isset($component['comptype'])) {
                    $fieldData = $this->processRegularField($component, $form->id);
                    if ($fieldData) {
                        $fieldsData = array_merge($fieldsData, $fieldData);
                    }
                }
            }

            $this->upsertData($sectionsData, $fieldsData, $form->form_name);

            $this->handleJobSuccess(
                $this->userId,
                "Zoho People Mapping",
                "Đồng bộ form {$form->form_name} thành công!"
            );
        } catch (\Throwable $e) {
            $formName = ZohoPeopleForm::find($this->formId)?->form_name ?? 'Unknown';
            $this->handleJobException($e, $this->userId, "Đồng bộ form '{$formName}'");
            throw $e;
        }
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

    protected function processRegularField(array $component, string $formId): ?array
    {
        $allowedTypes = ['File_Upload', 'Text', 'Lookup', 'Email'];

        if (!in_array($component['comptype'], $allowedTypes)) {
            return null;
        }

        $fields = [$this->buildFieldData($component, $formId, null)];

        // Add Lookup ID field
        if ($component['comptype'] === 'Lookup') {
            $fields[] = [
                'id' => $component['formcomponentid'] * 10 + 1,
                'form_id' => $formId,
                'tabular_section_id' => null,
                'field_name' => $component['displayname'] . '_ID',
                'field_label' => $component['labelname'] . '.ID',
                'field_type' => $component['comptype'] . '_ID',
                'field_maxlength' => $component['maxLength'] ?? null,
                'field_maxsize' => $component['maxSize'] ?? null,
                'field_autofillvalue' => $component['autofillvalue'] ?? '',
                'ismandatory' => $component['ismandatory'] ?? false,
            ];
        }

        return $fields;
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

    protected function upsertData(array $sectionsData, array $fieldsData, string $formName): void
    {
        if (!empty($sectionsData)) {
            $this->logInfo("Upserting " . count($sectionsData) . " sections for form {$formName}");
            // Only update form_id and section_label, keep section_name if already exists
            ZohoPeopleTabularSection::upsert($sectionsData, ['id'], [
                'form_id', 'section_label'
            ]);
        }

        if (!empty($fieldsData)) {
            $this->logInfo("Upserting " . count($fieldsData) . " fields for form {$formName}");
            ZohoPeopleField::upsert($fieldsData, ['id'], [
                'form_id', 'tabular_section_id', 'field_name', 'field_label',
                'field_type', 'field_maxlength', 'field_maxsize', 'field_autofillvalue', 'ismandatory'
            ]);
        }
    }

    public function failed(\Throwable $exception): void
    {
        $this->logError("Sync single form fields job failed permanently", [
            'form_id' => $this->formId,
            'error' => $exception->getMessage(),
        ]);
    }
}
