<?php

declare(strict_types=1);

namespace App\Dto\Api\Notification;

final readonly class NotificationListResponse
{
    /**
     * @param list<NotificationResponse> $items
     */
    public function __construct(
        public array $items,
        public int $total,
        public int $page,
        public int $perPage,
        public int $unread,
    ) {
    }
}
