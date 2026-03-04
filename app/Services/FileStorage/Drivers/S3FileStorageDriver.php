<?php

namespace App\Services\FileStorage\Drivers;

use App\Services\FileStorage\Contracts\FileStorageDriverInterface;
use Aws\S3\S3Client;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class S3FileStorageDriver implements FileStorageDriverInterface
{
    protected string $disk;
    protected string $bucket;

    public function __construct(string $disk = 's3', ?string $bucket = null)
    {
        $this->disk = $disk;
        $this->bucket = $bucket ?? config('filesystems.disks.s3.bucket', '');
    }

    public function put(string $path, string $content): bool
    {
        try {
            $result = Storage::disk($this->disk)->put($path, $content);

            if (!$result) {
                Log::error('S3FileStorageDriver: put() returned false', [
                    'path' => $path,
                    'disk' => $this->disk,
                    'bucket' => $this->bucket,
                ]);
            }

            return $result;
        } catch (\Throwable $e) {
            Log::error('S3FileStorageDriver: Exception during put()', [
                'path' => $path,
                'disk' => $this->disk,
                'bucket' => $this->bucket,
                'error' => $e->getMessage(),
                'exception' => get_class($e),
            ]);
            return false;
        }
    }

    public function get(string $path): ?string
    {
        if (!$this->exists($path)) {
            return null;
        }

        return Storage::disk($this->disk)->get($path);
    }

    public function delete(string $path): bool
    {
        return Storage::disk($this->disk)->delete($path);
    }

    public function exists(string $path): bool
    {
        return Storage::disk($this->disk)->exists($path);
    }

    public function url(string $path): string
    {
        return Storage::disk($this->disk)->url($path);
    }

    public function path(string $path): string
    {
        return $path;
    }

    public function size(string $path): ?int
    {
        if (!$this->exists($path)) {
            return null;
        }

        return Storage::disk($this->disk)->size($path);
    }

    public function getDriverName(): string
    {
        return 's3';
    }

    public function getDisk(): string
    {
        return $this->disk;
    }

    public function getBucket(): string
    {
        return $this->bucket;
    }

    /**
     * Get a temporary URL for private files.
     *
     * @param string $path The storage path of the file
     * @param int $expirationMinutes URL expiration time in minutes
     * @param array $options Additional options (e.g., ResponseContentDisposition, ResponseContentType)
     * @return string The temporary URL
     */
    public function temporaryUrl(string $path, int $expirationMinutes = 60, array $options = []): string
    {
        $expiration = now()->addMinutes($expirationMinutes);
        
        // If no custom options, use Laravel's built-in method (handles prefix automatically)
        if (empty($options)) {
            return Storage::disk($this->disk)->temporaryUrl($path, $expiration);
        }
        
        // For custom headers, use AWS SDK directly
        // Need to add prefix to path since stored_path doesn't include it
        try {
            // Get prefix from config (AWS_PREFIX)
            $prefix = config('filesystems.disks.s3.root', '');
            $fullPath = $prefix ? rtrim($prefix, '/') . '/' . ltrim($path, '/') : $path;
            
            // Create S3Client from config
            $s3Config = config('filesystems.disks.s3', []);
            $s3Client = new S3Client([
                'version' => 'latest',
                'region' => $s3Config['region'] ?? 'us-east-1',
                'credentials' => [
                    'key' => $s3Config['key'] ?? env('AWS_ACCESS_KEY_ID'),
                    'secret' => $s3Config['secret'] ?? env('AWS_SECRET_ACCESS_KEY'),
                ],
                'endpoint' => $s3Config['endpoint'] ?? null,
                'use_path_style_endpoint' => $s3Config['use_path_style_endpoint'] ?? false,
            ]);
            
            $command = $s3Client->getCommand('GetObject', array_merge([
                'Bucket' => $this->bucket,
                'Key' => $fullPath,
            ], $options));
            
            $request = $s3Client->createPresignedRequest($command, $expiration);
            
            return (string) $request->getUri();
        } catch (\Exception $e) {
            Log::warning('S3FileStorageDriver: Failed to generate signed URL with custom options, falling back', [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);
            
            // Fallback to regular temporaryUrl (Laravel handles prefix automatically)
            return Storage::disk($this->disk)->temporaryUrl($path, $expiration);
        }
    }
}
