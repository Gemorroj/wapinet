<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Entity\File;
use App\Enum\NotificationSource;
use App\Enum\NotificationType;
use App\Message\FileAddMessage;
use App\Repository\FileRepository;
use App\Repository\UserFriendRepository;
use App\Service\Notification\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
readonly class FileAddHandler
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private FileRepository $fileRepository,
        private UserFriendRepository $friendRepository,
        private NotificationService $notificationService,
    ) {
    }

    public function __invoke(FileAddMessage $message): void
    {
        /** @var File|null $file */
        $file = $this->fileRepository->find($message->fileId);
        if (!$file || !$file->getUser() || $file->isHidden() || null !== $file->getPassword()) {
            return;
        }

        $actor = $file->getUser();

        foreach ($this->friendRepository->getFriendedUsers($actor) as $friend) {
            $this->notificationService->notify(
                $friend,
                NotificationType::FriendFileAdd,
                'Файл: '.$file->getOriginalFileName(),
                '/files/'.(int) $file->getId(),
                NotificationSource::File,
                (int) $file->getId(),
                actor: $actor->getUsername(),
            );
        }

        $this->entityManager->flush();
    }
}
