<?php

namespace App\Http\Controllers;

use App\Models\Folder;
use App\Models\File;
use App\Models\Tag;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class FolderController extends Controller
{
    /**
     * Display the root folder page.
     */
    public function index(Request $request)
    {
        $search = $request->get('search');
        $viewType = $request->get('view_type', 'grid');
        $tagFilter = $request->get('tag_filter');
        $folderId = Folder::getRootFolderId();

        return $this->showFolder($folderId, $search, $viewType, $tagFilter, $request);
    }

    /**
     * Display a specific folder by ID.
     */
    public function show(Request $request, $id)
    {
        $search = $request->get('search');
        $viewType = $request->get('view_type', 'grid');
        $tagFilter = $request->get('tag_filter');

        return $this->showFolder($id, $search, $viewType, $tagFilter, $request);
    }

    /**
     * Apply metadata filters (zohoid and nested author) and optional exact JSON filter.
     */
    private function applyMetadataFilters($builder, Request $request)
    {
        // Advanced metadata filters: expects JSON array in 'metadata_filters'
        $filtersJson = $request->get('metadata_filters');
        if (!empty($filtersJson)) {
            $filters = json_decode($filtersJson, true);
            if (is_array($filters)) {
                foreach ($filters as $filter) {
                    $enabled = $filter['enabled'] ?? false;
                    if (!$enabled) {
                        continue;
                    }
                    $index = $filter['index'] ?? '';
                    $operator = $filter['operator'] ?? 'contains';
                    $value = $filter['value'] ?? '';
                    if ($operator !== 'isEmpty' && $operator !== 'notEmpty' && $value === '') {
                        continue;
                    }

                    // Build JSON path expression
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
                            // Fallback to contains
                            $builder->whereRaw("LOWER($expr) LIKE LOWER(?)", ['%' . $value . '%']);
                    }
                }
            }
        }

        $zohoId = $request->get('metadata_zohoid');
        $zohofilename = $request->get('metadata_zohofilename');
        $zohorecordnumber = $request->get('metadata_zohorecordnumber');
        $zohoaddedby = $request->get('metadata_zohoaddedby');
        $zohoaddedby_id = $request->get('metadata_zohoaddedby_id');
        $zohomodifiedby = $request->get('metadata_zohomodifiedby');
        $zohomodifiedby_id = $request->get('metadata_zohomodifiedby_id');
        $download_link = $request->get('metadata_download_link');
        $metadataJson = $request->get('metadata_json');

        if (!empty($zohoId)) {
            $builder->whereRaw("metadata->>'zohoid' = ?", [$zohoId]);
        }
        if (!empty($zohofilename)) {
            $builder->whereRaw("metadata->>'zohofilename' = ?", [$zohofilename]);
        }
        if (!empty($zohorecordnumber)) {
            $builder->whereRaw("metadata->>'zohorecordnumber' = ?", [$zohorecordnumber]);
        }
        if (!empty($zohoaddedby)) {
            $builder->whereRaw("metadata->>'zohoaddedby' = ?", [$zohoaddedby]);
        }
        if (!empty($zohoaddedby_id)) {
            $builder->whereRaw("metadata->>'zohoaddedby_id' = ?", [$zohoaddedby_id]);
        }
        if (!empty($zohomodifiedby)) {
            $builder->whereRaw("metadata->>'zohomodifiedby' = ?", [$zohomodifiedby]);
        }
        if (!empty($zohomodifiedby_id)) {
            $builder->whereRaw("metadata->>'zohomodifiedby_id' = ?", [$zohomodifiedby_id]);
        }
        if (!empty($download_link)) {
            $builder->whereRaw("metadata->>'download_link' = ?", [$download_link]);
        }
        if (!empty($metadataJson)) {
            $builder->whereRaw('metadata @> ?::jsonb', [$metadataJson]);
        }

        return $builder;
    }

    /**
     * Determine if the request has any metadata filters (advanced or legacy).
     */
    private function hasMetadataFilters(Request $request): bool
    {
        if (!empty($request->get('metadata_filters'))) {
            return true;
        }

        return !empty($request->get('metadata_zohoid'))
            || !empty($request->get('metadata_zohofilename'))
            || !empty($request->get('metadata_zohorecordnumber'))
            || !empty($request->get('metadata_zohoaddedby'))
            || !empty($request->get('metadata_zohoaddedby_id'))
            || !empty($request->get('metadata_zohomodifiedby'))
            || !empty($request->get('metadata_zohomodifiedby_id'))
            || !empty($request->get('metadata_download_link'));
    }

    /**
     * Common method to display folder contents.
     */
    private function showFolder($folderId, $search = null, $viewType = 'grid', $tagFilter = null, Request $request = null)
    {
        $folder = Folder::find($folderId);
        if (!$folder) {
            abort(404, 'Folder not found');
        }

        // Don't normalize search here - let the model handle both Vietnamese and ASCII search

        $hasMetadataFilters = $request ? $this->hasMetadataFilters($request) : false;
        $hasTagFilter = !empty($tagFilter);
        $isSearchMode = !empty($search) || $hasMetadataFilters;
        $isTagFilterOnly = $hasTagFilter && !$isSearchMode;
        $isRootFolder = $folder->parent_id === null;

        // Get pagination parameters
        $perPage = $request->get('per_page', 15);
        $page = $request->get('page', 1);

        // Get folder IDs for current folder and all descendants (used for tag/search filtering)
        $allFolderIds = $isRootFolder ? null : $folder->getAllDescendantIds();
        $tagIds = $hasTagFilter ? explode(',', $tagFilter) : [];

        // Get subfolders
        // When searching from root folder: search ALL folders globally
        // When tag filter is applied: show folders with matching tags in current folder AND all subfolders
        // When searching in subfolder or metadata filtering, hide folders to focus on files
        if ($isSearchMode && $isRootFolder && !empty($search)) {
            // Search mode at root: search all folders globally
            $subfolders = Folder::searchByName($search)
                ->whereNotNull('parent_id') // Exclude root folder itself
                ->orderBy('created_at', 'desc')
                ->get();
        } elseif ($isSearchMode) {
            // Search mode in subfolder: don't show folders
            $subfolders = collect();
        } elseif ($hasTagFilter) {
            // Tag filter: show folders with matching tags from current folder AND all nested subfolders
            if ($isRootFolder) {
                // At root: search all folders with matching tags
                $subfolders = Folder::whereNotNull('parent_id')
                    ->whereHas('tags', function($q) use ($tagIds) {
                        $q->whereIn('id', $tagIds);
                    })
                    ->orderBy('created_at', 'desc')
                    ->get();
            } else {
                // In subfolder: search within this folder and all descendants
                $subfolders = Folder::whereIn('id', $allFolderIds)
                    ->where('id', '!=', $folder->id) // Exclude current folder itself
                    ->whereHas('tags', function($q) use ($tagIds) {
                        $q->whereIn('id', $tagIds);
                    })
                    ->orderBy('created_at', 'desc')
                    ->get();
            }
        } else {
            // Normal view: show subfolders of current folder
            $subfoldersQuery = $folder->children();
            if ($request) {
                $this->applyMetadataFilters($subfoldersQuery, $request);
            }
            $subfolders = $subfoldersQuery->orderBy('created_at', 'desc')->get();
        }

        // Get files
        // When searching: include files from current folder AND all subfolders
        // When tag filter: include files with matching tags from current folder AND all subfolders
        // Root folder: all files globally
        // Subfolder: files in this folder and all nested subfolders
        if ($isSearchMode && !empty($search)) {
            if ($isRootFolder) {
                // Search mode at root: search all files globally (no folder restriction)
                $filesQuery = File::searchByName($search);
            } else {
                // Search mode in subfolder: search in this folder and all descendants
                $filesQuery = File::searchByName($search, $allFolderIds);
            }
        } elseif ($isSearchMode) {
            // Metadata filter only (no search text): include current folder and subfolders
            if ($isRootFolder) {
                $filesQuery = File::query();
            } else {
                $filesQuery = File::whereIn('folder_id', $allFolderIds);
            }
        } elseif ($hasTagFilter) {
            // Tag filter: include files from current folder AND all subfolders
            if ($isRootFolder) {
                $filesQuery = File::query();
            } else {
                $filesQuery = File::whereIn('folder_id', $allFolderIds);
            }
        } else {
            // Normal view: files in current folder only
            $filesQuery = $folder->files();
        }
        
        if ($hasTagFilter) {
            $filesQuery->whereHas('tags', function($q) use ($tagIds) {
                $q->whereIn('id', $tagIds);
            });
        }
        if ($request) {
            $this->applyMetadataFilters($filesQuery, $request);
        }
        $files = $filesQuery->orderBy('created_at', 'desc')->get();

        if ($isSearchMode) {
            // When searching, combine folders and files into paginated results
            $allItems = collect();
            
            // Add folders first
            foreach ($subfolders as $subfolder) {
                $allItems->push([
                    'type' => 'folder',
                    'data' => $subfolder,
                    'created_at' => $subfolder->created_at
                ]);
            }
            
            // Add files
            foreach ($files as $file) {
                $allItems->push([
                    'type' => 'file',
                    'data' => $file,
                    'created_at' => $file->created_at
                ]);
            }
            
            // Sort combined items by created_at (newest first)
            $allItems = $allItems->sortByDesc('created_at');
            
            $total = $allItems->count();
            $offset = ($page - 1) * $perPage;
            $paginatedItems = $allItems->slice($offset, $perPage);
            
            // Separate back into folders and files
            $paginatedFolders = $paginatedItems->where('type', 'folder')->pluck('data');
            $paginatedFiles = $paginatedItems->where('type', 'file')->pluck('data');
        } else {
            // Normal view: combine and paginate all items
            $allItems = collect();
            
            // Add folders first
            foreach ($subfolders as $subfolder) {
                $allItems->push([
                    'type' => 'folder',
                    'data' => $subfolder,
                    'created_at' => $subfolder->created_at
                ]);
            }
            
            // Add files
            foreach ($files as $file) {
                $allItems->push([
                    'type' => 'file', 
                    'data' => $file,
                    'created_at' => $file->created_at
                ]);
            }
            
            // Sort combined items by created_at (newest first)
            $allItems = $allItems->sortByDesc('created_at');
            
            // Manual pagination
            $total = $allItems->count();
            $offset = ($page - 1) * $perPage;
            $paginatedItems = $allItems->slice($offset, $perPage);
            
            // Separate back into folders and files
            $paginatedFolders = $paginatedItems->where('type', 'folder')->pluck('data');
            $paginatedFiles = $paginatedItems->where('type', 'file')->pluck('data');
        }
        
        // Calculate totals for display
        $totalFoldersCount = $subfolders->count();
        $totalFilesCount = $files->count();

        // Get all available tags (order by usage desc for top tags)
        $availableTags = Tag::orderByDesc('usage_count_total')->orderBy('id')->get();

        // Format response
        $folders = $paginatedFolders->map(function ($folder) {
            return [
                'id' => $folder->id,
                'name' => $folder->name,
                'fileCount' => $folder->total_files ?? 0,
                'path' => $folder->getPath(),
                'created_at' => $folder->created_at,
                'metadata' => $folder->metadata,
                'tags' => $folder->tags->map(function($tag) {
                    return [
                        'id' => $tag->id,
                        'name' => $tag->name,
                        'color_hex' => $tag->color_hex,
                        'color_with_hash' => $tag->color_with_hash,
                    ];
                }),
            ];
        });

        $filesFormatted = $paginatedFiles->map(function ($file) {
            return [
                'id' => $file->id,
                'folder_id' => $file->folder_id,
                'name' => $file->name,
                'size' => $file->getFormattedSize(),
                'mime_type' => $file->mime_type,
                'extension' => $file->getExtension(),
                'is_image' => $file->isImage(),
                'is_active' => $file->is_active,
                'is_document' => $file->isDocument(),
                'created_at' => $file->created_at,
                'metadata' => $file->metadata,
                'storage_uri' => $file->storage_uri,
                // Path of the folder that contains this file (for tooltip in search results)
                'path' => optional($file->folder)->getPath(),
                'path_segments' => optional($file->folder)->getPathSegments(),
                'tags' => $file->tags->map(function($tag) {
                    return [
                        'id' => $tag->id,
                        'name' => $tag->name,
                        'color_hex' => $tag->color_hex,
                        'color_with_hash' => $tag->color_with_hash,
                    ];
                }),
            ];
        });

        return Inertia::render('folder', [
            'current_folder' => [
                'id' => $folder->id,
                'name' => $folder->name,
                'path' => $folder->getPath(),
                'is_root' => $folder->parent_id === null,
                'parent_id' => $folder->parent_id,
            ],
            'folders' => $folders,
            'files' => $filesFormatted,
            'available_tags' => $availableTags->map(function($tag) {
                return [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'description' => $tag->description,
                    'color_hex' => $tag->color_hex,
                    'color_with_hash' => $tag->color_with_hash,
                    'total_usage_count' => $tag->total_usage_count,
                ];
            }),
            'total_folders' => $totalFoldersCount,
            'total_files' => $totalFilesCount,
            'search' => $search,
            'view_type' => $viewType,
            'tag_filter' => $tagFilter,
            'pagination' => [
                'current_page' => $page,
                'last_page' => ceil($total / $perPage),
                'per_page' => $perPage,
                'total' => $total,
                'from' => $total > 0 ? $offset + 1 : 0,
                'to' => min($offset + $perPage, $total),
                'prev_page_url' => $page > 1 ? url()->current() . '?' . http_build_query(array_merge($request->query(), ['page' => $page - 1])) : null,
                'next_page_url' => $page < ceil($total / $perPage) ? url()->current() . '?' . http_build_query(array_merge($request->query(), ['page' => $page + 1])) : null,
            ],
        ]);
    }

    /**
     * Store a newly created folder.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:folders,id',
            'metadata' => 'nullable|array',
        ]);

        $parentId = $request->get('parent_id', Folder::getRootFolderId());
        $name = trim($request->get('name'));
        $nameNormalized = Str::ascii(trim($request->get('name')));

        // Check if name is unique in parent folder
        if (!Folder::isNameUniqueInParent($name, $parentId)) {
            return back()->withErrors(['name' => 'A folder with this name already exists in the parent folder']);
        }

        $folder = Folder::create([
            'name' => $name,
            'name_normalized' => $nameNormalized,
            'parent_id' => $parentId,
            'created_by' => Auth::id(),
            'metadata' => $request->get('metadata', []),
        ]);

        return back()->with('success', 'Folder created successfully');
    }

    /**
     * Update the specified folder.
     */
    public function update(Request $request, $id)
    {
        $folder = Folder::find($id);
        if (!$folder) {
            abort(404, 'Folder not found');
        }

        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'metadata' => 'nullable|array',
        ]);

        // Check if name is unique in parent folder (excluding current folder)
        if ($request->has('name')) {
            $name = trim($request->get('name'));
            if (!Folder::isNameUniqueInParent($name, $folder->parent_id, $folder->id)) {
                return back()->withErrors(['name' => 'A folder with this name already exists in the parent folder']);
            }
            $folder->name = $name;
            $folder->name_normalized = Str::ascii(trim($request->get('name')));
        }

        if ($request->has('metadata')) {
            $folder->metadata = $request->get('metadata');
        }

        $folder->save();

        return back()->with('success', 'Folder updated successfully');
    }

    /**
     * Remove the specified folder.
     */
    public function destroy($id)
    {
        $folder = Folder::find($id);
        if (!$folder) {
            abort(404, 'Folder not found');
        }

        // Prevent deletion of root folder
        if ($folder->parent_id === null && $folder->name === '/') {
            return back()->withErrors(['error' => 'Cannot delete root folder']);
        }

        $folderName = $folder->name;
        $folder->delete();

        return back()->with('success', "Folder '{$folderName}' deleted successfully");
    }

    /**
     * Assign tags to a folder or file.
     */
    public function assignTags(Request $request)
    {
        $request->validate([
            'item_id' => 'required|integer',
            'item_type' => 'required|in:folder,file',
            'tag_ids' => 'present|array', // 'present' allows empty array, 'required' does not
            'tag_ids.*' => 'integer|exists:tags,id',
        ]);

        $itemId = $request->get('item_id');
        $itemType = $request->get('item_type');
        $tagIds = $request->get('tag_ids', []);

        if ($itemType === 'folder') {
            $item = Folder::find($itemId);
        } else {
            $item = File::find($itemId);
        }

        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => 'Item not found',
            ], 404);
        }

        // Sync tags (remove old ones, add new ones)
        $item->tags()->sync($tagIds);

        return response()->json([
            'success' => true,
            'message' => 'Tags updated successfully',
        ]);
    }

    /**
     * Search folders and files.
     */
    public function search(Request $request)
    {
        $query = $request->get('q', '');
        $type = $request->get('type', 'all'); // 'all', 'folders', 'files'
        $folderId = $request->get('folder_id');

        $results = [
            'folders' => collect(),
            'files' => collect(),
        ];

        if ($type === 'all' || $type === 'folders') {
            $foldersQuery = Folder::searchByName($query);
            if ($folderId) {
                $foldersQuery->where('parent_id', $folderId);
            }
            $folders = $foldersQuery->limit(20)->get();

            $results['folders'] = $folders->map(function ($folder) {
                return [
                    'id' => $folder->id,
                    'name' => $folder->name,
                    'fileCount' => $folder->total_files ?? 0,
                    'path' => $folder->getPath(),
                    'created_at' => $folder->created_at,
                ];
            });
        }

        if ($type === 'all' || $type === 'files') {
            $filesQuery = File::searchByName($query);
            if ($folderId) {
                $filesQuery->where('folder_id', $folderId);
            }
            $files = $filesQuery->limit(20)->get();

            $results['files'] = $files->map(function ($file) {
                return [
                    'id' => $file->id,
                    'folder_id' => $file->folder_id,
                    'name' => $file->name,
                    'size' => $file->getFormattedSize(),
                    'mime_type' => $file->mime_type,
                    'extension' => $file->getExtension(),
                    'is_image' => $file->isImage(),
                    'is_document' => $file->isDocument(),
                    'created_at' => $file->created_at,
                    // Path of the folder that contains this file
                    'path' => optional($file->folder)->getPath(),
                ];
            });
        }

        return response()->json([
            'query' => $query,
            'results' => $results,
            'total_folders' => $results['folders']->count(),
            'total_files' => $results['files']->count(),
        ]);
    }

    /**
     * Get file history (all versions of a file).
     */
    public function getFileHistory(Request $request, $id)
    {
        $file = File::find($id);
        if (!$file) {
            abort(404, 'File not found');
        }

        // Get all versions using metadata grouping
        $versions = File::getVersionsByMetadata($id);

        // Format versions for response 
        $formattedVersions = $versions->map(function ($version) {
            return [
                'id' => $version->id,
                'name' => $version->name,
                'size' => $version->getFormattedSize(),
                'mime_type' => $version->mime_type,
                'version_number' => $version->version_number ?? 1,
                'is_active' => $version->is_active ?? false,
                'created_at' => $version->created_at,
                'modifile_time' => $version->modifile_time,
                'storage_uri' => $version->storage_uri,
                'metadata' => $version->metadata,
                'replaces' => $version->replaces,
                'replaced_by' => $version->replaced_by,
            ];
        })->values();
        return response()->json([
            'file' => [
                'id' => $file->id,
                'name' => $file->name,
                'folder_id' => $file->folder_id,
            ],
            'versions' => $formattedVersions,
            'total_versions' => $formattedVersions->count(),
        ]);
    }
}