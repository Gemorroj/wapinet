<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringApparmor
{
    public function __construct(
        public bool $enabled,
        public int $profilesCount,
        public int $processesCount,
    ) {
    }
}
