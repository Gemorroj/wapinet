<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Dto\Api\Home\HomeResponse;
use App\Repository\FileRepository;
use App\Repository\ForumPostRepository;
use App\Repository\ForumTopicRepository;
use App\Repository\GistRepository;
use App\Repository\GuestbookRepository;
use App\Repository\NewsRepository;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/home', name: 'api_home_')]
#[OA\Tag(name: 'Home')]
final class HomeController extends AbstractController
{
    #[Route('', name: 'show', methods: ['GET'])]
    #[Cache(maxage: 60, public: true)]
    #[OA\Response(
        response: 200,
        description: 'Home page counters',
        content: new Model(type: HomeResponse::class),
    )]
    public function show(
        FileRepository $fileRepository,
        GistRepository $gistRepository,
        GuestbookRepository $guestbookRepository,
        NewsRepository $newsRepository,
        ForumTopicRepository $forumTopicRepository,
        ForumPostRepository $forumPostRepository,
    ): JsonResponse {
        $lastNews = $newsRepository->getLastNews();

        return $this->json(new HomeResponse(
            $fileRepository->countAll(),
            $gistRepository->countUser(),
            $guestbookRepository->countAll(),
            null !== $lastNews?->getCreatedAt() ? \DateTimeImmutable::createFromInterface($lastNews->getCreatedAt()) : null,
            $forumTopicRepository->count([]),
            $forumPostRepository->count([]),
        ));
    }
}
