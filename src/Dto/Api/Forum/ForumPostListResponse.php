<?php

declare(strict_types=1);

namespace App\Dto\Api\Forum;

final readonly class ForumPostListResponse
{
    /**
     * @param list<ForumPostResponse> $items
     */
    public function __construct(
        public array $items,
        public int $total,
        public int $page,
        public int $perPage,
    ) {
    }
}
