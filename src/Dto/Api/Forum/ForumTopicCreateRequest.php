<?php

declare(strict_types=1);

namespace App\Dto\Api\Forum;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ForumTopicCreateRequest
{
    public function __construct(
        #[Assert\Positive]
        public int $forumId = 0,
        #[Assert\NotBlank]
        #[Assert\Length(min: 1, max: 255)]
        public string $subject = '',
        #[Assert\NotBlank]
        #[Assert\Length(min: 1, max: 60000)]
        public string $message = '',
    ) {
    }
}
