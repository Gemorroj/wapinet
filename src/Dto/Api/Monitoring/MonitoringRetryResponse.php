<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringRetryResponse
{
    public function __construct(
        public int $retried,
        public int $failed,
    ) {
    }
}
