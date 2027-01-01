<?php

declare(strict_types=1);

namespace App\Dto\Api\Forum;

use App\Dto\Api\User\UserSummary;

final readonly class ForumSearchItem
{
    /**
     * @param list<string> $highlightTerms
     */
    public function __construct(
        public int $postId,
        public int $topicId,
        public string $topicSubject,
        public int $forumId,
        public string $forumName,
        public ?UserSummary $user,
        public \DateTimeImmutable $createdAt,
        public string $snippet,
        public array $highlightTerms,
    ) {
    }
}
