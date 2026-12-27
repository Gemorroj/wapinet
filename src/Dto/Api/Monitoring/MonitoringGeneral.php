<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringGeneral
{
    /**
     * @param list<float>|null $load
     */
    public function __construct(
        public \DateTimeImmutable $date,
        public string $osName,
        public string $kernel,
        public string $hostname,
        public string $architecture,
        public ?int $uptime,
        public ?string $virtualization,
        public ?string $model,
        public ?array $load,
    ) {
    }
}
