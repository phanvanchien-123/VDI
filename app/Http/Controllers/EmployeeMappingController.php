<?php

namespace App\Http\Controllers;

use App\Models\EmployeeFieldMapping;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class EmployeeMappingController extends Controller
{
    public function upsertMany(Request $request)
    {
        $data = $request->validate([
            'mappings' => 'required|array',
            'mappings.*.local_field' => 'required|string',
            'mappings.*.zoho_field' => 'nullable|string',
            'mappings.*.local_field_type' => 'nullable|string',
            'mappings.*.is_required' => 'nullable|boolean',
        ]);

        foreach ($data['mappings'] as $item) {
            if (!empty($item['zoho_field'])) {
                // Tạo hoặc cập nhật mapping
                EmployeeFieldMapping::updateOrCreate(
                    ['local_field' => $item['local_field']],
                    [
                        'zoho_field_id' => $item['zoho_field'],
                        'local_field_type' => $item['local_field_type'],
                        'is_required' => $item['is_required'] ?? false,
                        'meta' => [
                            'type_label' => $item['type_label'] ?? '',
                        ]
                    ]
                );
            } 
            // else {
            //     EmployeeFieldMapping::where('local_field', $item['local_field'])->delete();
            // }
        }

        return redirect()->back()->with('success', 'Mappings saved successfully!');
    }
}
