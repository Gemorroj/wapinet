<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\ByteSize;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ByteSizeTest extends TestCase
{
    #[DataProvider('sizes')]
    public function testFormatsSize(int|float|null $bytes, string $expected): void
    {
        static::assertSame($expected, ByteSize::format($bytes));
    }

    /**
     * @return iterable<string, array{0: int|float|null, 1: string}>
     */
    public static function sizes(): iterable
    {
        yield 'null' => [null, ''];
        yield 'zero' => [0, '0 B'];
        yield 'one byte' => [1, '1 B'];
        yield 'bytes below kilobyte' => [1023, '1023 B'];
        yield 'one kilobyte' => [1024, '1 kB'];
        yield 'fractional kilobytes' => [1536, '1.5 kB'];
        yield 'one megabyte' => [1024 ** 2, '1 MB'];
        yield 'fractional megabytes' => [1024 ** 2 * 1.5, '1.5 MB'];
        yield 'gigabytes' => [1024 ** 3 * 2.5, '2.5 GB'];
        yield 'terabytes' => [1024 ** 4, '1 TB'];
        yield 'just below megabyte' => [1024 ** 2 - 1, '1 MB'];
        yield 'negative' => [-100, '0 B'];
    }

    public function testSupportsPrecision(): void
    {
        static::assertSame('1.46 kB', ByteSize::format(1500, 2));
        static::assertSame('1.5 kB', ByteSize::format(1536, 2));
        static::assertSame('1 kB', ByteSize::format(1024, 0));
        static::assertSame('10 kB', ByteSize::format(10 * 1024, 0));
        static::assertSame('0 B', ByteSize::format(0, 0));
    }
}
