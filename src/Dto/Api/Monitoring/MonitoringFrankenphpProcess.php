<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringFrankenphpProcess
{
    public function __construct(
        public int $pid,
        public bool $master,
        public ?int $uptime,
        public ?float $vmPeak,
        public ?float $vmSize,
    ) {
    }
}
