<?php

declare(strict_types=1);

namespace App\Dto\Api\User;

final readonly class AdminUserListItem
{
    public function __construct(
        public int $id,
        public string $username,
        public string $email,
        public bool $admin,
        public bool $enabled,
        public \DateTimeImmutable $createdAt,
        public ?\DateTimeImmutable $lastActivity,
    ) {
    }
}
