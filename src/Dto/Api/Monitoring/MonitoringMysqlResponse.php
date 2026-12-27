<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringMysqlResponse
{
    public function __construct(
        public string $version,
        public string $sqlMode,
        public int $maxConnections,
        public int $maxUsedConnections,
        public int $uptime,
        public int $innodbBufferPoolSize,
        public int $dataLength,
        public int $indexLength,
    ) {
    }
}
