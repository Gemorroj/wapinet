<?php

declare(strict_types=1);

namespace App\Dto\Api\Online;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class OnlineVisitRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        #[Assert\Regex(pattern: '#^/[^\x00-\x1F\x7F]*\z#u')]
        public string $path,
    ) {
    }
}
