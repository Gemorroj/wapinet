<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\User;
use App\Service\UserActivityTracker;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\ClockInterface;

final class UserActivityTrackerTest extends TestCase
{
    public function testUpdatesStaleActivity(): void
    {
        $now = new \DateTimeImmutable('2027-01-01 12:00:00');
        $user = new User();
        $user->setLastActivity($now->modify('-2 minutes'));
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist')->with($user);
        $entityManager->expects(self::once())->method('flush');

        $tracker = new UserActivityTracker($entityManager, $this->clock($now), 60);
        $tracker->touch($user);

        self::assertSame($now, $user->getLastActivity());
    }

    public function testUpdatesMissingActivity(): void
    {
        $now = new \DateTimeImmutable('2027-01-01 12:00:00');
        $user = new User();
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist')->with($user);
        $entityManager->expects(self::once())->method('flush');

        $tracker = new UserActivityTracker($entityManager, $this->clock($now), 60);
        $tracker->touch($user);

        self::assertSame($now, $user->getLastActivity());
    }

    public function testSkipsFreshActivity(): void
    {
        $now = new \DateTimeImmutable('2027-01-01 12:00:00');
        $lastActivity = $now->modify('-30 seconds');
        $user = new User();
        $user->setLastActivity($lastActivity);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');

        $tracker = new UserActivityTracker($entityManager, $this->clock($now), 60);
        $tracker->touch($user);

        self::assertSame($lastActivity, $user->getLastActivity());
    }

    private function clock(\DateTimeImmutable $now): ClockInterface
    {
        $clock = $this->createStub(ClockInterface::class);
        $clock->method('now')->willReturn($now);

        return $clock;
    }
}
