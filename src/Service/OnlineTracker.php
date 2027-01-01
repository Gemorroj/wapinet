<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use App\Repository\OnlineRepository;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;

final readonly class OnlineTracker
{
    public function __construct(
        private OnlineRepository $onlineRepository,
        private ClockInterface $clock,
    ) {
    }

    public function track(Request $request, string $path): void
    {
        $now = $this->clock->now();

        $this->onlineRepository->cleanup($now->modify('-'.User::LIFETIME));
        $this->onlineRepository->upsert(
            $request->getClientIp() ?? '',
            \mb_substr((string) $request->headers->get('User-Agent', ''), 0, 500, 'UTF-8'),
            $path,
            $now,
        );
    }
}
