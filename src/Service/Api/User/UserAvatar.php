<?php

declare(strict_types=1);

namespace App\Service\Api\User;

use App\Entity\User;
use Symfony\Component\Clock\ClockInterface;

final readonly class UserAvatar
{
    public function __construct(private ClockInterface $clock)
    {
    }

    public function url(?User $user, int $size = 80): string
    {
        return '//gravatar.com/avatar/'.\md5($user?->getEmail() ?? '').'?d=mm&s='.$size;
    }

    public function isOnline(?User $user): bool
    {
        return null !== $user && $user->isOnline($this->clock->now());
    }
}
