<?php

declare(strict_types=1);

namespace App\Service\Api\Monitoring;

use App\Dto\Api\Monitoring\MonitoringApparmor;
use App\Dto\Api\Monitoring\MonitoringCpu;
use App\Dto\Api\Monitoring\MonitoringCpuProcessor;
use App\Dto\Api\Monitoring\MonitoringDisk;
use App\Dto\Api\Monitoring\MonitoringDiskDrive;
use App\Dto\Api\Monitoring\MonitoringDiskMount;
use App\Dto\Api\Monitoring\MonitoringGeneral;
use App\Dto\Api\Monitoring\MonitoringMemory;
use App\Dto\Api\Monitoring\MonitoringNetworkInterface;
use App\Dto\Api\Monitoring\MonitoringNetworkStats;
use App\Dto\Api\Monitoring\MonitoringSelinux;
use App\Dto\Api\Monitoring\MonitoringSystemResponse;
use App\Service\Health\Ginfo;
use Ginfo\Info\Network;

final readonly class SystemMonitoringProvider
{
    public function __construct(private Ginfo $ginfo)
    {
    }

    public function collect(): MonitoringSystemResponse
    {
        $ginfo = $this->ginfo->getGinfo();
        $general = $ginfo->getGeneral();
        $selinux = $ginfo->getSelinux();
        $apparmor = $ginfo->getApparmor();
        $cpu = $ginfo->getCpu();
        $memory = $ginfo->getMemory();
        $disk = $ginfo->getDisk();

        return new MonitoringSystemResponse(
            new MonitoringGeneral(
                $general->getDate(),
                $general->getOsName(),
                $general->getKernel(),
                $general->getHostname(),
                $general->getArchitecture(),
                $general->getUptime(),
                $general->getVirtualization(),
                $general->getModel(),
                $general->getLoad(),
            ),
            null !== $selinux ? new MonitoringSelinux(
                $selinux->isEnabled(),
                $selinux->getMode(),
                $selinux->getPolicy(),
            ) : null,
            null !== $apparmor ? new MonitoringApparmor(
                $apparmor->isEnabled(),
                \count($apparmor->getProfiles()),
                \count($apparmor->getProcesses()),
            ) : null,
            null !== $cpu ? new MonitoringCpu(
                $cpu->getPhysical(),
                $cpu->getCores(),
                $cpu->getVirtual(),
                $cpu->isHyperThreading(),
                \array_map(
                    static fn (\Ginfo\Info\Cpu\Processor $processor): MonitoringCpuProcessor => new MonitoringCpuProcessor(
                        $processor->getModel(),
                        $processor->getSpeed(),
                        $processor->getArchitecture(),
                    ),
                    $cpu->getProcessors(),
                ),
            ) : null,
            null !== $memory ? new MonitoringMemory(
                $memory->getTotal(),
                $memory->getUsed(),
                $memory->getFree(),
                $memory->getAvailable(),
                $memory->getShared(),
                $memory->getBuffers(),
                $memory->getCached(),
                $memory->getSwapTotal(),
                $memory->getSwapUsed(),
                $memory->getSwapFree(),
            ) : null,
            \array_map(
                static fn (Network $network): MonitoringNetworkInterface => new MonitoringNetworkInterface(
                    $network->getName(),
                    $network->getType(),
                    $network->getState(),
                    $network->getSpeed(),
                    null !== $network->getStatsReceived() ? new MonitoringNetworkStats(
                        $network->getStatsReceived()->getBytes(),
                        $network->getStatsReceived()->getErrors(),
                        $network->getStatsReceived()->getPackets(),
                    ) : null,
                    null !== $network->getStatsSent() ? new MonitoringNetworkStats(
                        $network->getStatsSent()->getBytes(),
                        $network->getStatsSent()->getErrors(),
                        $network->getStatsSent()->getPackets(),
                    ) : null,
                ),
                $ginfo->getNetwork(),
            ),
            new MonitoringDisk(
                \array_map(
                    static fn (\Ginfo\Info\Disk\Drive $drive): MonitoringDiskDrive => new MonitoringDiskDrive(
                        $drive->getName(),
                        $drive->getDevice(),
                        $drive->getVendor(),
                        $drive->getSize(),
                    ),
                    $disk->getDrives(),
                ),
                \array_map(
                    static fn (\Ginfo\Info\Disk\Mount $mount): MonitoringDiskMount => new MonitoringDiskMount(
                        $mount->getMount(),
                        $mount->getType(),
                        $mount->getSize(),
                        $mount->getUsed(),
                        $mount->getFree(),
                        $mount->getUsedPercent(),
                        $mount->getFreePercent(),
                    ),
                    $disk->getMounts(),
                ),
            ),
        );
    }
}
