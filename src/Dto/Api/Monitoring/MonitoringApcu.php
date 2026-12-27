<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringApcu
{
    public function __construct(
        public bool $enabled,
        public ?int $cachedVariables,
        public ?int $usedMemory,
        public ?int $freeMemory,
        public ?int $hits,
        public ?int $misses,
    ) {
    }
}
