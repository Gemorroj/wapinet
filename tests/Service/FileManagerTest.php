<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\File;
use App\Service\FileManager;
use Liip\ImagineBundle\Imagine\Cache\CacheManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Vich\UploaderBundle\Storage\StorageInterface;
use Vich\UploaderBundle\Templating\Helper\UploaderHelper;

final class FileManagerTest extends TestCase
{
    #[DataProvider('names')]
    public function testSanitizesFileName(string $name, string $fallback, string $expected): void
    {
        static::assertSame($expected, FileManager::sanitizeFileName($name, $fallback));
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2: string}>
     */
    public static function names(): iterable
    {
        yield 'plain' => ['file.txt', 'fallback', 'file.txt'];
        yield 'unix path' => ['dir/sub/file.txt', 'fallback', 'file.txt'];
        yield 'windows path' => ['C:\\Users\\dir\\file.txt', 'fallback', 'file.txt'];
        yield 'only backslash path' => ['..\\..\\file.txt', 'fallback', 'file.txt'];
        yield 'dot' => ['.', 'fallback', 'fallback'];
        yield 'dot dot' => ['..', 'fallback', 'fallback'];
        yield 'empty' => ['', 'fallback', 'fallback'];
        yield 'unicode' => ['файл.txt', 'fallback', 'файл.txt'];
    }

    public function testTruncatesFileNameToMaxLength(): void
    {
        static::assertSame(\str_repeat('я', 255), FileManager::sanitizeFileName(\str_repeat('я', 300)));
        static::assertSame('abcde', FileManager::sanitizeFileName('abcdefgh', maxLength: 5));
    }

    public function testCleanupFileSkipsMissingSourceAndAsset(): void
    {
        $filesystem = $this->createMock(Filesystem::class);
        $filesystem->expects($this->never())->method('remove');
        $cacheManager = $this->createMock(CacheManager::class);
        $cacheManager->expects($this->never())->method('remove');
        $storage = $this->createStub(StorageInterface::class);
        $storage->method('resolveUri')->willReturn(null);

        $manager = new FileManager(
            new UploaderHelper($storage),
            $cacheManager,
            $this->createStub(PasswordHasherFactoryInterface::class),
            $filesystem,
        );

        $manager->cleanupFile(new File());
    }
}
