<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringFailedMessage
{
    public function __construct(
        public string $id,
        public string $class,
        public ?\DateTimeImmutable $failedAt,
        public ?string $error,
    ) {
    }
}
