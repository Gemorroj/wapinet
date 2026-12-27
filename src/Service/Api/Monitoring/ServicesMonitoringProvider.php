<?php

declare(strict_types=1);

namespace App\Service\Api\Monitoring;

use App\Dto\Api\Monitoring\MonitoringService;
use App\Dto\Api\Monitoring\MonitoringServicesResponse;
use App\Service\Health\Ginfo;

final readonly class ServicesMonitoringProvider
{
    private const array MONITORED_UNITS = [
        'frankenphp.service',
        'mysql.service',
        'messenger.service',
        'scheduler.service',
        'multi-user.target',
        'manticore.service',
        'ssh.service',
    ];

    public function __construct(private Ginfo $ginfo)
    {
    }

    public function collect(): MonitoringServicesResponse
    {
        $services = [];

        foreach ($this->ginfo->getGinfo()->getServices() as $service) {
            $services[$service->getName()] = $service;
        }

        return new MonitoringServicesResponse(\array_map(
            static function (string $unit) use ($services): MonitoringService {
                $service = $services[$unit] ?? null;

                return null !== $service
                    ? new MonitoringService($unit, true, $service->getState(), $service->isStarted())
                    : new MonitoringService($unit, false, null, false);
            },
            self::MONITORED_UNITS,
        ));
    }
}
