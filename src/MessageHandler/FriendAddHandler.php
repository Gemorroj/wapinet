<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Entity\User;
use App\Enum\NotificationSource;
use App\Enum\NotificationType;
use App\Message\FriendAddMessage;
use App\Repository\UserRepository;
use App\Service\Notification\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
readonly class FriendAddHandler
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $userRepository,
        private NotificationService $notificationService,
    ) {
    }

    public function __invoke(FriendAddMessage $message): void
    {
        /** @var User|null $user */
        $user = $this->userRepository->find($message->userId);
        /** @var User|null $friend */
        $friend = $this->userRepository->find($message->friendId);
        if (!$user || !$friend) {
            return;
        }

        $this->notificationService->notify(
            $friend,
            NotificationType::FriendAdd,
            'Новый друг',
            '/user/profile/'.\rawurlencode($user->getUsername()),
            NotificationSource::User,
            (int) $user->getId(),
            actor: $user->getUsername(),
        );

        $this->entityManager->flush();
    }
}
