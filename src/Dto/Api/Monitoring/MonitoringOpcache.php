<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringOpcache
{
    public function __construct(
        public bool $enabled,
        public ?int $cachedScripts,
        public ?int $usedMemory,
        public ?int $freeMemory,
        public ?int $hits,
        public ?int $misses,
        public ?int $cachedInternedStrings,
        public ?int $internedStringsUsedMemory,
        public ?int $internedStringsFreeMemory,
    ) {
    }
}
