<?php

declare(strict_types=1);

namespace App\Dto\Api\Forum;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ForumPageQuery
{
    public function __construct(
        #[Assert\Positive]
        public int $page = 1,
    ) {
    }
}
