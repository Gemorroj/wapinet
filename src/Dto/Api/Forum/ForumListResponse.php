<?php

declare(strict_types=1);

namespace App\Dto\Api\Forum;

final readonly class ForumListResponse
{
    /**
     * @param list<ForumResponse> $items
     */
    public function __construct(public array $items)
    {
    }
}
