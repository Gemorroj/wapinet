<?php

namespace App\Service\FileContent\Android;

use App\Service\Archiver\ArchiveZip;
use App\Service\FileSystem\ArchivePath;
use App\Service\FileSystem\Storage;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\File as BaseFile;

class AndroidApp
{
    /**
     * @var list<string>
     */
    private const array FALLBACK_ICON_NAMES = [
        'ic_launcher',
        'ic_launcher_round',
        'ic_app_launcher',
        'ic_app_icon',
        'app_icon',
        'icon',
        'icon32',
        'icon24',
        'icon16',
        'main',
        'logo',
        'icn',
        'ic',
        'i',
        'ic_logo',
        'root',
        'apk',
    ];

    /**
     * @var list<string>
     */
    private const array FALLBACK_ICON_EXTENSIONS = ['png', 'webp', 'jpg', 'jpeg'];

    public function __construct(
        private readonly ArchiveZip $archiveZip,
        private readonly Apk $apk,
        private readonly LoggerInterface $logger,
        private readonly Filesystem $filesystem,
        private readonly Storage $storage,
        #[Autowire('%kernel.tmp_file_dir%')]
        private readonly string $tmpDir,
    ) {
    }

    /**
     * Existing icon of the application, without generating anything.
     */
    public function find(string $url): ?string
    {
        $screenshot = $url.'.png';

        return $this->storage->has($screenshot) ? $screenshot : null;
    }

    public function getScreenshot(string $url): ?string
    {
        $screenshot = $url.'.png';

        if (!$this->filesystem->exists($this->storage->absolute($screenshot))) {
            $issetIcon = $this->findIcon($url, $screenshot);

            if (true !== $issetIcon) {
                $screenshot = null;
            }
        }

        return $screenshot;
    }

    private function findIcon(string $url, string $screenshot): bool
    {
        try {
            $iconEntries = $this->apk->readIconEntries($this->storage->absolute($url));

            if ($this->extractResolvedIcon($iconEntries, $url, $screenshot)) {
                return true;
            }
        } catch (\Exception $e) {
            $this->logger->warning('Не удалось прочитать APK файл.', [$e]);
        }

        return $this->extractFallbackIcon($url, $screenshot);
    }

    private function extractFallbackIcon(string $url, string $screenshot): bool
    {
        try {
            $entries = $this->archiveZip->listEntries(new BaseFile($this->storage->absolute($url), false));
        } catch (\Exception) {
            return false;
        }

        $icons = [];

        foreach ($entries as $entry) {
            $name = \strtolower(\pathinfo($entry, \PATHINFO_FILENAME));
            $extension = \strtolower(\pathinfo($entry, \PATHINFO_EXTENSION));
            $isDrawable = \str_starts_with($entry, 'res/mipmap')
                || \str_starts_with($entry, 'res/drawable')
                || 'res' === \dirname($entry);

            if ($isDrawable
                && \in_array($name, self::FALLBACK_ICON_NAMES, true)
                && \in_array($extension, self::FALLBACK_ICON_EXTENSIONS, true)
            ) {
                $icons[] = $entry;
            }
        }

        \usort(
            $icons,
            static function (string $a, string $b): int {
                $densities = ['xxxhdpi', 'xxhdpi', 'xhdpi', 'hdpi', 'mdpi', 'ldpi'];
                foreach ($densities as $density) {
                    if (\str_contains($a, $density) !== \str_contains($b, $density)) {
                        return \str_contains($a, $density) ? -1 : 1;
                    }
                }

                return 0;
            },
        );

        foreach ($icons as $entry) {
            if ($this->extractIcon($entry, $url, $screenshot)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extracts the icon referenced by the manifest. Modern APKs store it as a
     * resource id that resolves to several bitmaps for different densities, so
     * the largest bitmap is kept as the preview.
     *
     * @param list<string> $iconEntries
     */
    private function extractResolvedIcon(array $iconEntries, string $url, string $screenshot): bool
    {
        $best = null;
        $bestSize = 0;
        $directory = $this->temporaryDirectory();

        try {
            foreach ($iconEntries as $entry) {
                $entry = ArchivePath::normalize($entry);
                if (null === $entry) {
                    continue;
                }

                $extension = \strtolower(\pathinfo($entry, \PATHINFO_EXTENSION));

                // Adaptive icons are XML: only the bitmap layers can be used as a preview.
                if (!\in_array($extension, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                    continue;
                }

                try {
                    $this->archiveZip->extractEntry(
                        new BaseFile($this->storage->absolute($url), false),
                        $entry,
                        $directory
                    );
                } catch (\Exception $e) {
                    continue;
                }

                $tmp = $this->extractedFile($directory, $entry);
                if (null === $tmp) {
                    continue;
                }

                $size = (int) \filesize($tmp);

                if ($size > $bestSize) {
                    if (null !== $best) {
                        @\unlink($best);
                    }

                    $best = $tmp;
                    $bestSize = $size;
                } else {
                    @\unlink($tmp);
                }
            }

            if (null === $best) {
                return false;
            }

            $this->filesystem->rename($best, $this->storage->absolute($screenshot));

            return true;
        } finally {
            $this->filesystem->remove($directory);
        }
    }

    private function extractIcon(string $icon, string $url, string $screenshot): bool
    {
        $entry = ArchivePath::normalize($icon);
        if (null === $entry) {
            return false;
        }

        $directory = $this->temporaryDirectory();

        try {
            $this->archiveZip->extractEntry(
                new BaseFile($this->storage->absolute($url), false),
                $entry,
                $directory
            );
            $source = $this->extractedFile($directory, $entry);
            if (null === $source) {
                return false;
            }

            $this->filesystem->rename(
                $source,
                $this->storage->absolute($screenshot)
            );

            return true;
        } catch (\Exception $e) {
            return false;
        } finally {
            $this->filesystem->remove($directory);
        }
    }

    private function temporaryDirectory(): string
    {
        $directory = $this->tmpDir.'/android_'.\bin2hex(\random_bytes(8));
        $this->filesystem->mkdir($directory);

        return $directory;
    }

    private function extractedFile(string $directory, string $entry): ?string
    {
        $root = \realpath($directory);
        $path = \realpath($directory.'/'.$entry);

        if (false === $root || false === $path || !\is_file($path) || !\str_starts_with($path, $root.\DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $path;
    }
}
