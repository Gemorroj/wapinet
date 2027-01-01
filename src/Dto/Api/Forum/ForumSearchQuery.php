<?php

declare(strict_types=1);

namespace App\Dto\Api\Forum;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ForumSearchQuery
{
    public function __construct(
        #[Assert\Length(max: 255)]
        public ?string $q = null,
        #[Assert\Length(max: 180)]
        public ?string $user = null,
        #[Assert\Positive]
        public ?int $forum = null,
        #[Assert\Choice(choices: ['today', 'week', 'month', 'year'])]
        public ?string $period = null,
        #[Assert\Positive]
        public int $page = 1,
        #[Assert\Range(min: 1, max: 100)]
        public int $perPage = 20,
        #[Assert\Choice(choices: ['relevance', 'newest', 'oldest'])]
        public string $sort = 'relevance',
    ) {
    }
}
