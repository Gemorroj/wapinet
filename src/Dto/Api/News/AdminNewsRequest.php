<?php

declare(strict_types=1);

namespace App\Dto\Api\News;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class AdminNewsRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(min: 1, max: 255)]
        public string $subject = '',
        #[Assert\NotBlank]
        #[Assert\Length(min: 1, max: 60000)]
        public string $body = '',
    ) {
    }
}
