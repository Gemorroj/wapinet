<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class UserActivityTracker
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ClockInterface $clock,
        #[Autowire('%wapinet_user_last_activity_delay%')]
        private int $lastActivityDelay,
    ) {
    }

    public function touch(User $user): void
    {
        $now = $this->clock->now();
        $lastActivity = $user->getLastActivity();

        if (null !== $lastActivity && $lastActivity >= $now->modify('-'.$this->lastActivityDelay.' seconds')) {
            return;
        }

        $user->setLastActivity($now);
        $this->entityManager->persist($user);
        $this->entityManager->flush();
    }
}
