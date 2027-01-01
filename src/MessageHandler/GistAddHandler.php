<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Entity\Gist;
use App\Enum\NotificationSource;
use App\Enum\NotificationType;
use App\Message\GistAddMessage;
use App\Repository\GistRepository;
use App\Repository\UserFriendRepository;
use App\Service\Notification\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
readonly class GistAddHandler
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private GistRepository $gistRepository,
        private UserFriendRepository $friendRepository,
        private NotificationService $notificationService,
    ) {
    }

    public function __invoke(GistAddMessage $message): void
    {
        /** @var Gist|null $gist */
        $gist = $this->gistRepository->find($message->gistId);
        if (!$gist) {
            return;
        }

        $actor = $gist->getUser();

        foreach ($this->friendRepository->getFriendedUsers($actor) as $friend) {
            $this->notificationService->notify(
                $friend,
                NotificationType::FriendGistAdd,
                'Запись в блоге: «'.$gist->getSubject().'»',
                '/gist/view/'.(int) $gist->getId(),
                NotificationSource::Gist,
                (int) $gist->getId(),
                actor: $actor->getUsername(),
            );
        }

        $this->entityManager->flush();
    }
}
