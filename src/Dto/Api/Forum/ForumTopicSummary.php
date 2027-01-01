<?php

declare(strict_types=1);

namespace App\Dto\Api\Forum;

use App\Dto\Api\User\UserSummary;

final readonly class ForumTopicSummary
{
    public function __construct(
        public int $id,
        public int $forumId,
        public string $forumName,
        public string $subject,
        public ?UserSummary $user,
        public \DateTimeImmutable $createdAt,
        public \DateTimeImmutable $lastPostAt,
        public bool $closed,
        public bool $sticky,
        public int $views,
        public int $replies,
        public ?int $lastPostId,
        public bool $subscribed,
        public bool $hasNew,
    ) {
    }
}
