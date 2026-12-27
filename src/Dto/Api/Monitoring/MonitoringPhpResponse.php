<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringPhpResponse
{
    /**
     * @param list<string> $extensions
     */
    public function __construct(
        public string $version,
        public int $memoryLimit,
        public float $realpathCacheSizeUsed,
        public ?float $realpathCacheSizeAllowed,
        public array $extensions,
        public MonitoringOpcache $opcache,
        public MonitoringApcu $apcu,
    ) {
    }
}
