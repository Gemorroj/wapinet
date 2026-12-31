<?php

declare(strict_types=1);

namespace App\Service\FileSystem;

final class ArchivePath
{
    private function __construct()
    {
    }

    /**
     * Normalizes an archive path and returns null when it is absolute, contains
     * a parent directory traversal, a Windows drive prefix or a null byte.
     */
    public static function normalize(string $path): ?string
    {
        $path = \str_replace('\\', '/', $path);

        if (
            '' === $path
            || \str_contains($path, "\0")
            || self::isAbsolute($path)
            || \in_array('..', \explode('/', $path), true)
        ) {
            return null;
        }

        return $path;
    }

    public static function isAbsolute(string $path): bool
    {
        $path = \str_replace('\\', '/', $path);

        return \str_starts_with($path, '/') || 1 === \preg_match('#^[a-zA-Z]:#', $path);
    }
}
