<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringMailerResponse
{
    /**
     * @param list<string> $capabilities
     */
    public function __construct(
        public ?string $scheme,
        public ?string $host,
        public ?int $port,
        public bool $checked,
        public bool $available,
        public ?string $error,
        public ?float $time,
        public ?bool $tls,
        public ?string $banner,
        public array $capabilities,
        public ?bool $authenticated,
    ) {
    }
}
