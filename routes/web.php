<?php

use App\Http\Controllers\EmployeeController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\FolderController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\Oauth2ClientController;
use App\Http\Controllers\ZohoPeopleMappingController;
use App\Http\Controllers\EmployeeMappingController;
use App\Http\Controllers\NotificationController;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

// OAuth2 callback - must be in web routes to access session for state verification
Route::get('/oauth/callback', [Oauth2ClientController::class, 'handleCallback'])
    ->name('oauth.callback');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('dashboard');
    })->name('dashboard');

    Route::get('folder', [FolderController::class, 'index'])->name('folder');
    Route::get('folder/{id}', [FolderController::class, 'show'])->name('folder.show');
    Route::post('folder', [FolderController::class, 'store'])->name('folder.store');
    Route::put('folder/{id}', [FolderController::class, 'update'])->name('folder.update');
    Route::delete('folder/{id}', [FolderController::class, 'destroy'])->name('folder.destroy');
    Route::post('folder/assign-tags', [FolderController::class, 'assignTags'])->name('folder.assign-tags');
    Route::get('folder/search', [FolderController::class, 'search'])->name('folder.search');
    Route::get('file/{id}/history', [FolderController::class, 'getFileHistory'])->name('file.history');

    // Tag routes
    Route::get('tags', [TagController::class, 'index'])->name('tags');
    Route::post('tags', [TagController::class, 'store'])->name('tags.store');
    Route::put('tags/{id}', [TagController::class, 'update'])->name('tags.update');
    Route::delete('tags/{id}', [TagController::class, 'destroy'])->name('tags.destroy');
    Route::get('tags/search', [TagController::class, 'search'])->name('tags.search');

    // Notifications
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/{notificationId}/read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-read');
    Route::post('notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
    Route::get('notifications/count', [NotificationController::class, 'count'])->name('notifications.count');

    // File access routes for authenticated web users (uses Laravel session, not API token)
    Route::get('files/{id}/signed-url', [\App\Http\Controllers\Api\FileController::class, 'signedUrl'])->name('files.signed-url');
    Route::get('files/{id}/download', [\App\Http\Controllers\Api\FileController::class, 'download'])->name('files.download');
    Route::get('files/{id}', [\App\Http\Controllers\Api\FileController::class, 'show'])->name('files.show');
});

// Admin and Super Admin only routes
Route::middleware(['auth', 'verified', 'admin'])->group(function () {
    //Employee
    Route::get('/employee', [EmployeeController::class, 'index'])->name('employee.index');
    Route::get('/employee/search', [EmployeeController::class, 'search'])->name('employee.search');
    // Employee field mapping UI (for authenticated users; admin gate below for manage)
    Route::get('employees/mapping', [EmployeeMappingController::class, 'index'])->name('employees.mapping.index');

    // OAuth2 management
    Route::get('oauth2', [Oauth2ClientController::class, 'index'])->name('oauth2.index');
    Route::post('oauth2', [Oauth2ClientController::class, 'store'])->name('oauth2.store');
    Route::put('oauth2/{id}', [Oauth2ClientController::class, 'update'])->name('oauth2.update');
    Route::delete('oauth2/{id}', [Oauth2ClientController::class, 'destroy'])->name('oauth2.destroy');
    Route::get('oauth2/{id}/auth-url', [Oauth2ClientController::class, 'getAuthUrl'])->name('oauth2.auth-url');
    Route::post('oauth2/{id}/disconnect', [Oauth2ClientController::class, 'disconnect'])->name('oauth2.disconnect');

    // Zoho People Mapping management
    Route::get('zoho-people-mapping', [ZohoPeopleMappingController::class, 'index'])->name('zoho-people-mapping.index');
    Route::post('zoho-people-mapping/sync-file-by-form', [ZohoPeopleMappingController::class, 'syncFileByForm'])->name('zoho-people-mapping.sync-file-by-form');
    Route::post('zoho-people-mapping/sync-all-forms', [ZohoPeopleMappingController::class, 'syncAllForms'])->name('zoho-people-mapping.sync-all-forms');
    Route::post('zoho-people-mapping/sync-fields-sections', [ZohoPeopleMappingController::class, 'syncFieldsAndSections'])->name('zoho-people-mapping.sync-fields-sections');
    Route::post('zoho-people-mapping/forms/{formId}/sync-fields-sections', [ZohoPeopleMappingController::class, 'syncSingleFormFieldsAndSections'])->name('zoho-people-mapping.sync-single-form-fields-sections');
    Route::post('zoho-people-mapping/sync-employees', [ZohoPeopleMappingController::class, 'syncEmployees'])->name('zoho-people-mapping.sync-employees');
    Route::post('zoho-people-mapping/pull-files', [ZohoPeopleMappingController::class, 'pullFiles'])->name('zoho-people-mapping.pull-files');
    Route::put('zoho-people-mapping/sections/{id}', [ZohoPeopleMappingController::class, 'updateSection'])->name('zoho-people-mapping.update-section');
        Route::post('zoho-people-mapping/forms/{formId}/toggle-sync', [ZohoPeopleMappingController::class, 'toggleSyncEnabled'])->name('zoho-people-mapping.toggle-sync');
        Route::post('zoho-people-mapping/forms/{formId}/folder-config', [ZohoPeopleMappingController::class, 'updateFolderConfig'])->name('zoho-people-mapping.update-folder-config');
    Route::post('zoho-people-mapping/notifications/{notificationId}/read', [ZohoPeopleMappingController::class, 'markNotificationAsRead'])->name('zoho-people-mapping.mark-notification-read');

    // Manage employee field mappings
    Route::post('employees/mapping/bulk', [EmployeeMappingController::class, 'upsertMany'])->name('employee.mapping.bulk');

});

// Super Admin only routes
Route::middleware(['auth', 'verified', 'superadmin'])->group(function () {
    Route::resource('users', \App\Http\Controllers\UserController::class);
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
