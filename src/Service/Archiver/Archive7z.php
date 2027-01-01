<?php

namespace App\Service\Archiver;

use Archive7z\Archive7z as Base7zArchive;
use Archive7z\Config\Options;
use Archive7z\Exception\ExceptionInterface;
use Archive7z\Model\Entry;
use Archive7z\Model\Info;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\File;

final class Archive7z extends Archive
{
    public function __construct(
        ArchiveLimits $limits,
        #[Autowire('%env(P7Z_PATH)%')]
        private readonly string $binaryPath,
    ) {
        parent::__construct($limits);
    }

    public function create(string $directory): File
    {
        throw new ArchiverException('Создание 7z архивов не поддерживается');
    }

    public function isValid(File $file): bool
    {
        try {
            $archive7z = $this->archive($file);

            if (!$archive7z->isValid()) {
                return false;
            }
        } catch (ExceptionInterface) {
            return false;
        }

        $this->validateArchive($archive7z);

        return true;
    }

    protected function doExtract(string $directory, File $file): void
    {
        $this->archive($file)->extract($directory);
    }

    /**
     * @return list<Entry>
     */
    public function getEntries(File $file, ?int $limit = null, ?string $password = null): array
    {
        return $this->archive($file, $password)->getEntries(null, $limit);
    }

    public function getEntry(File $file, string $path, ?string $password = null): ?Entry
    {
        return $this->archive($file, $password)->getEntry($path);
    }

    public function getInfo(File $file, ?string $password = null): ?Info
    {
        try {
            return $this->archive($file, $password)->getInfo();
        } catch (ExceptionInterface) {
            return null;
        }
    }

    public function extractEntry(File $file, string $entry, string $directory, ?string $password = null): void
    {
        $this->validateArchivePath($entry);
        $archive = $this->archive($file, $password);
        $archiveEntry = $archive->getEntry($entry);

        if (null === $archiveEntry) {
            throw new ArchiverException('Файл не найден в архиве');
        }

        $this->validateArchiveEntry($archiveEntry->getPath() ?? $entry, (int) $archiveEntry->getSize(), $this->entryType($archiveEntry));
        $archive->extractEntry($entry, $directory);
    }

    private function archive(File $file, ?string $password = null): Base7zArchive
    {
        $options = null === $password || '' === $password ? null : new Options(password: $password);

        return new Base7zArchive(
            $file->getPathname(),
            $options,
            '' === $this->binaryPath ? null : $this->binaryPath,
        );
    }

    private function validateArchive(Base7zArchive $archive7z): void
    {
        $entries = $archive7z->getEntries();

        $this->validateFileCount(\count($entries));

        $totalSize = 0;

        foreach ($entries as $entry) {
            $size = (int) $entry->getSize();
            $this->validateArchiveEntry($entry->getPath(), $size, $this->entryType($entry));
            $totalSize += $size;
        }

        $this->validateTotalSize($totalSize);
    }

    private function entryType(Entry $entry): ArchiveEntryType
    {
        return ArchiveEntryType::fromEntry($entry);
    }
}
