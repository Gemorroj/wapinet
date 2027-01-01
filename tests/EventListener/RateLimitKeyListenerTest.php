<?php

declare(strict_types=1);

namespace App\Tests\EventListener;

use App\Entity\User;
use App\EventListener\RateLimitKeyListener;
use App\Service\Api\RateLimitKey;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

final class RateLimitKeyListenerTest extends TestCase
{
    public function testAuthenticatedUserSetsBothKeys(): void
    {
        $request = Request::create('/', 'GET', [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);
        $listener = new RateLimitKeyListener($this->tokenStorage($this->user(42)));

        $listener($this->event($request));

        self::assertSame('user:42', $request->attributes->get(RateLimitKey::USER_ATTRIBUTE));
        self::assertSame('user:42', $request->attributes->get(RateLimitKey::VISITOR_ATTRIBUTE));
    }

    public function testAnonymousVisitorGetsIpKeyOnly(): void
    {
        $request = Request::create('/', 'GET', [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);
        $listener = new RateLimitKeyListener($this->tokenStorage(null));

        $listener($this->event($request));

        self::assertNull($request->attributes->get(RateLimitKey::USER_ATTRIBUTE));
        self::assertSame('ip:127.0.0.1', $request->attributes->get(RateLimitKey::VISITOR_ATTRIBUTE));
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

    private function event(Request $request): RequestEvent
    {
        return new RequestEvent($this->createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
    }

    private function user(int $id): User
    {
        $user = $this->createStub(User::class);
        $user->method('getId')->willReturn($id);

        return $user;
    }
}
