<?php

namespace App\Services\FileStorage;

use App\Services\FileStorage\Contracts\FileStorageDriverInterface;
use App\Services\FileStorage\Drivers\LocalFileStorageDriver;
use App\Services\FileStorage\Drivers\S3FileStorageDriver;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class FileStorageManager
{
    protected array $drivers = [];
    protected string $defaultDriver;

    public function __construct(?string $defaultDriver = null)
    {
        $this->defaultDriver = $defaultDriver ?? config('filesystems.default', 'local');
    }

    /**
     * Get a storage driver instance.
     *
     * @param string|null $driver The driver name (local, s3)
     * @return FileStorageDriverInterface
     * @throws InvalidArgumentException
     */
    public function driver(?string $driver = null): FileStorageDriverInterface
    {
        $driver = $driver ?? $this->defaultDriver;

        if (!isset($this->drivers[$driver])) {
            $this->drivers[$driver] = $this->createDriver($driver);
        }

        return $this->drivers[$driver];
    }

    /**
     * Create a new driver instance.
     *
     * @param string $driver
     * @return FileStorageDriverInterface
     * @throws InvalidArgumentException
     */
    protected function createDriver(string $driver): FileStorageDriverInterface
    {
        return match ($driver) {
            'local' => new LocalFileStorageDriver('local'),
            'public' => new LocalFileStorageDriver('public'),
            's3' => new S3FileStorageDriver(),
            default => throw new InvalidArgumentException("Unsupported storage driver: {$driver}"),
        };
    }

    /**
     * Store a file and return storage information.
     *
     * @param string $filename The original filename
     * @param string $content The file content
     * @param string|null $driver The driver to use
     * @param string|null $prefix Optional path prefix (null = no prefix, uses disk root)
     * @return array Storage information including path, url, checksum, etc.
     */
    public function store(string $filename, string $content, ?string $driver = null, ?string $prefix = null): array
    {
        $storageDriver = $this->driver($driver);
        $storageInfo = $this->generateStoragePath($filename, $prefix);

        Log::info('FileStorageManager: Attempting to store file', [
            'driver' => $storageDriver->getDriverName(),
            'path' => $storageInfo['path'],
            'original_filename' => $filename,
            'size_bytes' => strlen($content),
        ]);

        if (!$storageDriver->put($storageInfo['path'], $content)) {
            Log::error('FileStorageManager: Failed to store file', [
                'driver' => $storageDriver->getDriverName(),
                'path' => $storageInfo['path'],
                'original_filename' => $filename,
            ]);
            throw new \RuntimeException("Failed to store file: {$storageInfo['path']}");
        }

        $result = [
            'path' => $storageInfo['path'],
            'url' => $storageDriver->url($storageInfo['path']),
            'driver' => $storageDriver->getDriverName(),
            'original_filename' => $filename,
            'normalized_filename' => $storageInfo['normalized_filename'],
            'unique_name' => $storageInfo['unique_name'],
            'size_bytes' => strlen($content),
            'checksum' => hash('sha256', $content),
        ];

        Log::info('FileStorageManager: File stored successfully', [
            'driver' => $result['driver'],
            'path' => $result['path'],
            'url' => $result['url'],
            'size_bytes' => $result['size_bytes'],
        ]);

        return $result;
    }

    /**
     * Delete a file from storage.
     *
     * @param string $path The storage path
     * @param string|null $driver The driver to use
     * @return bool
     */
    public function delete(string $path, ?string $driver = null): bool
    {
        return $this->driver($driver)->delete($path);
    }

    /**
     * Check if a file exists.
     *
     * @param string $path The storage path
     * @param string|null $driver The driver to use
     * @return bool
     */
    public function exists(string $path, ?string $driver = null): bool
    {
        return $this->driver($driver)->exists($path);
    }

    /**
     * Get file content.
     *
     * @param string $path The storage path
     * @param string|null $driver The driver to use
     * @return string|null
     */
    public function get(string $path, ?string $driver = null): ?string
    {
        return $this->driver($driver)->get($path);
    }

    /**
     * Get file URL.
     *
     * @param string $path The storage path
     * @param string|null $driver The driver to use
     * @return string
     */
    public function url(string $path, ?string $driver = null): string
    {
        return $this->driver($driver)->url($path);
    }

    /**
     * Get a temporary signed URL for a file.
     *
     * @param string $path The storage path
     * @param int $expirationMinutes URL expiration time in minutes
     * @param string|null $driver The driver to use
     * @param array $options Additional options for signed URL (e.g., response-content-disposition)
     * @return string
     */
    public function temporaryUrl(string $path, int $expirationMinutes = 60, ?string $driver = null, array $options = []): string
    {
        $storageDriver = $this->driver($driver);

        // For S3 driver, use temporaryUrl with options
        if ($storageDriver->getDriverName() === 's3' && method_exists($storageDriver, 'temporaryUrl')) {
            return $storageDriver->temporaryUrl($path, $expirationMinutes, $options);
        }

        // For local driver, return regular URL (no signing needed for local files)
        return $storageDriver->url($path);
    }

    /**
     * Get a temporary signed URL for file preview (inline display).
     *
     * @param string $path The storage path
     * @param string $filename The filename for content-disposition
     * @param string $mimeType The MIME type of the file
     * @param int $expirationMinutes URL expiration time in minutes
     * @param string|null $driver The driver to use
     * @return string
     */
    public function temporaryPreviewUrl(string $path, string $filename, string $mimeType, int $expirationMinutes = 60, ?string $driver = null): string
    {
        $options = [
            'ResponseContentDisposition' => 'inline; filename="' . addslashes($filename) . '"',
            'ResponseContentType' => $mimeType,
        ];

        return $this->temporaryUrl($path, $expirationMinutes, $driver, $options);
    }

    /**
     * Get a temporary signed URL for file download (attachment).
     *
     * @param string $path The storage path
     * @param string $filename The filename for content-disposition
     * @param string $mimeType The MIME type of the file
     * @param int $expirationMinutes URL expiration time in minutes
     * @param string|null $driver The driver to use
     * @return string
     */
    public function temporaryDownloadUrl(string $path, string $filename, string $mimeType, int $expirationMinutes = 60, ?string $driver = null): string
    {
        $options = [
            'ResponseContentDisposition' => 'attachment; filename="' . addslashes($filename) . '"',
            'ResponseContentType' => $mimeType,
        ];

        return $this->temporaryUrl($path, $expirationMinutes, $driver, $options);
    }

    /**
     * Generate a unique storage path for a file.
     *
     * @param string $filename The original filename
     * @param string|null $prefix Path prefix (null = no prefix)
     * @return array
     */
    protected function generateStoragePath(string $filename, ?string $prefix = null): array
    {
        $pathInfo = pathinfo($filename);
        $extension = isset($pathInfo['extension']) ? '.' . $pathInfo['extension'] : '';
        $basename = $pathInfo['filename'] ?? 'file';

        $normalizedBasename = $this->normalizeVietnamese($basename);
        $normalizedBasename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $normalizedBasename);
        $normalizedBasename = preg_replace('/_+/', '_', $normalizedBasename);
        $normalizedBasename = trim($normalizedBasename, '_') ?: 'file';

        $uniqueName = uniqid('zoho_', true) . '_' . $normalizedBasename . $extension;

        // Only add prefix if provided
        $path = $prefix ? $prefix . '/' . $uniqueName : $uniqueName;

        return [
            'path' => $path,
            'unique_name' => $uniqueName,
            'original_filename' => $filename,
            'normalized_filename' => $normalizedBasename . $extension,
        ];
    }

    /**
     * Normalize Vietnamese characters to ASCII.
     *
     * @param string $text
     * @return string
     */
    protected function normalizeVietnamese(string $text): string
    {
        $chars = [
            'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a',
            'ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a','è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e',
            'ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e','ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
            'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o',
            'ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o','ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u',
            'ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u','ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y','đ'=>'d',
            'À'=>'A','Á'=>'A','Ạ'=>'A','Ả'=>'A','Ã'=>'A','Â'=>'A','Ầ'=>'A','Ấ'=>'A','Ậ'=>'A','Ẩ'=>'A','Ẫ'=>'A',
            'Ă'=>'A','Ằ'=>'A','Ắ'=>'A','Ặ'=>'A','Ẳ'=>'A','Ẵ'=>'A','È'=>'E','É'=>'E','Ẹ'=>'E','Ẻ'=>'E','Ẽ'=>'E',
            'Ê'=>'E','Ề'=>'E','Ế'=>'E','Ệ'=>'E','Ể'=>'E','Ễ'=>'E','Ì'=>'I','Í'=>'I','Ị'=>'I','Ỉ'=>'I','Ĩ'=>'I',
            'Ò'=>'O','Ó'=>'O','Ọ'=>'O','Ỏ'=>'O','Õ'=>'O','Ô'=>'O','Ồ'=>'O','Ố'=>'O','Ộ'=>'O','Ổ'=>'O','Ỗ'=>'O',
            'Ơ'=>'O','Ờ'=>'O','Ớ'=>'O','Ợ'=>'O','Ở'=>'O','Ỡ'=>'O','Ù'=>'U','Ú'=>'U','Ụ'=>'U','Ủ'=>'U','Ũ'=>'U',
            'Ư'=>'U','Ừ'=>'U','Ứ'=>'U','Ự'=>'U','Ử'=>'U','Ữ'=>'U','Ỳ'=>'Y','Ý'=>'Y','Ỵ'=>'Y','Ỷ'=>'Y','Ỹ'=>'Y','Đ'=>'D',
        ];
        return str_replace(array_keys($chars), array_values($chars), $text);
    }

    /**
     * Get the default driver name.
     *
     * @return string
     */
    public function getDefaultDriver(): string
    {
        return $this->defaultDriver;
    }

    /**
     * Set the default driver.
     *
     * @param string $driver
     * @return $this
     */
    public function setDefaultDriver(string $driver): self
    {
        $this->defaultDriver = $driver;
        return $this;
    }

    /**
     * Register a custom driver.
     *
     * @param string $name
     * @param FileStorageDriverInterface $driver
     * @return $this
     */
    public function extend(string $name, FileStorageDriverInterface $driver): self
    {
        $this->drivers[$name] = $driver;
        return $this;
    }
}
