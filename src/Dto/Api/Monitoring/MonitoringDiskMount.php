<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringDiskMount
{
    public function __construct(
        public string $mount,
        public ?string $type,
        public ?float $size,
        public ?float $used,
        public ?float $free,
        public ?float $usedPercent,
        public ?float $freePercent,
    ) {
    }
}
