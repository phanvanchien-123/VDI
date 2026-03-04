<?php

namespace App\Services\FileStorage;

use App\Models\File as AppFile;
use App\Models\Folder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FileRecordService
{
    /**
     * Create or update a file record in the database.
     *
     * @param int $folderId The folder ID to store the file in
     * @param string $filename The original filename
     * @param string $mimeType The MIME type of the file
     * @param array $storageInfo Storage information from FileStorageManager::store()
     * @param array $metadata Additional metadata
     * @param array $recordDetails Record details for modification time
     * @return AppFile
     */
    public function createOrUpdateRecord(
        int $folderId,
        string $filename,
        string $mimeType,
        array $storageInfo,
        array $metadata = [],
        array $recordDetails = []
    ): AppFile {
        $normalizedName = Str::ascii($filename);
        $checksum = $storageInfo['checksum'] ?? null;
        $zohoId = $metadata['zohoid'] ?? null;
        $zohoFieldName = $metadata['zohofieldname'] ?? null;

        // Check for existing file with same checksum AND same Zoho record
        // This allows the same file content to exist in different Zoho records
        if ($checksum) {
            $existing = $this->findByChecksum($folderId, $checksum, $zohoId, $zohoFieldName);
            if ($existing) {
                Log::channel('sync-files')->info('File skipped - duplicate checksum for same record', [
                    'filename' => $filename,
                    'existing_file_id' => $existing->id,
                    'existing_file_name' => $existing->name,
                    'checksum' => $checksum,
                    'zohoid' => $zohoId,
                ]);
                return $existing;
            }
        }

        // Find old file to replace
        $oldFile = $this->findExistingFile($folderId, $metadata);

        $version = 1;
        if ($oldFile) {
            $oldFile->update(['is_active' => false]);
            $version = ($oldFile->version_number ?? 1) + 1;
        }

        // Create new file record
        $newFile = AppFile::create([
            'folder_id' => $folderId,
            'name' => $filename,
            'name_normalized' => $normalizedName,
            'mime_type' => $mimeType,
            'size_bytes' => $storageInfo['size_bytes'],
            'storage_uri' => $storageInfo['url'],
            'checksum_sha256' => $checksum,
            'modifile_time' => $recordDetails['ModifiedTime'] ?? null,
            'is_active' => true,
            'replaces' => $oldFile?->id,
            'version_number' => $version,
            'metadata' => $this->buildFileMetadata($storageInfo, $metadata),
        ]);

        // Update old file with reference to new file
        if ($oldFile) {
            $oldFile->update(['replaced_by' => $newFile->id]);
            Log::channel('sync-files')->info('File replaced', [
                'new_file_id' => $newFile->id,
                'filename' => $filename,
                'old_file_id' => $oldFile->id,
                'version' => $version,
            ]);
        } else {
            // Only increment folder count for new files (not replacements)
            $folder = Folder::find($folderId);
            if ($folder) {
                $folder->incrementTotalFiles();
            }
            Log::channel('sync-files')->info('File created', [
                'file_id' => $newFile->id,
                'filename' => $filename,
                'folder_id' => $folderId,
            ]);
        }

        return $newFile;
    }

    /**
     * Find a file by checksum in a folder with matching Zoho record ID.
     * This ensures the same file can exist in multiple Zoho records.
     *
     * @param int $folderId
     * @param string $checksum
     * @param string|null $zohoId The Zoho record ID
     * @param string|null $zohoFieldName The Zoho field name
     * @return AppFile|null
     */
    public function findByChecksum(int $folderId, string $checksum, ?string $zohoId = null, ?string $zohoFieldName = null): ?AppFile
    {
        $query = AppFile::where('folder_id', $folderId)
            ->where('checksum_sha256', $checksum)
            ->where('is_active', true);

        // If zohoId is provided, only match files from the same Zoho record
        if ($zohoId !== null) {
            $query->where('metadata->zohoid', $zohoId);
        }

        // If zohoFieldName is provided, also match the field name
        if ($zohoFieldName !== null) {
            $query->where('metadata->zohofieldname', $zohoFieldName);
        }

        return $query->first();
    }

    /**
     * Find existing file based on metadata identifiers.
     *
     * @param int $folderId
     * @param array $metadata
     * @return AppFile|null
     */
    public function findExistingFile(int $folderId, array $metadata): ?AppFile
    {
        return AppFile::where('folder_id', $folderId)
            ->where('is_active', true)
            ->where(function ($q) use ($metadata) {
                if (!empty($metadata['zohorowid'])) {
                    $q->where('metadata->zohorowid', $metadata['zohorowid']);
                    if (!empty($metadata['zohofieldname'])) {
                        $q->where('metadata->zohofieldname', $metadata['zohofieldname']);
                    }
                } elseif (!empty($metadata['zohoid'])) {
                    $q->where('metadata->zohoid', $metadata['zohoid']);
                    if (!empty($metadata['zohofieldname'])) {
                        $q->where('metadata->zohofieldname', $metadata['zohofieldname']);
                    }
                }
                if (!empty($metadata['download_link'])) {
                    $q->orWhere('metadata->download_link', $metadata['download_link']);
                }
            })
            ->first();
    }

    /**
     * Build the file metadata array.
     *
     * @param array $storageInfo
     * @param array $additionalMetadata
     * @return array
     */
    protected function buildFileMetadata(array $storageInfo, array $additionalMetadata): array
    {
        $baseMetadata = [
            'source' => 'zoho-people',
            'storage_driver' => $storageInfo['driver'] ?? 'local',
            'stored_path' => $storageInfo['path'],
            'original_filename' => $storageInfo['original_filename'],
            'normalized_filename' => $storageInfo['normalized_filename'],
        ];

        if (isset($additionalMetadata['download_link'])) {
            $baseMetadata['download_link'] = $additionalMetadata['download_link'];
        }

        return array_merge($baseMetadata, $additionalMetadata);
    }

    /**
     * Deactivate a file record.
     *
     * @param int $fileId
     * @param bool $updateFolderCount Whether to decrement folder total_files count
     * @return bool
     */
    public function deactivate(int $fileId, bool $updateFolderCount = true): bool
    {
        $file = AppFile::find($fileId);
        if (!$file) {
            return false;
        }

        $wasActive = $file->is_active;
        $result = $file->update(['is_active' => false]);

        // Decrement folder count if file was active and we should update count
        if ($result && $wasActive && $updateFolderCount) {
            $folder = Folder::find($file->folder_id);
            if ($folder) {
                $folder->decrementTotalFiles();
            }
        }

        return $result;
    }

    /**
     * Get all active files in a folder.
     *
     * @param int $folderId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getActiveFilesInFolder(int $folderId)
    {
        return AppFile::where('folder_id', $folderId)
            ->where('is_active', true)
            ->get();
    }

    /**
     * Get file by ID.
     *
     * @param int $fileId
     * @return AppFile|null
     */
    public function find(int $fileId): ?AppFile
    {
        return AppFile::find($fileId);
    }

    /**
     * Delete a file record.
     *
     * @param int $fileId
     * @param bool $updateFolderCount Whether to decrement folder total_files count
     * @return bool
     */
    public function delete(int $fileId, bool $updateFolderCount = true): bool
    {
        $file = AppFile::find($fileId);
        if (!$file) {
            return false;
        }

        $wasActive = $file->is_active;
        $folderId = $file->folder_id;
        $result = $file->delete();

        // Decrement folder count if file was active and we should update count
        if ($result && $wasActive && $updateFolderCount) {
            $folder = Folder::find($folderId);
            if ($folder) {
                $folder->decrementTotalFiles();
            }
        }

        return $result;
    }
}
