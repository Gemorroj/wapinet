<?php

declare(strict_types=1);

namespace App\Service\Notification;

use App\Entity\Notification;
use App\Entity\User;
use App\Enum\NotificationSource;
use App\Enum\NotificationType;
use Doctrine\ORM\EntityManagerInterface;

final readonly class NotificationService
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function notify(
        User $user,
        NotificationType $type,
        string $subject,
        ?string $url = null,
        ?NotificationSource $sourceType = null,
        ?int $sourceId = null,
        ?string $dedupeKey = null,
        ?string $actor = null,
    ): Notification {
        $notification = new Notification($user, $type, $subject, $url, $actor);

        if (null !== $sourceType) {
            $notification->setSource($sourceType, $sourceId);
        }

        if (null !== $dedupeKey) {
            $notification->setDedupeKey($dedupeKey);
        }

        $this->entityManager->persist($notification);

        return $notification;
    }
}
