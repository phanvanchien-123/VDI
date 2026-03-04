<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\File;
use App\Models\Folder;
use App\Services\FileStorage\FileStorageManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SearchFileController extends Controller
{
    protected FileStorageManager $fileStorageManager;

    public function __construct(FileStorageManager $fileStorageManager)
    {
        $this->fileStorageManager = $fileStorageManager;
    }
    /**
     * GET /api/files/search
     */
    public function SearchFiles(Request $request): JsonResponse
    {
        $search = $request->get('search');
        $tagFilter = $request->get('tag_filter');
        $folderId = Folder::getRootFolderId();

        $payload = $this->buildFolderPayload($folderId, $search, $tagFilter, $request);
        return response()->json($payload);
    }

    /**
     * Build folder payload with files & metadata filtering.
     */
    private function buildFolderPayload($folderId, $search = null, $tagFilter = null, Request $request = null): array
    {
        $folder = Folder::find($folderId);
        if (!$folder) {
            abort(404, 'Folder not found');
        }

        $search = Str::ascii($search);
        $hasMetadataFilters = $request && $this->hasMetadataFilters($request);
        $hasTagFilter = !empty($tagFilter);
        $perPage = (int) $request->get('per_page', 15);
        $page = (int) $request->get('page', 1);

        $filesQuery = File::query();

        if ($hasMetadataFilters) {
            $this->applyMetadataFilters($filesQuery, $request);
        }

        // Lọc theo tag
        if (!empty($tagFilter)) {
            $tagNames = array_filter(array_map('trim', explode(',', $tagFilter)));
            $filesQuery->whereHas('tags', function ($q) use ($tagNames) {
                $q->whereIn('tags.name', $tagNames);
            });
        }

        // Lọc theo tên file
        if (!empty($search)) {
            $filesQuery->where('name', 'ILIKE', "%{$search}%");
        }
        // Order & paginate
        $files = $filesQuery
            ->orderByDesc('created_at')
            ->paginate($perPage, ['*'], 'page', $page);

        /** -----------------------------
         *  Format kết quả
         * ----------------------------- */
        $expirationMinutes = 60;
        $expiresAt = now()->addMinutes($expirationMinutes)->toIso8601String();
        
        $filesFormatted = $files->getCollection()->map(function ($file) use ($expirationMinutes, $expiresAt) {
            // Get the stored path from metadata
            $storedPath = $file->metadata['stored_path'] ?? null;
            $storageDriver = $file->metadata['storage_driver'] ?? config('filesystems.default');
            $mimeType = $file->mime_type ?? 'application/octet-stream';
            $storageUri = $file->storage_uri;
            
            // Generate preview and download URLs
            $previewUrl = null;
            $downloadUrl = null;
            
            if ($storedPath) {
                try {
                    // Generate preview URL (inline display)
                    $previewUrl = $this->fileStorageManager->temporaryPreviewUrl(
                        $storedPath,
                        $file->name,
                        $mimeType,
                        $expirationMinutes,
                        $storageDriver
                    );
                    
                    // Generate download URL (attachment)
                    $downloadUrl = $this->fileStorageManager->temporaryDownloadUrl(
                        $storedPath,
                        $file->name,
                        $mimeType,
                        $expirationMinutes,
                        $storageDriver
                    );
                } catch (\Exception $e) {
                    // If URL generation fails, fallback to storage_uri
                    \Log::warning('Failed to generate signed URLs for file in search', [
                        'file_id' => $file->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
            
            return [
                'id' => $file->id,
                'folder_id' => $file->folder_id,
                'name' => $file->name,
                'size' => $file->getFormattedSize(),
                'mime_type' => $mimeType,
                'extension' => $file->getExtension(),
                'is_image' => $file->isImage(),
                'is_document' => $file->isDocument(),
                'created_at' => $file->created_at,
                'storage_uri' => $storageUri,
                'preview_url' => $previewUrl ?? $storageUri,
                'download_url' => $downloadUrl ?? $storageUri,
                'urls_expire_at' => $previewUrl ? $expiresAt : null,
                'path' => optional($file->folder)->getPath(),
                'path_segments' => optional($file->folder)->getPathSegments(),
                'tags' => $file->tags->map(fn($tag) => [
                    'id' => $tag->id,
                    'name' => $tag->name,
                ]),
            ];
        });

        return [
            'current_page' => $files->currentPage(),
            'per_page' => $files->perPage(),
            'total' => $files->total(),
            'data' => [
                'files' => $filesFormatted->values(),
            ],
        ];
    }

    /**
     * Kiểm tra request có metadata filter không.
     */
    private function hasMetadataFilters(Request $request): bool
    {
        if (!empty($request->get('metadata_filters'))) {
            return true;
        }

        $keys = [
            'metadata_zohoid',
            'metadata_zohofilename',
            'metadata_zohorecordnumber',
            'metadata_zohoaddedby',
            'metadata_zohoaddedby_id',
            'metadata_zohomodifiedby',
            'metadata_zohomodifiedby_id',
            'metadata_download_link',
            'metadata_json',
            'metadata_author_zohoid',
            'metadata_author_zohoname',
        ];

        foreach ($keys as $key) {
            if (!empty($request->get($key))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Áp dụng metadata filter cho query builder.
     */
    private function applyMetadataFilters($builder, Request $request)
    {
        // JSON filter
        $filtersJson = $request->get('metadata_filters');
        if (!empty($filtersJson)) {
            $filters = json_decode($filtersJson, true);
            // Hỗ trợ cả trường hợp truyền một object (không có []): wrap thành mảng
            if (is_array($filters) && isset($filters['searchField'])) {
                $filters = [$filters];
            }

            if (is_array($filters)) {
                foreach ($filters as $filter) {
                    

                    $index = $filter['searchField'] ?? '';
                    $operator = $filter['operator'] ?? 'contains';
                    $value = $filter['value'] ?? '';

                    if (!in_array($operator, ['isEmpty', 'notEmpty']) && $value === '') continue;

                    $expr = "metadata";
                    foreach (explode('.', $index) as $part) {
                        $expr .= "->'" . str_replace("'", "''", $part) . "'";
                    }
                    $pathParts = explode('.', $index);
                    $expr = "metadata";
                    $lastPart = array_pop($pathParts);
                    foreach ($pathParts as $part) {
                        $expr .= "->'" . str_replace("'", "''", $part) . "'";
                    }
                    $expr .= "->>'" . str_replace("'", "''", $lastPart) . "'";

                    switch ($operator) {
                        case 'is':
                            $builder->whereRaw("$expr = ?", [$value]);
                            break;
                        case 'contains':
                            $builder->whereRaw("LOWER($expr) LIKE LOWER(?)", ['%' . $value . '%']);
                            break;
                        case 'startsWith':
                            $builder->whereRaw("LOWER($expr) LIKE LOWER(?)", [$value . '%']);
                            break;
                        case 'endsWith':
                            $builder->whereRaw("LOWER($expr) LIKE LOWER(?)", ['%' . $value]);
                            break;
                        case 'isEmpty':
                            $builder->where(function ($q) use ($expr) {
                                $q->whereRaw("$expr IS NULL")->orWhereRaw("$expr = ''");
                            });
                            break;
                        case 'notEmpty':
                            $builder->whereRaw("$expr IS NOT NULL AND $expr <> ''");
                            break;
                        default:
                            $builder->whereRaw("LOWER($expr) LIKE LOWER(?)", ['%' . $value . '%']);
                    }
                }
            }
        }
        $map = [
            'metadata_zohoid' => 'zohoid',
            'metadata_zohofilename' => 'zohofilename',
            'metadata_zohorecordnumber' => 'zohorecordnumber',
            'metadata_zohoaddedby' => 'zohoaddedby',
            'metadata_zohoaddedby_id' => 'zohoaddedby_id',
            'metadata_zohomodifiedby' => 'zohomodifiedby',
            'metadata_zohomodifiedby_id' => 'zohomodifiedby_id',
            'metadata_download_link' => 'download_link',
        ];

        foreach ($map as $param => $field) {
            if ($val = $request->get($param)) {
                $builder->whereRaw("metadata->>'$field' = ?", [$val]);
            }
        }

        if ($json = $request->get('metadata_json')) {
            $builder->whereRaw('metadata @> ?::jsonb', [$json]);
        }

        return $builder;
    }
}
