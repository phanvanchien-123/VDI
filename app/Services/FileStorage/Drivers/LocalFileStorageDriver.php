<?php

namespace App\Services\FileStorage\Drivers;

use App\Services\FileStorage\Contracts\FileStorageDriverInterface;
use Illuminate\Support\Facades\Storage;

class LocalFileStorageDriver implements FileStorageDriverInterface
{
    protected string $disk;

    public function __construct(string $disk = 'public')
    {
        $this->disk = $disk;
    }

    public function put(string $path, string $content): bool
    {
        return Storage::disk($this->disk)->put($path, $content);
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
        return Storage::disk($this->disk)->path($path);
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
        return 'local';
    }

    public function getDisk(): string
    {
        return $this->disk;
    }
}
