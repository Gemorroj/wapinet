<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\User;
use App\Service\Api\RateLimitKey;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * Exposes the current user key to #[RateLimit] placeholders before controller attributes are evaluated.
 */
#[AsEventListener(event: RequestEvent::class)]
final readonly class RateLimitKeyListener
{
    public function __construct(
        private TokenStorageInterface $tokenStorage,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $user = $this->tokenStorage->getToken()?->getUser();

        if ($user instanceof User) {
            $key = RateLimitKey::user($user);
            $request->attributes->set(RateLimitKey::USER_ATTRIBUTE, $key);
            $request->attributes->set(RateLimitKey::VISITOR_ATTRIBUTE, $key);

            return;
        }

        $request->attributes->set(RateLimitKey::VISITOR_ATTRIBUTE, RateLimitKey::ip($request));
    }
}
