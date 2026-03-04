<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use ZohoPeople\RecordOperation as ZohoRecordOperation;
use App\Models\Employee;
use App\Models\EmployeeFieldMapping;
use App\Models\ZohoPeopleField;
use Illuminate\Support\Facades\Log;

class AppSyncEmployee extends Command
{
    protected $signature = 'app:sync-employee-data {--user=}';
    protected $description = 'Sync employee data from Zoho People using mapping fields';

    public function handle()
    {
        $userId = $this->option('user');
        Log::info("Start sync employees by user: {$userId}");

        $zoho = new ZohoRecordOperation('zoho-people');
        $mappings = EmployeeFieldMapping::all();
        if ($mappings->isEmpty()) {
            $this->error('Không tìm thấy mapping. Hãy cấu hình Employee Mapping trước.');
            return Command::FAILURE;
        }
        $zohoFieldNames = ZohoPeopleField::pluck('field_label', 'id')->toArray();
        $mappingArray = [];
        foreach ($mappings as $mapping) {
            $zohoFieldId = $mapping->zoho_field_id;
            if ($zohoFieldId && isset($zohoFieldNames[$zohoFieldId])) {
                $zohoFieldName = $zohoFieldNames[$zohoFieldId];
                $mappingArray[$zohoFieldName] = $mapping->local_field;
            }
        }

        $this->info('Loaded ' . count($mappingArray) . ' mappings.');

        $i = 0;
        $upsertData = [];

        while (true) {
            $index = $i * 200 + 1;
            $limit = 200;
            $employees = $zoho->getRecords('employee', $index, $limit);
            if (
                !isset($employees['response']['result']) ||
                $employees['response']['status'] != 0
            ) {
                break;
            }

            $records = $employees['response']['result'];
            if (empty($records)) break;

            foreach ($records as $res) {
                $record = $res[array_key_first($res)][0];
                $dataStore = [];

                // Áp dụng mapping động
                foreach ($mappingArray as $zohoField => $localField) {
                    $dataStore[$localField] = $record[$zohoField] ?? null;
                }

                // Chuẩn hóa kiểu dữ liệu hoặc xử lý bổ sung
                if (isset($dataStore['date_of_join'])) {
                    $dataStore['date_of_join'] = date('Y-m-d', strtotime($dataStore['date_of_join']));
                }

                $upsertData[] = $dataStore;
            }

            $i++;
        }
        $cleaned = array_filter($upsertData, function ($record) {
            return !empty($record['id']);
        });
        
        if (empty($cleaned)) {
            $this->warn('No employee data found to sync.');
            return Command::SUCCESS;
        }
        $existingEmployees = Employee::whereIn('id', array_column($cleaned, 'id'))
            ->get()
            ->keyBy('id');
        
        $toInsert = [];
        $toUpdate = [];
        $now = now();
        
        foreach ($cleaned as $record) {
            $id = $record['id'];
            
            if (!isset($existingEmployees[$id])) {
                // Record chưa tồn tại -> insert với timestamps
                $record['created_at'] = $now;
                $record['updated_at'] = $now;
                $toInsert[] = $record;
            } else {
                // Record đã tồn tại -> kiểm tra có thay đổi không
                $existing = $existingEmployees[$id];
                $hasChanges = false;
                
                // So sánh từng field (bỏ qua timestamps)
                foreach ($record as $key => $value) {
                    if (in_array($key, ['created_at', 'updated_at'])) {
                        continue;
                    }
                    
                    $existingValue = $existing->$key ?? null;
                    $newValue = $value ?? null;
                    
                    $existingValue = is_string($existingValue) ? trim($existingValue) : $existingValue;
                    $newValue = is_string($newValue) ? trim($newValue) : $newValue;
                    
                    if ($existingValue !== $newValue) {
                        $hasChanges = true;
                        break;
                    }
                }
                
                if ($hasChanges) {
                    // Thêm updated_at khi update
                    $record['updated_at'] = $now;
                    $toUpdate[] = $record;
                }
            }
        }
        
        if (!empty($toInsert)) {
            Employee::insert($toInsert);
            $this->info('Inserted: ' . count($toInsert) . ' new records');
        }
        
        if (!empty($toUpdate)) {
            foreach ($toUpdate as $record) {
                Employee::where('id', $record['id'])->update($record);
            }
            $this->info('Updated: ' . count($toUpdate) . ' records with changes');
        }
        
        $totalProcessed = count($toInsert) + count($toUpdate);
        if ($totalProcessed > 0) {
            $this->info('Sync completed: ' . $totalProcessed . ' records processed out of ' . count($cleaned) . ' total');
        }
        return Command::SUCCESS;
    }
}
