<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Security\LegacyPunbbPasswordHasher;
use PHPUnit\Framework\TestCase;

final class LegacyPunbbPasswordHasherTest extends TestCase
{
    public function testVerifiesSha1HashesAndRejectsMd5(): void
    {
        $hasher = new LegacyPunbbPasswordHasher();

        static::assertTrue($hasher->verify(\sha1('old-secret'), 'old-secret'));
        static::assertFalse($hasher->verify(\md5('old-secret'), 'old-secret'));
        static::assertTrue($hasher->verify(\strtoupper(\sha1('old-secret')), 'old-secret'));
        static::assertFalse($hasher->verify(\sha1('old-secret'), 'wrong'));
        static::assertFalse($hasher->verify('not-a-hash', 'old-secret'));
    }

    public function testAlwaysNeedsRehash(): void
    {
        $hasher = new LegacyPunbbPasswordHasher();

        static::assertTrue($hasher->needsRehash(\sha1('old-secret')));
    }

    public function testDoesNotCreateLegacyHashes(): void
    {
        $hasher = new LegacyPunbbPasswordHasher();

        $this->expectException(\LogicException::class);

        $hasher->hash('secret');
    }
}
