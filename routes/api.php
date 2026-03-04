<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\FileController;
use App\Http\Controllers\Api\SearchEmployee;
use App\Http\Controllers\Api\SearchFileController;

// Health check endpoint for monitoring and deployments
Route::get('/healthz', function () {
    try {
        DB::connection()->getPdo();
        $dbStatus = 'ok';
    } catch (\Exception $e) {
        $dbStatus = 'error: ' . $e->getMessage();
    }

    return response()->json([
        'status' => $dbStatus === 'ok' ? 'healthy' : 'unhealthy',
        'timestamp' => now()->toISOString(),
        'services' => [
            'database' => $dbStatus,
            'cache' => cache()->get('health_check', 'ok'),
        ],
        'version' => config('app.version', '1.0.0'),
    ], $dbStatus === 'ok' ? 200 : 503);
});

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth');

Route::middleware('api.client')->group(function () {
    Route::get('/files', [SearchFileController::class, 'SearchFiles']);

    Route::get('/files/{id}/signed-url', [FileController::class, 'signedUrl']);

    Route::get('/files/{id}/download', [FileController::class, 'download']);

    Route::get('/files/{id}', [FileController::class, 'show']);

    Route::get('/employees', [SearchEmployee::class, 'index']);

});
