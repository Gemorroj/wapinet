<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringCpuProcessor
{
    public function __construct(
        public string $model,
        public float $speed,
        public ?string $architecture,
    ) {
    }
}
