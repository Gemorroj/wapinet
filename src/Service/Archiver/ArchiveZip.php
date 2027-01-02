<?php

namespace App\Service\Archiver;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\File;

final class ArchiveZip extends Archive
{
    public function __construct(
        ArchiveLimits $limits,
        #[Autowire('%wapinet_archiver_comment%')]
        private readonly string $comment,
    ) {
        parent::__construct($limits);
    }

    public function create(string $directory): File
    {
        $tmpArchive = $this->getTmpArchive($directory);

        $zip = new \ZipArchive();
        $result = $zip->open($tmpArchive, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        if (true !== $result) {
            throw new ArchiverException('Не удалось создать ZIP архив', $result);
        }

        try {
            if (false === $zip->setArchiveComment($this->comment)) {
                throw new ArchiverException('Не удалось добавить комментарий к ZIP архиву');
            }

            $archiveDirectory = \basename($directory);
            $totalSize = 0;

            foreach ($this->getFiles($directory) as $entry) {
                /** @var ArchiveFileInfo $info */
                $info = $entry->getPathInfo();
                $dir = $info->getArchiveName($archiveDirectory);
                $dir = '' !== $dir ? $dir.'/' : '';

                if (true === $entry->isDir()) {
                    if (false === $zip->addEmptyDir($dir.$entry->getFilename())) {
                        throw new ArchiverException('Не удалось добавить директорию в ZIP архив');
                    }
                } else {
                    $size = (int) $entry->getSize();
                    $this->validateFileSize($size);
                    $totalSize += $size;

                    if (false === $zip->addFile($entry->getPathname(), $dir.$entry->getFilename())) {
                        throw new ArchiverException('Не удалось добавить файл в ZIP архив');
                    }
                }
            }

            $this->validateTotalSize($totalSize);

            if (false === $zip->close()) {
                throw new ArchiverException('Не удалось создать ZIP архив');
            }
        } catch (\Throwable $exception) {
            @$zip->close();
            @\unlink($tmpArchive);

            throw $exception;
        }

        return new File($tmpArchive);
    }

    public function isValid(File $file): bool
    {
        $zip = new \ZipArchive();
        $result = $zip->open($file->getPathname(), \ZipArchive::CHECKCONS);
        if (true !== $result) {
            return false;
        }

        try {
            $this->validateZip($zip);
        } catch (\Throwable $exception) {
            @$zip->close();

            throw $exception;
        }

        if (false === $zip->close()) {
            throw new ArchiverException('Не удалось проверить ZIP архив');
        }

        return true;
    }

    protected function doExtract(string $directory, File $file): void
    {
        $zip = new \ZipArchive();
        $result = $zip->open($file->getPathname());
        if (true !== $result) {
            throw new ArchiverException('Не удалось открыть ZIP архив', $result);
        }

        try {
            if (true !== $zip->extractTo($directory)) {
                throw new ArchiverException('Не удалось распаковать ZIP архив');
            }
        } catch (\Throwable $exception) {
            @$zip->close();

            throw $exception;
        }

        if (false === $zip->close()) {
            throw new ArchiverException('Не удалось распаковать ZIP архив');
        }
    }

    public function extractEntry(File $file, string $entry, string $directory): void
    {
        $this->validateArchivePath($entry);

        $zip = new \ZipArchive();
        $result = $zip->open($file->getPathname());
        if (true !== $result) {
            throw new ArchiverException('Не удалось открыть ZIP архив', $result);
        }

        try {
            $this->validateFileCount($zip->numFiles);
            $index = $zip->locateName($entry);

            if (false === $index) {
                throw new ArchiverException('Файл не найден в ZIP архиве');
            }

            $this->validateZipEntry($zip, $index);

            if (true !== $zip->extractTo($directory, $entry)) {
                throw new ArchiverException('Не удалось распаковать ZIP архив');
            }
        } catch (\Throwable $exception) {
            @$zip->close();

            throw $exception;
        }

        if (false === $zip->close()) {
            throw new ArchiverException('Не удалось распаковать ZIP архив');
        }

        $this->validateExtractedFile($directory.\DIRECTORY_SEPARATOR.$entry, $entry);
    }

    /**
     * @return list<string>
     */
    public function listEntries(File $file): array
    {
        $zip = new \ZipArchive();
        $result = $zip->open($file->getPathname());
        if (true !== $result) {
            throw new ArchiverException('Не удалось открыть ZIP архив', $result);
        }

        try {
            $this->validateFileCount($zip->numFiles);
            $entries = [];

            for ($i = 0; $i < $zip->numFiles; ++$i) {
                $name = $zip->getNameIndex($i);
                if (\is_string($name)) {
                    $entries[] = $name;
                }
            }
        } catch (\Throwable $exception) {
            @$zip->close();

            throw $exception;
        }

        if (false === $zip->close()) {
            throw new ArchiverException('Не удалось прочитать ZIP архив');
        }

        return $entries;
    }

    private function validateZip(\ZipArchive $zip): void
    {
        $fileCount = $zip->numFiles;
        $this->validateFileCount($fileCount);

        $totalSize = 0;

        for ($i = 0; $i < $fileCount; ++$i) {
            $totalSize += $this->validateZipEntry($zip, $i);
        }

        $this->validateTotalSize($totalSize);
    }

    private function validateZipEntry(\ZipArchive $zip, int $index): int
    {
        $filename = $zip->getNameIndex($index);

        if (!\is_string($filename)) {
            throw new ArchiverException('Не удалось прочитать имя файла в ZIP архиве');
        }

        $stat = $zip->statIndex($index);
        $size = false !== $stat ? (int) $stat['size'] : 0;

        $this->validateArchiveEntry($filename, $size, $this->entryType($zip, $index));

        return $size;
    }

    private function entryType(\ZipArchive $zip, int $index): ArchiveEntryType
    {
        $opsys = 0;
        $attributes = 0;

        if (!$zip->getExternalAttributesIndex($index, $opsys, $attributes) || \ZipArchive::OPSYS_UNIX !== $opsys) {
            return ArchiveEntryType::File;
        }

        return match (($attributes >> 16) & 0xF000) {
            0x8000 => ArchiveEntryType::File,
            0x4000 => ArchiveEntryType::Directory,
            0xA000 => ArchiveEntryType::Link,
            0 => ArchiveEntryType::File,
            default => ArchiveEntryType::Special,
        };
    }

    private function validateExtractedFile(string $path, string $entry): void
    {
        if (\is_link($path)) {
            @\unlink($path);

            throw new ArchiverException('Архив содержит ссылки: '.$entry);
        }

        if (!\is_file($path)) {
            return;
        }

        $size = \filesize($path);

        if (false !== $size && $size > $this->limits->maxFileSize) {
            @\unlink($path);
            $this->validateFileSize((int) $size);
        }
    }
}
