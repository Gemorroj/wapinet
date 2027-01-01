<?php

declare(strict_types=1);

namespace App\Dto\Api\Guestbook;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class GuestbookListQuery
{
    public function __construct(
        #[Assert\Positive]
        public int $page = 1,
        #[Assert\Positive]
        public ?int $post = null,
    ) {
    }
}
