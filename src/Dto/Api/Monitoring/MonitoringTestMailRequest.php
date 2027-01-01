<?php

declare(strict_types=1);

namespace App\Dto\Api\Monitoring;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class MonitoringTestMailRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Email(mode: 'html5')]
        #[Assert\Length(min: 3, max: 180)]
        public string $email = '',
    ) {
    }
}
