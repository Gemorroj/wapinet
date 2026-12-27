<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringMemory
{
    public function __construct(
        public float $total,
        public float $used,
        public float $free,
        public float $available,
        public float $shared,
        public float $buffers,
        public float $cached,
        public float $swapTotal,
        public float $swapUsed,
        public float $swapFree,
    ) {
    }
}
