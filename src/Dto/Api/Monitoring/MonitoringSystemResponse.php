<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringSystemResponse
{
    /**
     * @param list<MonitoringNetworkInterface> $network
     */
    public function __construct(
        public MonitoringGeneral $general,
        public ?MonitoringSelinux $selinux,
        public ?MonitoringApparmor $apparmor,
        public ?MonitoringCpu $cpu,
        public ?MonitoringMemory $memory,
        public array $network,
        public MonitoringDisk $disk,
    ) {
    }
}
