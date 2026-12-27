<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringTestMailResponse
{
    public function __construct(
        public string $email,
    ) {
    }
}
