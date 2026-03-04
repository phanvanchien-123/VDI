<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

class Folder extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'name_normalized',
        'identify_id',
        'parent_id',
        'created_by',
        'metadata',
        'total_files',
    ];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the parent folder.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Folder::class, 'parent_id');
    }

    /**
     * Get the child folders.
     */
    public function children(): HasMany
    {
        return $this->hasMany(Folder::class, 'parent_id');
    }

    /**
     * Get the files in this folder.
     */
    public function files(): HasMany
    {
        return $this->hasMany(File::class);
    }

    /**
     * Get the tags that belong to this folder.
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'folder_tags');
    }

    /**
     * Get the root folder ID, creating it if it doesn't exist.
     * Uses locking to prevent race conditions.
     */
    public static function getRootFolderId(): int
    {
        return DB::transaction(function () {
            $root = self::where('identify_id', 'root')
                ->lockForUpdate()
                ->first();

            if (!$root) {
                $root = self::whereNull('parent_id')->where('name', '/')->first();
                if ($root) {
                    $root->update(['identify_id' => 'root']);
                } else {
                    $root = self::create([
                        'name' => '/',
                        'name_normalized' => '/',
                        'identify_id' => 'root',
                        'parent_id' => null,
                        'metadata' => [],
                    ]);
                }
            }

            return $root->id;
        });
    }

    /**
     * Check if a folder name is unique within its parent.
     */
    public static function isNameUniqueInParent(string $name, ?int $parentId, ?int $excludeId = null): bool
    {
        $query = self::where('parent_id', $parentId)
            ->whereRaw('lower(name) = ?', [strtolower($name)]);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->count() === 0;
    }

    /**
     * Get folders with fuzzy name search.
     * Supports both Vietnamese (with diacritics) and normalized (ASCII) search.
     */
    public static function searchByName(string $query, ?int $parentId = null)
    {
        $queryLower = strtolower($query);
        $queryNormalized = strtolower(\Illuminate\Support\Str::ascii($query));

        $builder = self::where(function ($q) use ($queryLower, $queryNormalized) {
            // Search in original name (Vietnamese with diacritics)
            $q->whereRaw('lower(name) ILIKE ?', ['%' . $queryLower . '%'])
              // Also search in normalized name (ASCII without diacritics)
              ->orWhereRaw('lower(name_normalized) ILIKE ?', ['%' . $queryNormalized . '%']);
        });

        if ($parentId !== null) {
            $builder->where('parent_id', $parentId);
        }

        return $builder->orderBy('name');
    }

    /**
     * Get folders by metadata exact match.
     */
    public static function searchByMetadata(array $metadata, ?int $parentId = null)
    {
        $builder = self::whereJsonContains('metadata', $metadata);

        if ($parentId !== null) {
            $builder->where('parent_id', $parentId);
        }

        return $builder->orderBy('name');
    }

    /**
     * Get folders by tag membership.
     */
    public static function searchByTag(string $tag, ?int $parentId = null)
    {
        $builder = self::whereRaw("metadata->'tags' ? ?", [$tag]);

        if ($parentId !== null) {
            $builder->where('parent_id', $parentId);
        }

        return $builder->orderBy('name');
    }

    /**
     * Get the full path of this folder.
     */
    public function getPath(): string
    {
        if ($this->parent_id === null) {
            return $this->name;
        }

        $path = [];
        $current = $this;

        while ($current) {
            array_unshift($path, $current->name);
            $current = $current->parent;
        }

        return implode('/', $path);
    }

    /**
     * Get path segments with IDs for breadcrumb navigation.
     * Each segment: ['id' => int, 'name' => string]
     */
    public function getPathSegments(): array
    {
        if ($this->parent_id === null) {
            return [
                ['id' => $this->id, 'name' => $this->name],
            ];
        }

        $segments = [];
        $current = $this;
        while ($current) {
            array_unshift($segments, [
                'id' => $current->id,
                'name' => $current->name,
            ]);
            $current = $current->parent;
        }

        return $segments;
    }

    /**
     * Get all descendants recursively.
     */
    public function getAllDescendants()
    {
        return self::whereRaw('id IN (
            WITH RECURSIVE descendants AS (
                SELECT id FROM folders WHERE parent_id = ?
                UNION ALL
                SELECT f.id FROM folders f
                INNER JOIN descendants d ON f.parent_id = d.id
            )
            SELECT id FROM descendants
        )', [$this->id]);
    }

    /**
     * Get all descendant folder IDs including this folder.
     * Returns an array of folder IDs that includes this folder and all nested subfolders.
     */
    public function getAllDescendantIds(): array
    {
        $descendants = $this->getAllDescendants()->pluck('id')->toArray();
        return array_merge([$this->id], $descendants);
    }

    /**
     * Get file count for this folder.
     */
    public function getFileCount(): int
    {
        return $this->files()->count();
    }

    /**
     * Get total file count including subfolders.
     */
    public function getTotalFileCount(): int
    {
        $descendants = $this->getAllDescendants();
        $descendantIds = $descendants->pluck('id')->toArray();
        $descendantIds[] = $this->id;

        return File::whereIn('folder_id', $descendantIds)->count();
    }

    /**
     * Increment total_files count for this folder and all parent folders.
     *
     * @param int $count Number to increment (default 1)
     */
    public function incrementTotalFiles(int $count = 1): void
    {
        // Increment this folder
        $this->increment('total_files', $count);

        // Increment all parent folders recursively
        $parentId = $this->parent_id;
        while ($parentId !== null) {
            $parent = self::find($parentId);
            if ($parent) {
                $parent->increment('total_files', $count);
                $parentId = $parent->parent_id;
            } else {
                break;
            }
        }
    }

    /**
     * Decrement total_files count for this folder and all parent folders.
     *
     * @param int $count Number to decrement (default 1)
     */
    public function decrementTotalFiles(int $count = 1): void
    {
        // Decrement this folder (ensure it doesn't go below 0)
        $this->decrement('total_files', min($count, $this->total_files));

        // Decrement all parent folders recursively
        $parentId = $this->parent_id;
        while ($parentId !== null) {
            $parent = self::find($parentId);
            if ($parent) {
                $parent->decrement('total_files', min($count, $parent->total_files));
                $parentId = $parent->parent_id;
            } else {
                break;
            }
        }
    }

    /**
     * Recalculate total_files for this folder based on actual file counts.
     * This includes files in all subfolders.
     */
    public function recalculateTotalFiles(): void
    {
        $totalFiles = $this->getTotalFileCount();
        $this->update(['total_files' => $totalFiles]);
    }

    /**
     * Recalculate total_files for all folders in the tree.
     * Should be called periodically or after bulk operations.
     */
    public static function recalculateAllTotalFiles(): void
    {
        DB::statement("
            WITH RECURSIVE folder_totals AS (
                SELECT
                    f.id,
                    (
                        SELECT COUNT(*) FROM files WHERE folder_id = f.id AND is_active = true
                    ) + COALESCE(
                        (
                            WITH RECURSIVE descendants AS (
                                SELECT id FROM folders WHERE parent_id = f.id
                                UNION ALL
                                SELECT fo.id FROM folders fo
                                INNER JOIN descendants d ON fo.parent_id = d.id
                            )
                            SELECT COALESCE(SUM(
                                (SELECT COUNT(*) FROM files WHERE folder_id = descendants.id AND is_active = true)
                            ), 0)
                            FROM descendants
                        ),
                        0
                    ) as total_files
                FROM folders f
            )
            UPDATE folders
            SET total_files = folder_totals.total_files
            FROM folder_totals
            WHERE folders.id = folder_totals.id
        ");
    }

    /**
     * Normalize folder name for consistent comparison (unicode NFC, trim).
     */
    protected static function normalizeFolderName(string $name): string
    {
        $trimmed = trim($name);
        if (class_exists(\Normalizer::class)) {
            $normalized = \Normalizer::normalize($trimmed, \Normalizer::FORM_C);
            return $normalized !== false ? $normalized : $trimmed;
        }
        return $trimmed;
    }

    /**
     * Build identify_id for Zoho folder structure (exact search, no unicode issues).
     */
    public static function buildZohoIdentifyId(string $formLinkName, ?string $year = null, ?string $employeeId = null): string
    {
        $id = 'zoho_form_' . $formLinkName;
        if ($year !== null) {
            $id .= '_' . $year;
        }
        if ($employeeId !== null) {
            $id .= '_' . $employeeId;
        }
        return $id;
    }

    /**
     * Find folder by identify_id (exact match).
     */
    public static function findByIdentifyId(string $identifyId): ?Folder
    {
        return self::where('identify_id', $identifyId)->first();
    }

    /**
     * Find or create a folder. Prefers identify_id for exact search when provided.
     *
     * @param string $name Folder name
     * @param int|null $parentId Parent folder ID
     * @param array $attributes Additional attributes (identify_id, name_normalized, metadata, etc.)
     * @return Folder
     */
    public static function findOrCreateFolder(string $name, ?int $parentId, array $attributes = []): Folder
    {
        $identifyId = $attributes['identify_id'] ?? null;

        // Exact search by identify_id when available
        if ($identifyId) {
            $existing = self::where('identify_id', $identifyId)->first();
            if ($existing) {
                return $existing;
            }
        }

        $safeName = self::normalizeFolderName(trim($name) ?: 'Unknown');

        // Fallback: search by parent + name
        $existing = self::where('parent_id', $parentId)
            ->whereRaw('lower(name) = lower(?)', [$safeName])
            ->first();

        if ($existing) {
            if ($identifyId && empty($existing->identify_id)) {
                $existing->update(['identify_id' => $identifyId]);
            }
            return $existing;
        }

        $createData = array_merge([
            'name' => $safeName,
            'name_normalized' => \Illuminate\Support\Str::ascii($safeName),
            'parent_id' => $parentId,
        ], $attributes);

        return self::create($createData);
    }
}