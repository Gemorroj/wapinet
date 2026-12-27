<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringDiskDrive
{
    public function __construct(
        public string $name,
        public string $device,
        public ?string $vendor,
        public float $size,
    ) {
    }
}
