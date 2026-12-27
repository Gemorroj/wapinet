<?php

declare(strict_types=1);

namespace App\Service\Api\Monitoring;

use App\Dto\Api\Monitoring\MonitoringMysqlResponse;
use App\Service\Health\Ginfo;
use Doctrine\ORM\EntityManagerInterface;

final readonly class MysqlMonitoringProvider
{
    public function __construct(
        private Ginfo $ginfo,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function collect(): MonitoringMysqlResponse
    {
        $mysql = $this->ginfo->getGinfo()->getMysql($this->entityManager->getConnection()->getNativeConnection());
        $variables = $mysql->getGlobalVariables();
        $status = $mysql->getGlobalStatus();
        $dataLength = 0;
        $indexLength = 0;

        foreach ($mysql->getDataLength() as $data) {
            $dataLength += $data->getDataLength();
            $indexLength += $data->getIndexLength();
        }

        return new MonitoringMysqlResponse(
            (string) ($variables['version'] ?? ''),
            (string) ($variables['sql_mode'] ?? ''),
            (int) ($variables['max_connections'] ?? 0),
            (int) ($status['Max_used_connections'] ?? 0),
            (int) ($status['Uptime'] ?? 0),
            (int) ($variables['innodb_buffer_pool_size'] ?? 0),
            (int) $dataLength,
            (int) $indexLength,
        );
    }
}
