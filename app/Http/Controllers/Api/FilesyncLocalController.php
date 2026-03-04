<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SyncFormJob;
use App\Models\ZohoPeopleForm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FilesyncLocalController extends Controller
{
    /**
     * Dispatch sync jobs for all forms (from DB)
     */
    public function syncAll(Request $request): JsonResponse
    {

    }
}
