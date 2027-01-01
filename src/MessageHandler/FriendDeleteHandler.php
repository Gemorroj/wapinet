<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Entity\User;
use App\Enum\NotificationSource;
use App\Enum\NotificationType;
use App\Message\FriendDeleteMessage;
use App\Repository\UserRepository;
use App\Service\Notification\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
readonly class FriendDeleteHandler
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $userRepository,
        private NotificationService $notificationService,
    ) {
    }

    public function __invoke(FriendDeleteMessage $message): void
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
            NotificationType::FriendDelete,
            'Удаление из друзей',
            '/user/profile/'.\rawurlencode($user->getUsername()),
            NotificationSource::User,
            (int) $user->getId(),
            actor: $user->getUsername(),
        );

        $this->entityManager->flush();
    }
}
