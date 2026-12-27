<?php

declare(strict_types=1);

namespace App\Service\Api\News;

use App\Dto\Api\News\AdminNewsRequest;
use App\Entity\News;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

final readonly class NewsService
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function create(AdminNewsRequest $payload, User $author): News
    {
        $news = new News();
        $news->setSubject(\trim($payload->subject));
        $news->setBody($payload->body);
        $news->setCreatedBy($author);

        $this->entityManager->persist($news);
        $this->entityManager->flush();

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
