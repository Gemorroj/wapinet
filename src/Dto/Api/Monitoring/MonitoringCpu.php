<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringCpu
{
    /**
     * @param list<MonitoringCpuProcessor> $processors
     */
    public function __construct(
        public int $physical,
        public int $cores,
        public int $virtual,
        public bool $hyperThreading,
        public array $processors,
    ) {
    }
}
