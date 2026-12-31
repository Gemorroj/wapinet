<?php

declare(strict_types=1);

namespace App\Tests\Service\FileSystem;

use App\Service\FileSystem\ArchivePath;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ArchivePathTest extends TestCase
{
    #[DataProvider('validPaths')]
    public function testNormalizesValidRelativePaths(string $path, string $expected): void
    {
        static::assertSame($expected, ArchivePath::normalize($path));
        static::assertFalse(ArchivePath::isAbsolute($path));
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function validPaths(): iterable
    {
        yield 'file' => ['file.txt', 'file.txt'];
        yield 'nested' => ['nested/file.txt', 'nested/file.txt'];
        yield 'windows separators' => ['nested\\deep.txt', 'nested/deep.txt'];
        yield 'dots in name' => ['foo..bar', 'foo..bar'];
        yield 'dot' => ['.', '.'];
        yield 'triple dot' => ['...', '...'];
    }

    #[DataProvider('unsafePaths')]
    public function testRejectsUnsafePaths(string $path): void
    {
        static::assertNull(ArchivePath::normalize($path));
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function unsafePaths(): iterable
    {
        yield 'empty' => [''];
        yield 'null byte' => ["file\0.txt"];
        yield 'unix absolute' => ['/etc/passwd'];
        yield 'backslash absolute' => ['\\etc\\passwd'];
        yield 'windows drive' => ['C:\\Windows\\win.ini'];
        yield 'windows drive with slash' => ['c:/Windows/win.ini'];
        yield 'parent' => ['..'];
        yield 'nested parent' => ['nested/..'];
        yield 'traversal' => ['../secret.txt'];
        yield 'traversal windows separators' => ['..\\secret.txt'];
        yield 'nested traversal' => ['nested/../secret.txt'];
    }

    #[DataProvider('absolutePaths')]
    public function testDetectsAbsolutePaths(string $path): void
    {
        static::assertTrue(ArchivePath::isAbsolute($path));
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function absolutePaths(): iterable
    {
        yield 'unix' => ['/etc/passwd'];
        yield 'unix backslash' => ['\\etc\\passwd'];
        yield 'windows drive' => ['C:\\Windows\\win.ini'];
        yield 'windows drive forward slash' => ['c:/Windows/win.ini'];
    }
}
