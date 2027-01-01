<?php

declare(strict_types=1);

namespace App\Dto\Api\User;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class AdminUserUpdateRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(min: 3, max: 180)]
        #[Assert\Regex(pattern: '/^[\p{L}\p{N}][\p{L}\p{N}_.-]*$/u', message: 'Username может содержать буквы, цифры, точку, дефис и подчёркивание.')]
        public string $username = '',
        #[Assert\NotBlank]
        #[Assert\Email(mode: 'html5')]
        #[Assert\Length(min: 3, max: 180)]
        public string $email = '',
        #[Assert\When(
            expression: 'value !== null and value !== ""',
            constraints: [new Assert\Length(min: 6, max: 4096)],
        )]
        public ?string $password = null,
        public bool $enabled = true,
        public bool $admin = false,
        #[Assert\Choice(choices: ['m', 'f'])]
        public ?string $sex = null,
        #[Assert\Date]
        public ?string $birthday = null,
        #[Assert\Timezone]
        public ?string $timezone = null,
        #[Assert\Country]
        public ?string $country = null,
        #[Assert\Length(max: 255)]
        #[Assert\Regex(pattern: '/^[a-z0-9_]*$/')]
        public ?string $vk = null,
        #[Assert\Length(max: 5000)]
        public ?string $info = null,
    ) {
    }
}
