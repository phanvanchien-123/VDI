<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Folder;
use App\Models\File;
use Illuminate\Support\Str;

class SampleDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rootFolderId = Folder::getRootFolderId();
        
        $folders = [
            ['name' => 'Advance Payment Request', 'name_normalized' => Str::ascii('Advance Payment Request'), 'metadata' => ['source' => 'zoho-people']],
            ['name' => 'Legal Contract Management', 'name_normalized' => Str::ascii('Legal Contract Management'), 'metadata' => ['source' => 'zoho-people']],
            ['name' => 'Project', 'name_normalized' => Str::ascii('Project'), 'metadata' => ['source' => 'zoho-people']],
            ['name' => 'Employee', 'name_normalized' => Str::ascii('Employee'), 'metadata' => ['source' => 'zoho-people']],
        ];

        $createdFolders = [];
        foreach ($folders as $folderData) {
            $folder = Folder::create([
                'name' => $folderData['name'],
                'name_normalized' => $folderData['name_normalized'],
                'parent_id' => $rootFolderId,
                'metadata' => $folderData['metadata'],
            ]);
            $createdFolders[] = $folder;
        }

        // Create some subfolders
        $subfolders = [
            ['name' => 'Documents', 'name_normalized' => Str::ascii('Documents'), 'parent' => 'Advance Payment Request'],
            ['name' => 'Images', 'name_normalized' => Str::ascii('Images'), 'parent' => 'Employee'],
            ['name' => 'Reports', 'name_normalized' => Str::ascii('Reports'), 'parent' => 'Project'],
        ];

        foreach ($subfolders as $subfolderData) {
            $parentFolder = collect($createdFolders)->firstWhere('name', $subfolderData['parent']);
            if ($parentFolder) {
                Folder::create([
                    'name' => $subfolderData['name'],
                    'name_normalized' => $subfolderData['name_normalized'],
                    'parent_id' => $parentFolder->id,
                    'metadata' => ['tags' => ['subfolder']],
                ]);
            }
        }
    }
}