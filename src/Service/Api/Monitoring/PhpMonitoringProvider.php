<?php

declare(strict_types=1);

namespace App\Service\Api\Monitoring;

use App\Dto\Api\Monitoring\MonitoringApcu;
use App\Dto\Api\Monitoring\MonitoringOpcache;
use App\Dto\Api\Monitoring\MonitoringPhpResponse;
use App\Service\Health\Ginfo;

final readonly class PhpMonitoringProvider
{
    public function __construct(private Ginfo $ginfo)
    {
    }

    public function collect(): MonitoringPhpResponse
    {
        $php = $this->ginfo->getGinfo()->getPhp();
        $opcache = $php->getOpcache();
        $apcu = $php->getApcu();

        return new MonitoringPhpResponse(
            $php->getVersion(),
            $php->getMemoryLimit(),
            $php->getRealpathCacheSizeUsed(),
            $php->getRealpathCacheSizeAllowed(),
            $php->getExtensions(),
            new MonitoringOpcache(
                $opcache->isEnabled(),
                $opcache->getCachedScripts(),
                $opcache->getUsedMemory(),
                $opcache->getFreeMemory(),
                $opcache->getHits(),
                $opcache->getMisses(),
                $opcache->getCachedInternedStrings(),
                $opcache->getInternedStringsUsedMemory(),
                $opcache->getInternedStringsFreeMemory(),
            ),
            new MonitoringApcu(
                $apcu->isEnabled(),
                $apcu->getCachedVariables(),
                $apcu->getUsedMemory(),
                $apcu->getFreeMemory(),
                $apcu->getHits(),
                $apcu->getMisses(),
            ),
        );
    }
}
