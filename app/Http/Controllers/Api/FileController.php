<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\File;
use App\Services\FileStorage\FileStorageManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileController extends Controller
{
    protected FileStorageManager $fileStorageManager;

    public function __construct(FileStorageManager $fileStorageManager)
    {
        $this->fileStorageManager = $fileStorageManager;
    }

    /**
     * Generate a signed URL for file download.
     *
     * GET /api/files/{id}/signed-url
     */
    public function signedUrl(Request $request, int $id): JsonResponse
    {
        $file = File::find($id);

        if (!$file) {
            return response()->json([
                'success' => false,
                'message' => 'File not found',
            ], 404);
        }

        // Get the stored path from metadata
        $storedPath = $file->metadata['stored_path'] ?? null;
        $storageDriver = $file->metadata['storage_driver'] ?? config('filesystems.default');

        if (!$storedPath) {
            // Fallback to storage_uri if stored_path not in metadata
            return response()->json([
                'success' => true,
                'url' => $file->storage_uri,
                'filename' => $file->name,
                'expires_at' => null,
            ]);
        }

        // Generate expiration time (default 60 minutes)
        $expirationMinutes = (int) $request->get('expiration', 60);
        $expirationMinutes = min(max($expirationMinutes, 5), 1440); // Between 5 minutes and 24 hours

        try {
            $signedUrl = $this->fileStorageManager->temporaryUrl(
                $storedPath,
                $expirationMinutes,
                $storageDriver
            );

            return response()->json([
                'success' => true,
                'url' => $signedUrl,
                'filename' => $file->name,
                'expires_at' => now()->addMinutes($expirationMinutes)->toIso8601String(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate signed URL',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Download file (proxy through server to avoid CORS).
     *
     * GET /api/files/{id}/download
     */
    public function download(int $id): StreamedResponse|JsonResponse
    {
        $file = File::find($id);

        if (!$file) {
            return response()->json([
                'success' => false,
                'message' => 'File not found',
            ], 404);
        }

        $storedPath = $file->metadata['stored_path'] ?? null;
        $storageDriver = $file->metadata['storage_driver'] ?? config('filesystems.default');

        if (!$storedPath) {
            return response()->json([
                'success' => false,
                'message' => 'File path not found',
            ], 404);
        }

        try {
            $content = $this->fileStorageManager->get($storedPath, $storageDriver);

            if ($content === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'File content not found',
                ], 404);
            }

            $filename = $file->name;
            $mimeType = $file->mime_type ?? 'application/octet-stream';

            return response()->streamDownload(function () use ($content) {
                echo $content;
            }, $filename, [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to download file',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get file details.
     *
     * GET /api/files/{id}
     */
    public function show(int $id): JsonResponse
    {
        $file = File::with('folder', 'tags')->find($id);

        if (!$file) {
            return response()->json([
                'success' => false,
                'message' => 'File not found',
            ], 404);
        }

        // Get the stored path from metadata
        $storedPath = $file->metadata['stored_path'] ?? null;
        $storageDriver = $file->metadata['storage_driver'] ?? config('filesystems.default');
        $mimeType = $file->mime_type ?? 'application/octet-stream';
        
        // Default expiration time: 60 minutes
        $expirationMinutes = 60;
        $expiresAt = now()->addMinutes($expirationMinutes)->toIso8601String();

        // Generate preview and download URLs
        $previewUrl = null;
        $downloadUrl = null;
        $storageUri = $file->storage_uri;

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
                \Log::warning('Failed to generate signed URLs for file', [
                    'file_id' => $file->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $file->id,
                'name' => $file->name,
                'folder_id' => $file->folder_id,
                'mime_type' => $mimeType,
                'size' => $file->getFormattedSize(),
                'size_bytes' => $file->size_bytes,
                'is_active' => $file->is_active,
                'is_image' => $file->isImage(),
                'is_document' => $file->isDocument(),
                'created_at' => $file->created_at,
                'updated_at' => $file->updated_at,
                'storage_uri' => $storageUri,
                'preview_url' => $previewUrl ?? $storageUri,
                'download_url' => $downloadUrl ?? $storageUri,
                'urls_expire_at' => $previewUrl ? $expiresAt : null,
                'folder' => $file->folder ? [
                    'id' => $file->folder->id,
                    'name' => $file->folder->name,
                    'path' => $file->folder->getPath(),
                ] : null,
                'tags' => $file->tags->map(fn($tag) => [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'color' => $tag->color_with_hash,
                ]),
            ],
        ]);
    }
}
