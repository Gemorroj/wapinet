<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringFrankenphpThread
{
    public function __construct(
        public int $index,
        public string $state,
        public bool $busy,
        public int $requestCount,
        public int $memoryUsage,
        public string $currentMethod,
        public string $currentUri,
    ) {
    }
}
