<?php

namespace App\Service\Archiver;

use App\Service\ByteSize;
use App\Service\FileSystem\ArchivePath;
use Symfony\Component\HttpFoundation\File\File;

abstract class Archive
{
    public function __construct(protected ArchiveLimits $limits)
    {
    }

    protected function getTmpArchive(string $directory): string
    {
        return $directory.'.tmp';
    }

    protected function validateArchivePath(string $filename): void
    {
        if (null !== ArchivePath::normalize($filename)) {
            return;
        }

        if (ArchivePath::isAbsolute($filename)) {
            throw new ArchiverException('Архив содержит абсолютные пути: '.$filename);
        }

        throw new ArchiverException('Архив содержит недопустимые пути: '.$filename);
    }

    protected function validateFileSize(int $fileSize): void
    {
        if ($fileSize > $this->limits->maxFileSize) {
            throw new ArchiverException('Файл в архиве больше '.ByteSize::format($fileSize).', максимум '.ByteSize::format($this->limits->maxFileSize).'.');
        }
    }

    protected function validateFileCount(int $fileCount): void
    {
        if ($fileCount > $this->limits->maxFiles) {
            throw new ArchiverException('Архив содержит '.$fileCount.' файлов, максимум '.$this->limits->maxFiles.'.');
        }
    }

    protected function validateTotalSize(int $totalSize): void
    {
        if ($totalSize > $this->limits->maxTotalSize) {
            throw new ArchiverException('Распакованный архив больше '.ByteSize::format($totalSize).', максимум '.ByteSize::format($this->limits->maxTotalSize).'.');
        }
    }

    protected function validateArchiveEntry(?string $path, int $size, ArchiveEntryType $type): void
    {
        if (null !== $path) {
            $this->validateArchivePath($path);
        }

        if (ArchiveEntryType::Link === $type) {
            throw new ArchiverException('Архив содержит ссылки: '.($path ?? ''));
        }

        if (ArchiveEntryType::Special === $type) {
            throw new ArchiverException('Архив содержит специальные файлы: '.($path ?? ''));
        }

        $this->validateFileSize($size);
    }

    /**
     * @return \SplFileObject[]
     */
    public function getFiles(string $archiveDirectory): array
    {
        $objects = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($archiveDirectory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        $archive = \basename($archiveDirectory);
        $result = [];
        $tmp = [];
        /** @var \SplFileObject $object */
        foreach ($objects as $name => $object) {
            if ($object->isLink()) {
                continue;
            }

            $object->setInfoClass(ArchiveFileInfo::class);
            /** @var ArchiveFileInfo $info */
            $info = $object->getPathInfo();

            if (false === $object->isDir() && '' === $info->getArchiveName($archive)) {
                $result[] = $object;
            } else {
                $tmp[$name] = $object;
            }
        }

        foreach ($tmp as $name => $object) {
            unset($tmp[$name]);
            $result[] = $object;
        }

        return $result;
    }

    public function extractIfValid(string $directory, File $file): bool
    {
        if (!$this->isValid($file)) {
            return false;
        }

        $this->doExtract($directory, $file);

        return true;
    }

    public function extract(string $directory, File $file): void
    {
        if (!$this->extractIfValid($directory, $file)) {
            throw new ArchiverException('Неподдерживаемый тип архива.');
        }
    }

    abstract public function create(string $directory): File;

    abstract public function isValid(File $file): bool;

    abstract protected function doExtract(string $directory, File $file): void;

    abstract public function extractEntry(File $file, string $entry, string $directory): void;
}
