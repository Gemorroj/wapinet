<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringServicesResponse
{
    /**
     * @param list<MonitoringService> $services
     */
    public function __construct(
        public array $services,
    ) {
    }
}
