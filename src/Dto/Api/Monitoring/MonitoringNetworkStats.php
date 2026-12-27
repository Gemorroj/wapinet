<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringNetworkStats
{
    public function __construct(
        public int $bytes,
        public int $errors,
        public int $packets,
    ) {
    }
}
