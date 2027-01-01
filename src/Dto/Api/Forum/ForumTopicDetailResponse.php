<?php

declare(strict_types=1);

namespace App\Dto\Api\Forum;

final readonly class ForumTopicDetailResponse
{
    public function __construct(
        public ForumTopicSummary $topic,
        public ForumPostListResponse $posts,
    ) {
    }
}
