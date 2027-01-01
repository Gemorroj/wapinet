<?php

declare(strict_types=1);

namespace App\Message;

readonly class RequestMessage
{
    public function __construct(
        public \DateTimeImmutable $dateTime,
        public string $userIdentifier,
    ) {
    }
}
