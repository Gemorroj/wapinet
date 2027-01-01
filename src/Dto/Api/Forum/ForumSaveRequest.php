<?php

declare(strict_types=1);

namespace App\Dto\Api\Forum;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ForumSaveRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(min: 1, max: 200)]
        public string $name = '',
        #[Assert\Length(max: 5000)]
        public ?string $description = null,
        public ?int $position = null,
    ) {
    }
}
