<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Attribute\RateLimitByUser;
use App\Dto\Api\Forum\ForumAttachmentResponse;
use App\Dto\Api\Forum\ForumAttachmentUploadRequest;
use App\Dto\Api\Forum\ForumListResponse;
use App\Dto\Api\Forum\ForumPageQuery;
use App\Dto\Api\Forum\ForumPostCreateRequest;
use App\Dto\Api\Forum\ForumPostListResponse;
use App\Dto\Api\Forum\ForumPostResponse;
use App\Dto\Api\Forum\ForumPostUpdateRequest;
use App\Dto\Api\Forum\ForumSearchQuery;
use App\Dto\Api\Forum\ForumSearchResponse;
use App\Dto\Api\Forum\ForumSubscriptionListResponse;
use App\Dto\Api\Forum\ForumTopicCreateRequest;
use App\Dto\Api\Forum\ForumTopicDetailResponse;
use App\Dto\Api\Forum\ForumTopicListResponse;
use App\Dto\Api\Forum\ForumTopicQuery;
use App\Dto\Api\Forum\ForumTopicSummary;
use App\Entity\Forum;
use App\Entity\ForumAttachment;
use App\Entity\ForumPost;
use App\Entity\ForumSubscription;
use App\Entity\ForumTopic;
use App\Entity\User;
use App\Exception\PublicHttpException;
use App\Repository\ForumPostRepository;
use App\Repository\ForumRepository;
use App\Repository\ForumSubscriptionRepository;
use App\Repository\ForumTopicRepository;
use App\Repository\NotificationRepository;
use App\Security\ForumPostVoter;
use App\Service\Api\Forum\ForumPresenter;
use App\Service\Api\Forum\ForumSearch;
use App\Service\Api\Forum\ForumService;
use App\Service\Paginate;
use App\Service\Search\SearchUnavailableException;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/forum', name: 'api_forum_')]
#[OA\Tag(name: 'Forum')]
final class ForumController extends AbstractController
{
    #[Route('/forums', name: 'forums', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Forum sections',
        content: new Model(type: ForumListResponse::class),
    )]
    public function forums(ForumRepository $forumRepository, ForumPresenter $presenter): JsonResponse
    {
        $items = [];

        foreach ($forumRepository->findAllWithCounts() as $row) {
            $lastPostAt = null !== $row['lastPostAt'] ? new \DateTimeImmutable($row['lastPostAt']) : null;
            $items[] = $presenter->forum($row[0], (int) $row['topics'], (int) $row['posts'], $lastPostAt);
        }

        return $this->json(new ForumListResponse($items));
    }

    #[Route('/forums/{id}/topics', name: 'topics', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Paginated topics of a forum section',
        content: new Model(type: ForumTopicListResponse::class),
    )]
    #[OA\Response(response: 404, description: 'Forum not found')]
    public function topics(
        #[MapEntity(id: 'id', message: 'Раздел не найден.')]
        Forum $forum,
        #[MapQueryString]
        ForumPageQuery $query,
        ForumTopicRepository $topicRepository,
        ForumPostRepository $postRepository,
        ForumSubscriptionRepository $subscriptionRepository,
        Paginate $paginate,
        ForumPresenter $presenter,
        #[CurrentUser]
        ?User $user = null,
    ): JsonResponse {
        $pager = $paginate->paginate($topicRepository->getListQueryBuilder($forum), $query->page);
        $topics = [];

        /** @var ForumTopic $topic */
        foreach ($pager->getCurrentPageResults() as $topic) {
            $topics[] = $topic;
        }

        $topicIds = \array_map(static fn (ForumTopic $topic): int => (int) $topic->getId(), $topics);
        $stats = $postRepository->findStatsByTopicIds($topicIds);
        $subscribed = null !== $user ? $subscriptionRepository->findSubscribedTopicIds($user, $topicIds) : [];
        $items = [];

        foreach ($topics as $topic) {
            $topicStats = $stats[(int) $topic->getId()] ?? ['replies' => 0, 'lastPostId' => null];
            $items[] = $presenter->topic(
                $topic,
                $topicStats['replies'],
                $topicStats['lastPostId'],
                subscribed: \in_array((int) $topic->getId(), $subscribed, true),
            );
        }

        return $this->json(new ForumTopicListResponse(
            $items,
            $pager->getNbResults(),
            $pager->getCurrentPage(),
            $pager->getMaxPerPage(),
        ));
    }

    #[Route('/topics/{id}', name: 'topic', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Topic with paginated posts',
        content: new Model(type: ForumTopicDetailResponse::class),
    )]
    #[OA\Response(response: 404, description: 'Topic not found')]
    public function topic(
        #[MapEntity(id: 'id', message: 'Тема не найдена.')]
        ForumTopic $topic,
        #[MapQueryString]
        ForumTopicQuery $query,
        ForumPostRepository $postRepository,
        ForumTopicRepository $topicRepository,
        ForumSubscriptionRepository $subscriptionRepository,
        NotificationRepository $notificationRepository,
        Paginate $paginate,
        ForumPresenter $presenter,
        #[CurrentUser]
        ?User $user = null,
    ): JsonResponse {
        $page = $query->page;

        if (null !== $query->post) {
            $post = $postRepository->findOneBy(['id' => $query->post, 'topic' => $topic]);

            if (null !== $post) {
                $page = (int) \ceil($postRepository->countUpTo($post) / $paginate->getMaxPerPage());
            }
        }

        $pager = $paginate->paginate($postRepository->getListQueryBuilder($topic), $page);
        $posts = [];

        /** @var ForumPost $post */
        foreach ($pager->getCurrentPageResults() as $post) {
            $posts[] = $post;
        }

        $topicStats = $postRepository->findStatsByTopicIds([(int) $topic->getId()])[(int) $topic->getId()] ?? ['replies' => 0, 'lastPostId' => null];
        $topicRepository->incrementViews($topic);

        $subscription = null !== $user ? $subscriptionRepository->findForUser($user, $topic) : null;

        if (null !== $user && null !== $subscription) {
            $notificationRepository->markForumTopicRead($user, (int) $topic->getId());
        }

        return $this->json(new ForumTopicDetailResponse(
            $presenter->topic($topic, $topicStats['replies'], $topicStats['lastPostId'], subscribed: null !== $subscription),
            new ForumPostListResponse(
                $presenter->posts($posts),
                $pager->getNbResults(),
                $pager->getCurrentPage(),
                $pager->getMaxPerPage(),
            ),
        ));
    }

    #[Route('/subscriptions', name: 'subscriptions', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    #[OA\Response(
        response: 200,
        description: 'Subscribed topics',
        content: new Model(type: ForumSubscriptionListResponse::class),
    )]
    public function subscriptions(
        #[MapQueryString]
        ForumPageQuery $query,
        ForumSubscriptionRepository $subscriptionRepository,
        ForumPostRepository $postRepository,
        NotificationRepository $notificationRepository,
        Paginate $paginate,
        ForumPresenter $presenter,
        #[CurrentUser]
        User $user,
    ): JsonResponse {
        $pager = $paginate->paginate($subscriptionRepository->getListQueryBuilder($user), $query->page);
        $subscriptions = [];

        /** @var ForumSubscription $subscription */
        foreach ($pager->getCurrentPageResults() as $subscription) {
            $subscriptions[] = $subscription;
        }

        $topicIds = \array_map(
            static fn (ForumSubscription $subscription): int => (int) $subscription->getTopic()->getId(),
            $subscriptions,
        );
        $stats = $postRepository->findStatsByTopicIds($topicIds);
        $unreadTopicIds = $notificationRepository->findUnreadForumTopicIds($user, $topicIds);
        $items = [];

        foreach ($subscriptions as $subscription) {
            $topic = $subscription->getTopic();
            $topicStats = $stats[(int) $topic->getId()] ?? ['replies' => 0, 'lastPostId' => null];
            $items[] = $presenter->topic(
                $topic,
                $topicStats['replies'],
                $topicStats['lastPostId'],
                subscribed: true,
                hasNew: \in_array((int) $topic->getId(), $unreadTopicIds, true),
            );
        }

        return $this->json(new ForumSubscriptionListResponse(
            $items,
            $pager->getNbResults(),
            $pager->getCurrentPage(),
            $pager->getMaxPerPage(),
        ));
    }

    #[Route('/topics/{id}/subscription', name: 'subscription_create', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[OA\Response(response: 204, description: 'Subscribed to topic')]
    #[OA\Response(response: 404, description: 'Topic not found')]
    public function subscribe(
        #[MapEntity(id: 'id', message: 'Тема не найдена.')]
        ForumTopic $topic,
        ForumSubscriptionRepository $subscriptionRepository,
        #[CurrentUser]
        User $user,
    ): Response {
        $subscriptionRepository->subscribe($user, $topic);

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/topics/{id}/subscription', name: 'subscription_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[OA\Response(response: 204, description: 'Unsubscribed from topic')]
    #[OA\Response(response: 404, description: 'Topic not found')]
    public function unsubscribe(
        #[MapEntity(id: 'id', message: 'Тема не найдена.')]
        ForumTopic $topic,
        ForumSubscriptionRepository $subscriptionRepository,
        NotificationRepository $notificationRepository,
        #[CurrentUser]
        User $user,
    ): Response {
        $subscriptionRepository->unsubscribe($user, $topic);
        $notificationRepository->deleteForumTopicForUser($user, (int) $topic->getId());

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/search', name: 'search', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Forum search results',
        content: new Model(type: ForumSearchResponse::class),
    )]
    #[OA\Response(response: 503, description: 'Search engine is unavailable')]
    public function search(
        #[MapQueryString]
        ForumSearchQuery $query,
        ForumSearch $search,
    ): JsonResponse {
        try {
            return $this->json($search->search($query));
        } catch (SearchUnavailableException $exception) {
            throw new PublicHttpException(503, 'Поиск временно недоступен.', $exception);
        }
    }

    #[Route('/topics', name: 'topic_create', methods: ['POST'])]
    #[RateLimitByUser('api_forum_write')]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: new Model(type: ForumTopicCreateRequest::class)),
    )]
    #[OA\Response(
        response: 201,
        description: 'Created topic',
        content: new Model(type: ForumTopicSummary::class),
    )]
    #[OA\Response(response: 404, description: 'Forum not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function createTopic(
        #[MapRequestPayload]
        ForumTopicCreateRequest $payload,
        Request $request,
        #[CurrentUser]
        User $user,
        ForumService $service,
        ForumPostRepository $postRepository,
        ForumPresenter $presenter,
    ): JsonResponse {
        $topic = $service->createTopic($payload, $user, $request);
        $topicStats = $postRepository->findStatsByTopicIds([(int) $topic->getId()])[(int) $topic->getId()] ?? ['replies' => 0, 'lastPostId' => null];

        return $this->json($presenter->topic($topic, $topicStats['replies'], $topicStats['lastPostId'], subscribed: true), Response::HTTP_CREATED);
    }

    #[Route('/topics/{id}/posts', name: 'post_create', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RateLimitByUser('api_forum_write')]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: new Model(type: ForumPostCreateRequest::class)),
    )]
    #[OA\Response(
        response: 201,
        description: 'Created post',
        content: new Model(type: ForumPostResponse::class),
    )]
    #[OA\Response(response: 404, description: 'Topic not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function createPost(
        #[MapEntity(id: 'id', message: 'Тема не найдена.')]
        ForumTopic $topic,
        #[MapRequestPayload]
        ForumPostCreateRequest $payload,
        Request $request,
        #[CurrentUser]
        User $user,
        ForumService $service,
        ForumPresenter $presenter,
    ): JsonResponse {
        $post = $service->createPost($topic, $payload, $user, $request);

        return $this->json($presenter->post($post), Response::HTTP_CREATED);
    }

    #[Route('/posts/{id}', name: 'post_update', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    #[IsGranted(ForumPostVoter::EDIT, subject: 'post')]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: new Model(type: ForumPostUpdateRequest::class)),
    )]
    #[OA\Response(
        response: 200,
        description: 'Updated post',
        content: new Model(type: ForumPostResponse::class),
    )]
    #[OA\Response(response: 403, description: 'Access denied')]
    #[OA\Response(response: 404, description: 'Post not found')]
    public function updatePost(
        #[MapEntity(id: 'id', message: 'Сообщение не найдено.')]
        ForumPost $post,
        #[MapRequestPayload]
        ForumPostUpdateRequest $payload,
        ForumService $service,
        ForumPresenter $presenter,
    ): JsonResponse {
        $service->updatePost($post, $payload);

        return $this->json($presenter->post($post));
    }

    #[Route('/posts/{id}', name: 'post_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[IsGranted(ForumPostVoter::DELETE, subject: 'post')]
    #[OA\Response(response: 204, description: 'Post deleted')]
    #[OA\Response(response: 403, description: 'Access denied')]
    #[OA\Response(response: 404, description: 'Post not found')]
    public function deletePost(
        #[MapEntity(id: 'id', message: 'Сообщение не найдено.')]
        ForumPost $post,
        ForumService $service,
    ): Response {
        $service->deletePost($post);

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/posts/{id}/attachments', name: 'attachment_create', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RateLimitByUser('api_forum_write')]
    #[IsGranted(ForumPostVoter::EDIT, subject: 'post')]
    #[OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(ref: new Model(type: ForumAttachmentUploadRequest::class)),
        ),
    )]
    #[OA\Response(
        response: 201,
        description: 'Uploaded attachment',
        content: new Model(type: ForumAttachmentResponse::class),
    )]
    #[OA\Response(response: 403, description: 'Access denied')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function uploadAttachment(
        #[MapEntity(id: 'id', message: 'Сообщение не найдено.')]
        ForumPost $post,
        #[MapRequestPayload(mapWhenEmpty: true)]
        ForumAttachmentUploadRequest $payload,
        #[CurrentUser]
        User $user,
        ForumService $service,
        ForumPresenter $presenter,
    ): JsonResponse {
        $attachment = $service->addAttachment($post, $payload->file, $payload->url);

        return $this->json($presenter->attachment($attachment), Response::HTTP_CREATED);
    }

    #[Route('/attachments/{id}/download', name: 'attachment_download', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Attachment contents',
        content: new OA\MediaType(
            mediaType: 'application/octet-stream',
            schema: new OA\Schema(type: 'string', format: 'binary'),
        ),
    )]
    #[OA\Response(response: 404, description: 'Attachment not found')]
    public function downloadAttachment(
        #[MapEntity(id: 'id', message: 'Вложение не найдено.')]
        ForumAttachment $attachment,
        ForumService $service,
    ): BinaryFileResponse {
        $path = $this->attachmentPath($attachment);
        $service->incrementAttachmentDownloads($attachment);

        $response = new BinaryFileResponse($path);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $attachment->getOriginalName());
        $response->headers->set('Content-Type', $attachment->getMimeType());
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    #[Route('/attachments/{id}/preview', name: 'attachment_preview', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Image attachment preview',
        content: new OA\MediaType(
            mediaType: 'image/*',
            schema: new OA\Schema(type: 'string', format: 'binary'),
        ),
    )]
    #[OA\Response(response: 404, description: 'Attachment not found')]
    public function previewAttachment(
        #[MapEntity(id: 'id', message: 'Вложение не найдено.')]
        ForumAttachment $attachment,
    ): BinaryFileResponse {
        if (!$attachment->isPreviewable()) {
            throw new PublicHttpException(404, 'Предпросмотр недоступен.');
        }

        $response = new BinaryFileResponse($this->attachmentPath($attachment));
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $attachment->getOriginalName());
        $response->headers->set('Content-Type', $attachment->getMimeType());
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    private function attachmentPath(ForumAttachment $attachment): string
    {
        $path = $attachment->getFile()?->getRealPath();

        if (false === $path || null === $path || !\is_file($path)) {
            throw new PublicHttpException(404, 'Файл отсутствует на диске.');
        }

        return $path;
    }
}
