<?php

namespace App\Http\Controllers;

use App\Models\ZohoPeopleForm;
use App\Models\EmployeeFieldMapping;
use App\Models\ZohoPeopleTabularSection;
use App\Models\ZohoPeopleField;
use App\ZohoPeople\src\ZohoRecordOperation;
use App\Jobs\SyncAllFilesJob;
use App\Jobs\SyncAllFormsJob;
use App\Jobs\SyncAllZohoDataJob;
use App\Jobs\SyncFieldsAndSectionsJob;
use App\Jobs\SyncSingleFormFieldsAndSectionsJob;
use App\Jobs\PullFilesForRecordJob;
use App\Jobs\SyncEmployeesJob;
use App\Jobs\SyncFormJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Illuminate\Support\Facades\Schema;

class ZohoPeopleMappingController extends Controller
{
    /**
     * Display Zoho People sync management page.
     */
    public function index(Request $request)
    {
        $forms = ZohoPeopleForm::with(['tabularSections', 'fields'])->orderBy('id', 'asc')->get();

        $data = $forms->map(function ($form) {
            $groupableFields = ZohoPeopleField::where('form_id', $form->id)
                ->whereNull('tabular_section_id')
                ->orderBy('field_name')
                ->get(['id', 'field_name', 'field_label'])
                ->map(function ($field) {
                    return [
                        'id' => (string) $field->id,
                        'field_name' => $field->field_name,
                        'field_label' => $field->field_label,
                    ];
                });

            return [
                'id' => (string) $form->id,
                'form_link_name' => $form->form_link_name,
                'form_name' => $form->form_name,
                'form_description' => $form->form_description,
                'iscustom' => $form->iscustom,
                'isVisible' => $form->isVisible,
                'is_sync_enabled' => $form->is_sync_enabled,
                'folder_group_mode' => $form->folder_group_mode ?? 'default',
                'folder_group_field_id' => $form->folder_group_field_id ? (string) $form->folder_group_field_id : null,
                'folder_group_fields' => $groupableFields,
                // Sync status fields
                'last_sync_at' => $form->last_sync_at?->toISOString(),
                'last_sync_records_count' => $form->last_sync_records_count,
                'last_sync_status' => $form->last_sync_status,
                'tabular_sections' => $form->tabularSections->map(function ($section) {
                    return [
                        'id' => (string) $section->id,
                        'section_name' => $section->section_name,
                        'section_label' => $section->section_label,
                    ];
                }),
                'fields' => collect($form->fields)
                    ->filter(function ($field) {
                        return strtolower($field->field_type) === 'file_upload';
                    })
                    ->values()
                    ->map(function ($field) {
                        return [
                            'id' => (string) $field->id,
                            'field_name' => $field->field_name,
                            'field_label' => $field->field_label,
                            'field_type' => $field->field_type,
                            'field_maxlength' => $field->field_maxlength,
                            'field_maxsize' => $field->field_maxsize,
                            'field_autofillvalue' => $field->field_autofillvalue,
                            'ismandatory' => $field->ismandatory,
                            'tabular_section_id' => $field->tabular_section_id ? (string) $field->tabular_section_id : null,
                        ];
                    }),


                // For Employee form, include mapping preview and stats
                'employee_mapping' => strtolower($form->form_link_name) === 'employee'
                    ? (function () use ($form) {
                        // Lấy tất cả cột từ bảng employees làm base
                        $localFields = collect(Schema::getColumnListing('employees'))
                            ->reject(fn($column) => in_array($column, ['created_at', 'updated_at']))
                            ->map(function ($column) {
                                $type = DB::getSchemaBuilder()->getColumnType('employees', $column);

                                // Tìm mapping hiện tại từ employee_field_mappings (nếu có)
                                $mapping = EmployeeFieldMapping::where('local_field', $column)->first();

                                return [
                                    'local_field' => $column,
                                    'local_field_type' => $type,
                                    'zoho_field' => $mapping && $mapping->zoho_field_id ? (string) $mapping->zoho_field_id : '',
                                    'label' => $column, // Sử dụng tên column làm label
                                    'is_required' => $mapping ? (bool) $mapping->is_required : false,
                                    'type_label' => $mapping && isset($mapping->meta['type_label']) ? $mapping->meta['type_label'] : '',
                                ];
                            });

                        // Lấy tất cả zoho fields để làm options cho dropdown
                        $zohoFields = ZohoPeopleField::where('form_id', $form->id)
                            ->orderBy('field_name')
                            ->get(['id', 'field_name', 'field_label', 'field_type', 'ismandatory'])
                            ->map(function ($field) {
                                return [
                                    'id' => (string) $field->id,
                                    'field_name' => $field->field_name,
                                    'field_label' => $field->field_label,
                                    'field_type' => $field->field_type,
                                    'ismandatory' => (bool) $field->ismandatory,
                                ];
                            });
                        return [
                            'total' => $localFields->count(),
                            'mapped' => $localFields->filter(fn($field) => !empty($field['zoho_field']))->count(),
                            'unmapped' => $localFields->filter(fn($field) => empty($field['zoho_field']))->count(),
                            'items' => $localFields,
                            'zohoFields' => $zohoFields,
                        ];
                    })()
                    : null,
            ];
        });

        return Inertia::render('zoho-people-mapping', [
            'forms' => $data,
        ]);
    }

