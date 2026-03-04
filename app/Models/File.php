<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class File extends Model
{
    use HasFactory;

    protected $fillable = [
        'folder_id',
        'name',
        'name_normalized',
        'mime_type',
        'size_bytes',
        'storage_uri',
        'checksum_sha256',
        'created_by',
        'metadata',
        'modifile_time',
        'is_active',
        'replaces',
        'replaced_by',
        'version_number',
    ];

    protected $casts = [
        'metadata' => 'array',
        'size_bytes' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the folder that owns the file.
     */
    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    /**
     * Get the tags that belong to this file.
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'file_tags');
    }

    /**
     * Check if a file name is unique within its folder.
     */
    public static function isNameUniqueInFolder(string $name, int $folderId, ?int $excludeId = null): bool
    {
        $query = self::where('folder_id', $folderId)
            ->whereRaw('lower(name) = ?', [strtolower($name)]);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->count() === 0;
    }

    /**
     * Get files with fuzzy name search.
     * Supports both Vietnamese (with diacritics) and normalized (ASCII) search.
     * 
     * @param string $query Search query
     * @param int|array|null $folderIds Single folder ID, array of folder IDs, or null for all folders
     */
    public static function searchByName(string $query, int|array|null $folderIds = null)
    {
        $queryLower = strtolower($query);
        $queryNormalized = strtolower(\Illuminate\Support\Str::ascii($query));

        $builder = self::where(function ($q) use ($queryLower, $queryNormalized) {
            // Search in original name (Vietnamese with diacritics)
            $q->whereRaw('lower(name) ILIKE ?', ['%' . $queryLower . '%'])
              // Also search in normalized name (ASCII without diacritics)
              ->orWhereRaw('lower(name_normalized) ILIKE ?', ['%' . $queryNormalized . '%']);
        });

        if ($folderIds !== null) {
            if (is_array($folderIds)) {
                $builder->whereIn('folder_id', $folderIds);
            } else {
                $builder->where('folder_id', $folderIds);
            }
        }

        return $builder->orderBy('name');
    }

    /**
     * Get files by metadata exact match.
     */
    public static function searchByMetadata(array $metadata, ?int $folderId = null)
    {
        $builder = self::whereJsonContains('metadata', $metadata);

        if ($folderId !== null) {
            $builder->where('folder_id', $folderId);
        }

        return $builder->orderBy('name');
    }

    /**
     * Get files by tag membership.
     */
    public static function searchByTag(string $tag, ?int $folderId = null)
    {
        $builder = self::whereRaw("metadata->'tags' ? ?", [$tag]);

        if ($folderId !== null) {
            $builder->where('folder_id', $folderId);
        }

        return $builder->orderBy('name');
    }

    /**
     * Get formatted file size.
     */
    public function getFormattedSize(): string
    {
        if ($this->size_bytes === null) {
            return 'Unknown';
        }

        $bytes = $this->size_bytes;
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }

    /**
     * Get file extension.
     */
    public function getExtension(): string
    {
        return pathinfo($this->name, PATHINFO_EXTENSION);
    }

    /**
     * Check if file is an image.
     */
    public function isImage(): bool
    {
        return str_starts_with($this->mime_type ?? '', 'image/');
    }

    /**
     * Check if file is a document.
     */
    public function isDocument(): bool
    {
        $documentMimes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'text/plain',
        ];

        return in_array($this->mime_type, $documentMimes);
    }

    /**
     * Get all versions of this file (history).
     * Traces back through replaces/replaced_by relationships to find all versions.
     */
    public function getHistory()
    {
        // Find the root version (the one without a 'replaces' field, or trace back)
        $rootVersion = $this;
        $visited = [];
        
        // Trace back to find the first version
        while ($rootVersion->replaces && !isset($visited[$rootVersion->replaces])) {
            $visited[$rootVersion->id] = true;
            $prevVersion = self::find($rootVersion->replaces);
            if (!$prevVersion) {
                break;
            }
            $rootVersion = $prevVersion;
        }

        // Collect all versions by following replaced_by chain
        $versions = [$rootVersion];
        $current = $rootVersion;
        $visited = [$rootVersion->id => true];

        while ($current->replaced_by && !isset($visited[$current->replaced_by])) {
            $nextVersion = self::find($current->replaced_by);
            if (!$nextVersion) {
                break;
            }
            $versions[] = $nextVersion;
            $visited[$nextVersion->id] = true;
            $current = $nextVersion;
        }

        // If current file is not in the chain, add it
        if (!isset($visited[$this->id])) {
            // Check if there are other files with same metadata that should be grouped
            // For now, we'll use the chain we found
        }

        // Sort by version_number or created_at
        usort($versions, function($a, $b) {
            if ($a->version_number && $b->version_number) {
                return $a->version_number <=> $b->version_number;
            }
            return $a->created_at <=> $b->created_at;
        });

        return collect($versions);
    }

    /**
     * Get all versions of a file by finding files with same metadata identifiers.
     * This is a simpler approach that groups files by zohoid + zohofieldname or zohorowid.
     */
    public static function getVersionsByMetadata(int $fileId)
    {
        $file = self::find($fileId);
        if (!$file) {
            return collect();
        }

        $metadata = $file->metadata ?? [];
        
        // Build query to find related files
        $query = self::where('folder_id', $file->folder_id);

        // Group by zohorowid + zohofieldname (for tabular sections) or zohoid + zohofieldname (for general fields)
        if (!empty($metadata['zohorowid']) && !empty($metadata['zohofieldname'])) {
            $query->whereRaw("metadata->>'zohorowid' = ?", [$metadata['zohorowid']])
                  ->whereRaw("metadata->>'zohofieldname' = ?", [$metadata['zohofieldname']]);
        } elseif (!empty($metadata['zohoid']) && !empty($metadata['zohofieldname'])) {
            $query->whereRaw("metadata->>'zohoid' = ?", [$metadata['zohoid']])
                  ->whereRaw("metadata->>'zohofieldname' = ?", [$metadata['zohofieldname']]);
        } elseif (!empty($metadata['download_link'])) {
            // Fallback to download_link
            $query->whereRaw("metadata->>'download_link' = ?", [$metadata['download_link']]);
        } else {
            // If no metadata identifiers, return just this file
            return collect([$file]);
        }

        $versions = $query->orderBy('version_number', 'asc')
                         ->orderBy('created_at', 'asc')
                         ->get();
        return $versions;
    }
}