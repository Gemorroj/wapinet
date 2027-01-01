<?php

declare(strict_types=1);

namespace App\Service\Api\News;

use App\Dto\Api\News\AdminNewsRequest;
use App\Entity\News;
use App\Message\NewsEmailMessage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class NewsService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private MessageBusInterface $messageBus,
    ) {
    }

    public function create(AdminNewsRequest $payload): News
    {
        $news = new News();
        $news->setSubject(\trim($payload->subject));
        $news->setBody($payload->body);

        $this->entityManager->persist($news);
        $this->entityManager->flush();

        $this->messageBus->dispatch(new NewsEmailMessage((int) $news->getId()));

        return $news;
    }

    public function update(News $news, AdminNewsRequest $payload): News
    {
        $news->setSubject(\trim($payload->subject));
        $news->setBody($payload->body);
        $news->setUpdatedAtValue();

        $this->entityManager->persist($news);
        $this->entityManager->flush();

        return $news;
    }

    public function delete(News $news): void
    {
        $this->entityManager->remove($news);
        $this->entityManager->flush();
    }
}
