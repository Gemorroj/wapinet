<?php

declare(strict_types=1);

namespace App\Dto\Api\News;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class NewsListQuery
{
    public function __construct(
        #[Assert\Positive]
        public int $page = 1,
    ) {
    }
}
