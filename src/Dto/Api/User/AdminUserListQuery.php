<?php

declare(strict_types=1);

namespace App\Dto\Api\User;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class AdminUserListQuery
{
    public function __construct(
        #[Assert\Length(max: 255)]
        public ?string $q = null,
        #[Assert\Positive]
        public int $page = 1,
        #[Assert\Range(min: 1, max: 100)]
        public int $perPage = 50,
    ) {
    }
}
