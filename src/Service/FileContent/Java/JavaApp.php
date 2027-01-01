<?php

namespace App\Service\FileContent\Java;

use App\Service\Archiver\ArchiverException;
use App\Service\Archiver\ArchiveZip;
use App\Service\FileSystem\ArchivePath;
use App\Service\FileSystem\Storage;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\File as BaseFile;

class JavaApp
{
    public function __construct(
        private readonly ArchiveZip $archiveZip,
        private readonly Filesystem $filesystem,
        private readonly Storage $storage,
        #[Autowire('%kernel.tmp_file_dir%')]
        private readonly string $tmpDir,
    ) {
    }

    /**
     * Existing icon of the archive, without generating anything.
     */
    public function find(string $url): ?string
    {
        $screenshot = $url.'.png';

        return $this->storage->has($screenshot) ? $screenshot : null;
    }

    public function getScreenshot(string $url): ?string
    {
        $screenshot = $url.'.png';

        if ($this->filesystem->exists($this->storage->absolute($screenshot))) {
            return $screenshot;
        }

        $manifestContent = $this->getManifestContent($url);

        if (null !== $manifestContent && $this->findManifestIcon($manifestContent, $url, $screenshot)) {
            return $screenshot;
        }

        return null;
    }

    private function findManifestIcon(string $manifestContent, string $url, string $screenshot): bool
    {
        $issetIcon = false;

        \preg_match('/MIDlet\-Icon:[\s*](.*)/iux', $manifestContent, $arr);
        if (true === isset($arr[1])) {
            $issetIcon = $this->extractManifestIcon($arr[1], $url, $screenshot);
        }

        if (false === $issetIcon) {
            \preg_match('/MIDlet\-1:[\s*](.*)/iux', $manifestContent, $arr);
            if (true === isset($arr[1])) {
                $issetIcon = $this->extractManifestIcon($arr[1], $url, $screenshot);
            }
        }

        return $issetIcon;
    }

    /**
     * @throws ArchiverException
     */
    private function extractManifest(string $url, string $directory): void
    {
        $this->archiveZip->extractEntry(
            new BaseFile($this->storage->absolute($url), false),
            'META-INF/MANIFEST.MF',
            $directory
        );
    }

    private function getManifestContent(string $url): ?string
    {
        $directory = $this->temporaryDirectory();

        try {
            $this->extractManifest($url, $directory);

            $file = new BaseFile($directory.'/META-INF/MANIFEST.MF');
            $content = '';
            $reader = $file->openFile('r');
            while (!$reader->eof()) {
                $content .= $reader->fgets();
            }
        } catch (\Exception $e) {
            $content = null;
        } finally {
            $this->filesystem->remove($directory);
        }

        return $content;
    }

    private function extractManifestIcon(string $content, string $url, string $screenshot): bool
    {
        foreach (\explode(',', $content) as $v) {
            $v = \trim(\trim($v), '/');
            if ('png' === \strtolower(\pathinfo($v, \PATHINFO_EXTENSION))) {
                $entry = ArchivePath::normalize($v);
                if (null === $entry) {
                    continue;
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
                        continue;
                    }

                    $this->filesystem->rename(
                        $source,
                        $this->storage->absolute($screenshot)
                    );

                    return true;
                } catch (\Exception $e) {
                } finally {
                    $this->filesystem->remove($directory);
                }
            }
        }

        return false;
    }

    private function temporaryDirectory(): string
    {
        $directory = $this->tmpDir.'/java_'.\bin2hex(\random_bytes(8));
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
