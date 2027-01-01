<?php

declare(strict_types=1);

namespace App\Tests\Service\Archiver;

use App\Service\Archiver\Archive7z;
use App\Service\Archiver\ArchiveLimits;
use App\Service\Archiver\ArchiverException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\File;

final class Archive7zTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = \sys_get_temp_dir().'/wapinet_7z_'.\bin2hex(\random_bytes(4));
        \mkdir($this->root);
    }

    protected function tearDown(): void
    {
        foreach (\glob($this->root.'/*') ?: [] as $path) {
            @\unlink($path);
        }

        @\rmdir($this->root);
    }

    public function testRejectsSymbolicLinkEntry(): void
    {
        $binary = $this->binary();
        if (null === $binary) {
            self::markTestSkipped('7-Zip binary is unavailable.');
        }

        $tar = $this->root.'/links.tar';
        \file_put_contents($tar, $this->tarSymlink('link.txt', '../../etc/passwd').\str_repeat("\0", 1024));
        $archive = new Archive7z(new ArchiveLimits(), $binary);

        $this->expectException(ArchiverException::class);
        $this->expectExceptionMessage('ссылки');

        $archive->isValid(new File($tar));
    }

    private function binary(): ?string
    {
        $candidates = [
            $_ENV['P7Z_PATH'] ?? null,
            $_SERVER['P7Z_PATH'] ?? null,
            \getenv('P7Z_PATH') ?: null,
            '/usr/local/bin/7zz',
            '/opt/7z2607-linux-x64/7zz',
        ];

        foreach ($candidates as $candidate) {
            if (\is_string($candidate) && '' !== $candidate && \is_executable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function tarSymlink(string $name, string $target): string
    {
        $header = \str_pad($name, 100, "\0");
        $header .= \str_pad("0120777\0", 8, "\0");
        $header .= \str_pad("0000000\0", 8, "\0");
        $header .= \str_pad("0000000\0", 8, "\0");
        $header .= \str_pad("00000000000\0", 12, "\0");
        $header .= \str_pad(\decoct(\time()), 12, "\0");
        $header .= \str_pad('        ', 8, ' ');
        $header .= '2';
        $header .= \str_pad($target, 100, "\0");
        $header .= \str_pad("ustar\0", 6, "\0");
        $header .= \str_pad('00', 2, "\0");
        $header = \str_pad($header, 512, "\0");

        $checksum = 0;
        for ($i = 0; $i < 512; ++$i) {
            $checksum += \ord($header[$i]);
        }

        return \substr_replace($header, \str_pad(\decoct($checksum), 6, '0', \STR_PAD_LEFT)."\0 ", 148, 8);
    }
}
