<?php

declare(strict_types=1);

namespace App\Service\Api\Monitoring;

use App\Dto\Api\Monitoring\MonitoringManticoreResponse;
use App\Service\Search\ManticoreSearchEngine;

final readonly class ManticoreMonitoringProvider
{
    public function __construct(private ManticoreSearchEngine $manticore)
    {
    }

    public function collect(): MonitoringManticoreResponse
    {
        $status = $this->manticore->status();

        return new MonitoringManticoreResponse(
            isset($status['version']) ? (string) $status['version'] : null,
            $this->toInt($status['uptime'] ?? null),
            $this->toInt($status['command_search'] ?? null),
        );
    }

    private function toInt(mixed $value): ?int
    {
        return \is_numeric($value) ? (int) $value : null;
    }
}
