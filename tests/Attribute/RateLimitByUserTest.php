<?php

declare(strict_types=1);

namespace App\Tests\Attribute;

use App\Attribute\RateLimitByUser;
use App\Service\Api\RateLimitKey;
use PHPUnit\Framework\TestCase;

final class RateLimitByUserTest extends TestCase
{
    public function testKeyUsesCurrentUserRequestAttribute(): void
    {
        $attribute = new RateLimitByUser('api');
        self::assertTrue($attribute->exposeHeaders);
        self::assertSame('{'.RateLimitKey::USER_ATTRIBUTE.'}', $attribute->key);
    }
}
