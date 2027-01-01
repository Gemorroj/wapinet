<?php

declare(strict_types=1);

namespace App\Dto\Api\Notification;

use App\Enum\NotificationType;

final readonly class NotificationResponse
{
    public function __construct(
        public int $id,
        public NotificationType $type,
        public string $subject,
        public ?string $url,
        public ?string $actor,
        public \DateTimeImmutable $createdAt,
        public ?\DateTimeImmutable $readAt,
    ) {
    }
}
