<?php

declare(strict_types=1);

namespace App\Tests\EventListener;

use App\Entity\User;
use App\EventListener\RequestListener;
use App\Service\UserActivityTracker;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

final class RequestListenerTest extends TestCase
{
    public function testTouchesActivityForMainRequestWithRoute(): void
    {
        $now = new \DateTimeImmutable('2027-01-01 12:00:00');
        $user = new User();
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist')->with($user);
        $entityManager->expects(self::once())->method('flush');
        $tracker = new UserActivityTracker($entityManager, $this->clock($now), 60);

        $listener = new RequestListener($this->tokenStorage($user), $tracker);
        $request = Request::create('/api/me');
        $request->attributes->set('_route', 'api_me');
        $listener($this->event($request, HttpKernelInterface::MAIN_REQUEST));

        self::assertSame($now, $user->getLastActivity());
    }

    public function testIgnoresInternalRoutesAndSubRequests(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');
        $listener = new RequestListener($this->tokenStorage(new User()), $this->tracker($entityManager));

        $internal = Request::create('/api/me');
        $internal->attributes->set('_route', '_wdt');
        $listener($this->event($internal, HttpKernelInterface::MAIN_REQUEST));

        $subRequest = Request::create('/api/me');
        $subRequest->attributes->set('_route', 'api_me');
        $listener($this->event($subRequest, HttpKernelInterface::SUB_REQUEST));
    }

    public function testIgnoresAnonymousRequests(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');
        $listener = new RequestListener($this->tokenStorage(null), $this->tracker($entityManager));
        $request = Request::create('/api/news');
        $request->attributes->set('_route', 'api_news_list');
        $listener($this->event($request, HttpKernelInterface::MAIN_REQUEST));
    }

    private function tracker(EntityManagerInterface $entityManager): UserActivityTracker
    {
        return new UserActivityTracker($entityManager, $this->clock(new \DateTimeImmutable()), 60);
    }

    private function clock(\DateTimeImmutable $now): ClockInterface
    {
        $clock = $this->createStub(ClockInterface::class);
        $clock->method('now')->willReturn($now);

        return $clock;
    }

    private function tokenStorage(?User $user): TokenStorageInterface
    {
        $token = null;

        if (null !== $user) {
            $token = $this->createStub(TokenInterface::class);
            $token->method('getUser')->willReturn($user);
        }

        $storage = $this->createStub(TokenStorageInterface::class);
        $storage->method('getToken')->willReturn($token);

        return $storage;
    }

    private function event(Request $request, int $requestType): RequestEvent
    {
        $kernel = $this->createStub(HttpKernelInterface::class);

        return new RequestEvent($kernel, $request, $requestType);
    }
}
