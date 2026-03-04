<?php

namespace App\Services\FileStorage\Contracts;

interface FileStorageDriverInterface
{
    /**
     * Store a file with the given content.
     *
     * @param string $path The storage path for the file
     * @param string $content The file content
     * @return bool True if storage was successful
     */
    public function put(string $path, string $content): bool;

    /**
     * Get the content of a file.
     *
     * @param string $path The storage path of the file
     * @return string|null The file content or null if not found
     */
    public function get(string $path): ?string;

    /**
     * Delete a file.
     *
     * @param string $path The storage path of the file
     * @return bool True if deletion was successful
     */
    public function delete(string $path): bool;

    /**
     * Check if a file exists.
     *
     * @param string $path The storage path of the file
     * @return bool True if file exists
     */
    public function exists(string $path): bool;

    /**
     * Get the public URL for a file.
     *
     * @param string $path The storage path of the file
     * @return string The public URL
     */
    public function url(string $path): string;

    /**
     * Get the full path to a file.
     *
     * @param string $path The storage path of the file
     * @return string The full path
     */
    public function path(string $path): string;

    /**
     * Get the size of a file in bytes.
     *
     * @param string $path The storage path of the file
     * @return int|null The file size or null if not found
     */
    public function size(string $path): ?int;

    /**
     * Get the driver name.
     *
     * @return string
     */
    public function getDriverName(): string;
}