    /**
     * Sync all forms from Zoho People.
     */
    public function syncAllForms(Request $request)
    {
        try {
            // Dispatch job to queue with notification enabled
            SyncAllFormsJob::dispatch(Auth::id(), true);

            return redirect()->back()->with([
                'flash' => [
                    'status' => 'success',
                    'message' => 'Đã bắt đầu đồng bộ toàn bộ form. Bạn sẽ nhận được thông báo khi hoàn thành.',
                ],
            ]);
        } catch (\Exception $e) {
            return redirect()->back()->with([
                'flash' => [
                    'status' => 'error',
                    'errorMessage' => 'Lỗi khi bắt đầu đồng bộ: ' . $e->getMessage(),
                ],
            ]);
        }
    }

    /**
     * Sync file by specific form from Zoho People.
     */
    public function syncFileByForm(Request $request)
    {
        try {
            // Dispatch job to queue with notification enabled
            SyncFormJob::dispatch($request->input('form_link_name'), Auth::id(), true);

            return redirect()->back()->with([
                'flash' => [
                    'status' => 'success',
                    'message' => 'Đã bắt đầu đồng bộ form. Bạn sẽ nhận được thông báo khi hoàn thành.',
                ],
            ]);
        } catch (\Exception $e) {
            return redirect()->back()->with([
                'flash' => [
                    'status' => 'error',
                    'errorMessage' => 'Lỗi khi bắt đầu đồng bộ: ' . $e->getMessage(),
                ],
            ]);
        }
    }

    /**
     * Sync fields and sections for existing forms.
     */
    public function syncFieldsAndSections(Request $request)
    {
        try {
            // Dispatch job to queue with notification enabled
            SyncFieldsAndSectionsJob::dispatch(Auth::id(), true);

            return redirect()->back()->with([
                'flash' => [
                    'status' => 'success',
                    'message' => 'Đã bắt đầu đồng bộ fields và sections. Bạn sẽ nhận được thông báo khi hoàn thành.',
                ],
            ]);
        } catch (\Exception $e) {
            return redirect()->back()->with([
                'flash' => [
                    'status' => 'error',
                    'errorMessage' => 'Lỗi khi bắt đầu đồng bộ: ' . $e->getMessage(),
                ],
            ]);
        }
    }

    /**
     * Sync fields and sections for a specific form.
     */
    public function syncSingleFormFieldsAndSections(Request $request, string $formId)
    {
        try {
            // Verify form exists
            $form = ZohoPeopleForm::findOrFail($formId);

            // Dispatch job to queue with notification enabled
            SyncSingleFormFieldsAndSectionsJob::dispatch($formId, Auth::id(), true);

            return redirect()->back()->with([
                'flash' => [
                    'status' => 'success',
                    'message' => "Đã bắt đầu đồng bộ fields và sections cho form '{$form->form_name}'. Bạn sẽ nhận được thông báo khi hoàn thành.",
                ],
            ]);
        } catch (\Exception $e) {
            return redirect()->back()->with([
                'flash' => [
                    'status' => 'error',
                    'errorMessage' => 'Lỗi khi bắt đầu đồng bộ: ' . $e->getMessage(),
                ],
            ]);
        }
    }

    /**
     * Update section name.
     */
    public function updateSection(Request $request, string $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $section = ZohoPeopleTabularSection::findOrFail($id);
        $section->update([
            'section_name' => $validated['name']
        ]);

        return back()->with('success', 'Cập nhật section thành công!');
    }

