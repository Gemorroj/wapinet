<?php

declare(strict_types=1);

namespace App\Dto\Api\Notification;

final readonly class NotificationCountResponse
{
    public function __construct(
        public int $unread,
    ) {
    }
}
