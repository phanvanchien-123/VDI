<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'name_normalized',
        'description',
        'color_hex',
        'metadata',
        'created_by',
        'usage_count_total',
        'usage_count_files',
        'usage_count_folders',
    ];

    protected $casts = [
        'metadata' => 'array',
        'usage_count_total' => 'integer',
        'usage_count_files' => 'integer',
        'usage_count_folders' => 'integer',
    ];

    /**
     * Get the files that belong to this tag.
     */
    public function files(): BelongsToMany
    {
        return $this->belongsToMany(File::class, 'file_tags');
    }

    /**
     * Get the folders that belong to this tag.
     */
    public function folders(): BelongsToMany
    {
        return $this->belongsToMany(Folder::class, 'folder_tags');
    }

    /**
     * Scope to search tags by name (case-insensitive).
     * Supports both Vietnamese (with diacritics) and normalized (ASCII) search.
     */
    public function scopeSearchByName($query, $search)
    {
        if (empty($search)) {
            return $query;
        }

        $searchLower = strtolower($search);
        $searchNormalized = strtolower(\Illuminate\Support\Str::ascii($search));

        return $query->where(function ($q) use ($searchLower, $searchNormalized) {
            $q->whereRaw('lower(name) LIKE ?', ['%' . $searchLower . '%'])
              ->orWhereRaw('lower(name_normalized) LIKE ?', ['%' . $searchNormalized . '%']);
        });
    }

    /**
     * Scope to filter by metadata.
     */
    public function scopeWithMetadata($query, $key, $value)
    {
        return $query->whereRaw('metadata @> ?', [json_encode([$key => $value])]);
    }

    /**
     * Get the count of files using this tag.
     */
    public function getFileCountAttribute(): int
    {
        return (int) ($this->usage_count_files ?? 0);
    }

    /**
     * Get the count of folders using this tag.
     */
    public function getFolderCountAttribute(): int
    {
        return (int) ($this->usage_count_folders ?? 0);
    }

    /**
     * Get the total usage count (files + folders).
     */
    public function getTotalUsageCountAttribute(): int
    {
        return (int) ($this->usage_count_total ?? 0);
    }

    /**
     * Check if tag has a specific color.
     */
    public function hasColor(): bool
    {
        return !empty($this->color_hex);
    }

    /**
     * Get the color with # prefix.
     */
    public function getColorWithHashAttribute(): string
    {
        return $this->hasColor() ? '#' . $this->color_hex : '';
    }
}