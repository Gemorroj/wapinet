<?php

declare(strict_types=1);

namespace App\Service\Api\Monitoring;

use App\Dto\Api\Monitoring\MonitoringFrankenphpProcess;
use App\Dto\Api\Monitoring\MonitoringFrankenphpResponse;
use App\Dto\Api\Monitoring\MonitoringFrankenphpThread;
use App\Service\Health\Ginfo;
use Ginfo\Info\WebServer\FrankenphpProcess;
use Ginfo\Info\WebServer\FrankenphpThread;

final readonly class FrankenphpMonitoringProvider
{
    public function __construct(private Ginfo $ginfo)
    {
    }

    public function collect(): ?MonitoringFrankenphpResponse
    {
        $frankenphp = $this->ginfo->getGinfo()->getFrankenphp();

        if (null === $frankenphp) {
            return null;
        }

        return new MonitoringFrankenphpResponse(
            $frankenphp->getVersion(),
            $frankenphp->getListModules(),
            \array_map(
                static fn (FrankenphpProcess $process): MonitoringFrankenphpProcess => new MonitoringFrankenphpProcess(
                    $process->getPid(),
                    $process->isMaster(),
                    $process->getUptime(),
                    $process->getVmPeak(),
                    $process->getVmSize(),
                ),
                $frankenphp->getProcesses(),
            ),
            \array_map(
                static fn (FrankenphpThread $thread): MonitoringFrankenphpThread => new MonitoringFrankenphpThread(
                    $thread->getIndex(),
                    $thread->getState(),
                    $thread->isBusy(),
                    $thread->getRequestCount(),
                    $thread->getMemoryUsage(),
                    $thread->getCurrentMethod(),
                    $thread->getCurrentUri(),
                ),
                $frankenphp->getThreads(),
            ),
            $frankenphp->getReservedThreadCount(),
        );
    }
}
