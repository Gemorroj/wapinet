<?php

declare(strict_types=1);

namespace App\Dto\Api\Online;

final readonly class OnlineCountResponse
{
    public function __construct(
        public int $count,
    ) {
    }
}
