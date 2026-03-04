<?php

namespace App\Jobs;

use Illuminate\Support\Facades\Bus;

class SyncAllZohoDataJob
{
    /**
     * Dispatch a chain of jobs to sync all Zoho data in sequence.
     *
     * Chain order:
     * 1. SyncAllFormsJob - Sync all forms from Zoho People
     * 2. SyncFieldsAndSectionsJob - Sync fields and sections for all forms
     * 3. SyncAllFilesJob - Sync all files from visible forms
     */
    public static function dispatch(?int $userId = null): void
    {
        Bus::chain([
            new SyncAllFormsJob($userId),
            new SyncFieldsAndSectionsJob($userId),
            new SyncEmployeesJob($userId),
            new SyncAllFilesJob($userId),
        ])->dispatch();
    }
}
