<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringDisk
{
    /**
     * @param list<MonitoringDiskDrive> $drives
     * @param list<MonitoringDiskMount> $mounts
     */
    public function __construct(
        public array $drives,
        public array $mounts,
    ) {
    }
}
