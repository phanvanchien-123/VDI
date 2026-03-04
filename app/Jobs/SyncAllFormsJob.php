<?php

namespace App\Jobs;

use App\Models\ZohoPeopleForm;
use App\Traits\SyncJobTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use ZohoPeople\RecordOperation as ZohoRecordOperation;

// Job to sync all forms(only form info) from Zoho People
class SyncAllFormsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use SyncJobTrait;

    public $timeout = 300; // 5 minutes
    public int $tries = 2;

    protected int $userId;
    protected string $module = 'SyncAllForms';

    public function __construct(int $userId = 1, bool $notify = false)
    {
        $this->userId = $userId;
        $this->queue = 'zoho-forms';
        $this->shouldNotify = $notify;
    }

    public function handle(): void
    {
        $this->logInfo("Starting sync all forms from Zoho People");

        try {
            $zohoRecordOperation = new ZohoRecordOperation('zoho-people');
            $forms = $zohoRecordOperation->fetchForms();

            $formsData = [];
            foreach ($forms['response']['result'] as $form) {
                $formsData[] = [
                    'id' => $form['componentId'],
                    'form_link_name' => $form['formLinkName'],
                    'form_name' => $form['displayName'],
                    'form_description' => "",
                    'iscustom' => $form['iscustom'],
                    'isVisible' => $form['isVisible'],
                ];
            }

            if (!empty($formsData)) {
                ZohoPeopleForm::upsert($formsData, ['id'], [
                    'form_link_name', 'form_name', 'form_description', 'iscustom', 'isVisible'
                ]);
            }

            $this->handleJobSuccess(
                $this->userId,
                'Đồng bộ forms',
                "Đã đồng bộ " . count($formsData) . " forms từ Zoho People"
            );
        } catch (\Throwable $e) {
            $this->handleJobException($e, $this->userId, 'Đồng bộ forms');
            throw $e;
        }
    }

    public function failed(\Throwable $exception): void
    {
        $this->logError("Sync all forms job failed permanently", [
            'error' => $exception->getMessage(),
        ]);
    }
}
