<?php

declare(strict_types=1);

namespace App\Dto\Api\Forum;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ForumReorderRequest
{
    /**
     * @param list<int> $ids
     */
    public function __construct(
        #[Assert\Count(min: 1)]
        #[Assert\All([
            new Assert\Positive(),
        ])]
        public array $ids = [],
    ) {
    }
}