    /**
     * Update folder grouping configuration for a form.
     *
     * Allows admin to choose how synced files are grouped:
     * - default: Form / Year / Employee (current behaviour)
     * - field:   Form / Year / <value of selected field>
     */
    public function updateFolderConfig(Request $request, string $formId)
    {
        $validated = $request->validate([
            'mode' => 'required|string|in:default,field',
            'field_id' => 'nullable|string|exists:zoho_people_fields,id|required_if:mode,field',
        ]);

        $form = ZohoPeopleForm::findOrFail($formId);

        if ($validated['mode'] === 'default') {
            $form->update([
                'folder_group_mode' => null,
                'folder_group_field_id' => null,
            ]);
        } else {
            $field = ZohoPeopleField::where('form_id', $form->id)
                ->where('id', $validated['field_id'])
                ->firstOrFail();

            $form->update([
                'folder_group_mode' => 'field',
                'folder_group_field_id' => (string) $field->id,
            ]);
        }

        return response()->json([
            'success' => true,
            'folder_group_mode' => $form->folder_group_mode ?? 'default',
            'folder_group_field_id' => $form->folder_group_field_id,
        ]);
    }

    /**
     * Pull files from Zoho People for a specific form and record.
     */
    public function pullFiles(Request $request)
    {
        $request->validate([
            'form_link_name' => 'required|string',
            'record_id' => 'required|string',
        ]);

        try {
            // Dispatch job to queue
            PullFilesForRecordJob::dispatch(
                $request->form_link_name,
                $request->record_id,
                Auth::id()
            );

            return redirect()->back()->with([
                'flash' => [
                    'status' => 'success',
                    'message' => "Đã bắt đầu tải file. Bạn sẽ nhận được thông báo khi hoàn thành.",
                ],
            ]);
        } catch (\Exception $e) {
            return redirect()->back()->with([
                'flash' => [
                    'status' => 'error',
                    'errorMessage' => 'Lỗi khi bắt đầu tải file: ' . $e->getMessage(),
                ],
            ]);
        }
    }

    /**
     * Sync employees data from Zoho People into DB.
     */
    public function syncEmployees(Request $request)
    {
        try {
            SyncEmployeesJob::dispatch(Auth::id());

            return redirect()->back()->with([
                'flash' => [
                    'status' => 'success',
                    'message' => 'Đã bắt đầu đồng bộ dữ liệu nhân viên. Bạn sẽ nhận được thông báo khi hoàn thành.',
                ],
            ]);
        } catch (\Exception $e) {
            return redirect()->back()->with([
                'flash' => [
                    'status' => 'error',
                    'errorMessage' => 'Lỗi khi bắt đầu đồng bộ nhân viên: ' . $e->getMessage(),
                ],
            ]);
        }
    }

    /**
     * Sync all files from all visible forms.
     */
    public function syncAllFiles(Request $request)
    {
        try {
            // Dispatch job to queue with notification enabled
            SyncAllFilesJob::dispatch(Auth::id(), true);

            return redirect()->back()->with([
                'flash' => [
                    'status' => 'success',
                    'message' => 'Đã bắt đầu đồng bộ file. Bạn sẽ nhận được thông báo khi hoàn thành.',
                ],
            ]);
        } catch (\Exception $e) {
            return redirect()->back()->with([
                'flash' => [
                    'status' => 'error',
                    'errorMessage' => 'Lỗi khi bắt đầu đồng bộ file: ' . $e->getMessage(),
                ],
            ]);
        }
    }

    /**
     * Sync all Zoho data (forms, fields/sections, files) in sequence.
     */
    public function syncAllZohoData(Request $request)
    {
        try {
            SyncAllZohoDataJob::dispatch(Auth::id());

            return redirect()->back()->with([
                'flash' => [
                    'status' => 'success',
                    'message' => 'Đã bắt đầu đồng bộ toàn bộ dữ liệu Zoho (Forms, Fields, Files). Bạn sẽ nhận được thông báo khi hoàn thành.',
                ],
            ]);
        } catch (\Exception $e) {
            return redirect()->back()->with([
                'flash' => [
                    'status' => 'error',
                    'errorMessage' => 'Lỗi khi bắt đầu đồng bộ: ' . $e->getMessage(),
                ],
            ]);
        }
    }

    /**
     * Toggle sync enabled status for a form.
     */
    public function toggleSyncEnabled(Request $request, string $formId)
    {
        try {
            $form = ZohoPeopleForm::findOrFail($formId);
            $form->update([
                'is_sync_enabled' => !$form->is_sync_enabled,
            ]);

            $status = $form->is_sync_enabled ? 'bật' : 'tắt';

            return response()->json([
                'success' => true,
                'is_sync_enabled' => $form->is_sync_enabled,
                'message' => "Đã {$status} đồng bộ file cho form '{$form->form_name}'.",
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi cập nhật trạng thái: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mark notification as read.
     */
    public function markNotificationAsRead(Request $request, string $notificationId)
    {
        $authUser = Auth::user();
        $notification = null;
        if ($authUser instanceof \App\Models\User) {
            $notification = $authUser->notifications()->find($notificationId);
        }

        if ($notification) {
            $notification->markAsRead();
            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false], 404);
    }
}
