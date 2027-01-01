<?php

declare(strict_types=1);

namespace App\Dto\Api\Forum;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ForumTopicModerateRequest
{
    public function __construct(
        public ?bool $closed = null,
        public ?bool $sticky = null,
        #[Assert\Positive]
        public ?int $forumId = null,
    ) {
    }
}
