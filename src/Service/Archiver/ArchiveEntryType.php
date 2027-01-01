<?php

declare(strict_types=1);

namespace App\Service\Archiver;

use Archive7z\Model\Entry;

enum ArchiveEntryType
{
    case File;
    case Directory;
    case Link;
    case Special;

    public static function fromEntry(Entry $entry): self
    {
        if ($entry->isSymbolicLink() || $entry->isHardLink()) {
            return self::Link;
        }

        $unixMode = $entry->getUnixMode();

        if (null === $unixMode) {
            return $entry->isDirectory() ? self::Directory : self::File;
        }

        return match ($unixMode[0]) {
            '-' => self::File,
            'd' => self::Directory,
            default => self::Special,
        };
    }
}
