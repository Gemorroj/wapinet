<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringFrankenphpResponse
{
    /**
     * @param list<string>                      $listModules
     * @param list<MonitoringFrankenphpProcess> $processes
     * @param list<MonitoringFrankenphpThread>  $threads
     */
    public function __construct(
        public string $version,
        public array $listModules,
        public array $processes,
        public array $threads,
        public int $reservedThreadCount,
    ) {
    }
}
