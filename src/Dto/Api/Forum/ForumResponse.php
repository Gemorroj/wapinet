<?php

declare(strict_types=1);

namespace App\Dto\Api\Forum;

final readonly class ForumResponse
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $description,
        public int $position,
        public int $topics,
        public int $posts,
        public ?\DateTimeImmutable $lastPostAt,
    ) {
    }
}
