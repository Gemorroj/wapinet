<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringSelinux
{
    public function __construct(
        public bool $enabled,
        public ?string $mode,
        public ?string $policy,
    ) {
    }
}
