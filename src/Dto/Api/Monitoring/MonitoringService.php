<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringService
{
    public function __construct(
        public string $name,
        public bool $found,
        public ?string $state,
        public bool $started,
    ) {
    }
}
