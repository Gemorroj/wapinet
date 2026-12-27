<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringNetworkInterface
{
    public function __construct(
        public string $name,
        public ?string $type,
        public ?string $state,
        public ?float $speed,
        public ?MonitoringNetworkStats $statsReceived,
        public ?MonitoringNetworkStats $statsSent,
    ) {
    }
}
