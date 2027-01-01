<?php

declare(strict_types=1);

namespace App\Service\Api\Notification;

use App\Dto\Api\Notification\NotificationResponse;
use App\Entity\Notification;

final readonly class NotificationPresenter
{
    public function notification(Notification $notification): NotificationResponse
    {
        return new NotificationResponse(
            (int) $notification->getId(),
            $notification->getType(),
            $notification->getSubject(),
            $notification->getUrl(),
            $notification->getActor(),
            $notification->getCreatedAt(),
            $notification->getReadAt(),
        );
    }
}
