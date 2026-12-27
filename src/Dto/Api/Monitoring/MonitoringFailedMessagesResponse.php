<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

final readonly class MonitoringFailedMessagesResponse
{
    /**
     * @param list<MonitoringFailedMessage> $items
     */
    public function __construct(
        public array $items,
    ) {
    }
}
