<?php

declare(strict_types=1);

namespace App\Tests\Attribute;

use App\Attribute\RateLimitByVisitor;
use App\Service\Api\RateLimitKey;
use PHPUnit\Framework\TestCase;

final class RateLimitByVisitorTest extends TestCase
{
    public function testKeyUsesVisitorRequestAttribute(): void
    {
        $attribute = new RateLimitByVisitor('api');
        self::assertTrue($attribute->exposeHeaders);
        self::assertSame('{'.RateLimitKey::VISITOR_ATTRIBUTE.'}', $attribute->key);
    }
}
