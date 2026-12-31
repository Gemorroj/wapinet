<?php

declare(strict_types=1);

namespace App\Tests\Twig\Extension;

use App\Service\ByteSize;
use App\Twig\Extension\Size;
use PHPUnit\Framework\TestCase;

final class SizeTest extends TestCase
{
    public function testFilterDelegatesToByteSizeFormatter(): void
    {
        $extension = new Size();

        static::assertSame('', $extension->getSize(null));
        static::assertSame('1.5 kB', $extension->getSize(1536));
        static::assertSame(ByteSize::format(1024 ** 2 * 2.5), $extension->getSize(1024 ** 2 * 2.5));
    }
}
