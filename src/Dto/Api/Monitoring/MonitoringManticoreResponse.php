<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringManticoreResponse
{
    public function __construct(
        public ?string $version,
        public ?int $uptime,
        public ?int $commandSearch,
    ) {
    }
}
