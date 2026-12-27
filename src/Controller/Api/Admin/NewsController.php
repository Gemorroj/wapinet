<?php

declare(strict_types=1);

namespace App\Controller\Api\Admin;

use App\Dto\Api\News\AdminNewsRequest;
use App\Dto\Api\News\NewsResponse;
use App\Entity\News;
use App\Entity\User;
use App\Service\Api\News\NewsPresenter;
use App\Service\Api\News\NewsService;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin/news', name: 'api_admin_news_')]
#[OA\Tag(name: 'Admin')]
#[IsGranted('ROLE_ADMIN')]
final class NewsController extends AbstractController
{
    #[Route('', name: 'create', methods: ['POST'])]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: new Model(type: AdminNewsRequest::class)),
    )]
    #[OA\Response(
        response: 201,
        description: 'Created news item',
        content: new Model(type: NewsResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Unauthorized')]
    #[OA\Response(response: 403, description: 'Access denied')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function create(
        #[MapRequestPayload]
        AdminNewsRequest $payload,
        #[CurrentUser]
        User $user,
        NewsService $newsService,
        NewsPresenter $presenter,
    ): JsonResponse {
        $news = $newsService->create($payload, $user);

        return $this->json($presenter->news($news), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'update', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: new Model(type: AdminNewsRequest::class)),
    )]
    #[OA\Response(
        response: 200,
        description: 'Updated news item',
        content: new Model(type: NewsResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Unauthorized')]
    #[OA\Response(response: 403, description: 'Access denied')]
    #[OA\Response(response: 404, description: 'News not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function update(
        #[MapEntity(id: 'id', message: 'Новость не найдена.')]
        News $news,
        #[MapRequestPayload]
        AdminNewsRequest $payload,
        NewsService $newsService,
        NewsPresenter $presenter,
    ): JsonResponse {
        return $this->json($presenter->news($newsService->update($news, $payload)));
    }

    #[Route('/{id}', name: 'delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[OA\Response(response: 204, description: 'News item deleted')]
    #[OA\Response(response: 401, description: 'Unauthorized')]
    #[OA\Response(response: 403, description: 'Access denied')]
    #[OA\Response(response: 404, description: 'News not found')]
    public function delete(
        #[MapEntity(id: 'id', message: 'Новость не найдена.')]
        News $news,
        NewsService $newsService,
    ): Response {
        $newsService->delete($news);

        return new Response(null, Response::HTTP_NO_CONTENT);
    }
}
