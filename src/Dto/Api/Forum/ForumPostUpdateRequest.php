<?php

declare(strict_types=1);

namespace App\Dto\Api\Forum;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ForumPostUpdateRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(min: 1, max: 60000)]
        public string $message = '',
    ) {
    }
}
