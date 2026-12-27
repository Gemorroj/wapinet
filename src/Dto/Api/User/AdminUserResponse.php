<?php

declare(strict_types=1);

namespace App\Dto\Api\User;

final readonly class AdminUserResponse
{
    public function __construct(
        public int $id,
        public string $username,
        public string $email,
        public bool $admin,
        public bool $enabled,
        public ?string $sex,
        public ?string $birthday,
        public ?string $info,
        public ?string $timezone,
        public ?string $country,
        public ?string $vk,
        public \DateTimeImmutable $createdAt,
        public ?\DateTimeImmutable $updatedAt,
        public ?\DateTimeImmutable $lastActivity,
    ) {
    }
}
