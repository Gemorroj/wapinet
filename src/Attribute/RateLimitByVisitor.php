<?php

declare(strict_types=1);

namespace App\Attribute;

use App\Service\Api\RateLimitKey;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpKernel\Attribute\RateLimit;

/**
 * Лимит по пользователю для авторизованных запросов и по IP для гостей.
 */
#[\Attribute(\Attribute::IS_REPEATABLE | \Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD | \Attribute::TARGET_FUNCTION)]
final class RateLimitByVisitor extends RateLimit
{
    public function __construct(
        string $limiter,
        int $tokens = 1,
        array|string $methods = [],
        bool $exposeHeaders = true,
        bool|Expression|\Closure $if = true,
    ) {
        parent::__construct(
            $limiter,
            key: '{'.RateLimitKey::VISITOR_ATTRIBUTE.'}',
            tokens: $tokens,
            methods: $methods,
            exposeHeaders: $exposeHeaders,
            if: $if,
        );
    }
}
