<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringMessengerResponse
{
    public function __construct(
        public ?int $async,
        public ?int $failed,
    ) {
    }
}
