<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\User;
use App\Service\UserActivityTracker;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

#[AsEventListener(event: RequestEvent::class)]
final readonly class RequestListener
{
    public function __construct(
        private TokenStorageInterface $tokenStorage,
        private UserActivityTracker $activityTracker,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $routeName = (string) $request->attributes->get('_route', '');

        if (\str_starts_with($routeName, '_')) {
            return;
        }

        $user = $this->tokenStorage->getToken()?->getUser();

        if (!$user instanceof User) {
            return;
        }

        $this->activityTracker->touch($user);
    }
}
