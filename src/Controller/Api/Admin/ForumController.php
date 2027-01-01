<?php

declare(strict_types=1);

namespace App\Controller\Api\Admin;

use App\Dto\Api\Forum\ForumReorderRequest;
use App\Dto\Api\Forum\ForumResponse;
use App\Dto\Api\Forum\ForumSaveRequest;
use App\Dto\Api\Forum\ForumTopicModerateRequest;
use App\Dto\Api\Forum\ForumTopicSummary;
use App\Entity\Forum;
use App\Entity\ForumTopic;
use App\Entity\User;
use App\Repository\ForumPostRepository;
use App\Repository\ForumRepository;
use App\Repository\ForumSubscriptionRepository;
use App\Repository\NotificationRepository;
use App\Service\Api\Forum\ForumPresenter;
use App\Service\Api\Forum\ForumService;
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

#[Route('/api/admin/forum', name: 'api_admin_forum_')]
#[OA\Tag(name: 'Admin')]
#[IsGranted('ROLE_ADMIN')]
final class ForumController extends AbstractController
{
    #[Route('/forums', name: 'forum_create', methods: ['POST'])]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: new Model(type: ForumSaveRequest::class)),
    )]
    #[OA\Response(
        response: 201,
        description: 'Created forum section',
        content: new Model(type: ForumResponse::class),
    )]
    public function createForum(
        #[MapRequestPayload]
        ForumSaveRequest $payload,
        ForumService $service,
        ForumPresenter $presenter,
    ): JsonResponse {
        $forum = $service->createForum($payload);

        return $this->json($presenter->forum($forum, 0, 0, null), Response::HTTP_CREATED);
    }

    #[Route('/forums/order', name: 'forum_reorder', methods: ['PUT'])]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: new Model(type: ForumReorderRequest::class)),
    )]
    #[OA\Response(response: 204, description: 'Forum sections reordered')]
    public function reorderForums(
        #[MapRequestPayload]
        ForumReorderRequest $payload,
        ForumService $service,
    ): Response {
        $service->reorderForums($payload->ids);

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/forums/{id}', name: 'forum_update', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: new Model(type: ForumSaveRequest::class)),
    )]
    #[OA\Response(
        response: 200,
        description: 'Updated forum section',
        content: new Model(type: ForumResponse::class),
    )]
    #[OA\Response(response: 404, description: 'Forum not found')]
    public function updateForum(
        #[MapEntity(id: 'id', message: 'Раздел не найден.')]
        Forum $forum,
        #[MapRequestPayload]
        ForumSaveRequest $payload,
        ForumService $service,
        ForumPresenter $presenter,
        ForumRepository $forumRepository,
    ): JsonResponse {
        $service->updateForum($forum, $payload);

        return $this->json($presenter->forum(
            $forum,
            $forumRepository->countTopics($forum),
            $forumRepository->countPosts($forum),
            $forumRepository->getLatestPostAt($forum),
        ));
    }

    #[Route('/forums/{id}', name: 'forum_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[OA\Response(response: 204, description: 'Forum section deleted')]
    #[OA\Response(response: 404, description: 'Forum not found')]
    public function deleteForum(
        #[MapEntity(id: 'id', message: 'Раздел не найден.')]
        Forum $forum,
        ForumService $service,
    ): Response {
        $service->deleteForum($forum);

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/topics/{id}', name: 'topic_update', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: new Model(type: ForumTopicModerateRequest::class)),
    )]
    #[OA\Response(
        response: 200,
        description: 'Updated topic',
        content: new Model(type: ForumTopicSummary::class),
    )]
    #[OA\Response(response: 404, description: 'Topic not found')]
    public function updateTopic(
        #[MapEntity(id: 'id', message: 'Тема не найдена.')]
        ForumTopic $topic,
        #[MapRequestPayload]
        ForumTopicModerateRequest $payload,
        ForumService $service,
        ForumPostRepository $postRepository,
        ForumSubscriptionRepository $subscriptionRepository,
        NotificationRepository $notificationRepository,
        ForumPresenter $presenter,
        #[CurrentUser]
        User $user,
    ): JsonResponse {
        $service->moderateTopic($topic, $payload);
        $topicId = (int) $topic->getId();
        $topicStats = $postRepository->findStatsByTopicIds([$topicId])[$topicId] ?? ['replies' => 0, 'lastPostId' => null];
        $subscribed = null !== $subscriptionRepository->findForUser($user, $topic);
        $hasNew = $subscribed && \in_array($topicId, $notificationRepository->findUnreadForumTopicIds($user, [$topicId]), true);

        return $this->json($presenter->topic(
            $topic,
            $topicStats['replies'],
            $topicStats['lastPostId'],
            subscribed: $subscribed,
            hasNew: $hasNew,
        ));
    }

    #[Route('/topics/{id}', name: 'topic_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[OA\Response(response: 204, description: 'Topic deleted')]
    #[OA\Response(response: 404, description: 'Topic not found')]
    public function deleteTopic(
        #[MapEntity(id: 'id', message: 'Тема не найдена.')]
        ForumTopic $topic,
        ForumService $service,
    ): Response {
        $service->deleteTopic($topic);

        return new Response(null, Response::HTTP_NO_CONTENT);
    }
}
