<?php

declare(strict_types=1);

namespace App\Dto\Api\Notification;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class NotificationQuery
{
    public function __construct(
        #[Assert\Positive]
        public int $page = 1,
        public bool $unread = false,
    ) {
    }
}
