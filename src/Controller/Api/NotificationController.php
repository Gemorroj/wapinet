<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Dto\Api\Notification\NotificationCountResponse;
use App\Dto\Api\Notification\NotificationListResponse;
use App\Dto\Api\Notification\NotificationQuery;
use App\Entity\Notification;
use App\Entity\User;
use App\Exception\PublicHttpException;
use App\Repository\NotificationRepository;
use App\Service\Api\Notification\NotificationPresenter;
use App\Service\Paginate;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/notifications', name: 'api_notification_')]
#[OA\Tag(name: 'Notification')]
final class NotificationController extends AbstractController
{
    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Notifications of the current user',
        content: new Model(type: NotificationListResponse::class),
    )]
    public function index(
        #[MapQueryString]
        NotificationQuery $query,
        NotificationRepository $notificationRepository,
        Paginate $paginate,
        NotificationPresenter $presenter,
        #[CurrentUser]
        User $user,
    ): JsonResponse {
        $pager = $paginate->paginate($notificationRepository->getListQueryBuilder($user, $query->unread), $query->page);
        $items = [];

        /** @var Notification $notification */
        foreach ($pager->getCurrentPageResults() as $notification) {
            $items[] = $presenter->notification($notification);
        }

        return $this->json(new NotificationListResponse(
            $items,
            $pager->getNbResults(),
            $pager->getCurrentPage(),
            $pager->getMaxPerPage(),
            $notificationRepository->countUnread($user),
        ));
    }

    #[Route('/unread-count', name: 'unread_count', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Count of unread notifications of the current user',
        content: new Model(type: NotificationCountResponse::class),
    )]
    public function unreadCount(
        NotificationRepository $notificationRepository,
        #[CurrentUser]
        User $user,
    ): JsonResponse {
        return $this->json(new NotificationCountResponse($notificationRepository->countUnread($user)));
    }

    #[Route('/read-all', name: 'read_all', methods: ['POST'])]
    #[OA\Response(response: 204, description: 'All notifications marked as read')]
    public function markAllRead(
        NotificationRepository $notificationRepository,
        #[CurrentUser]
        User $user,
    ): Response {
        $notificationRepository->markAllRead($user);

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/{id}/read', name: 'read', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[OA\Response(response: 204, description: 'Notification marked as read')]
    #[OA\Response(response: 404, description: 'Notification not found')]
    public function markRead(
        #[MapEntity(id: 'id', message: 'Уведомление не найдено.')]
        Notification $notification,
        NotificationRepository $notificationRepository,
        #[CurrentUser]
        User $user,
    ): Response {
        if ($notification->getUser()->getId() !== $user->getId()) {
            throw new PublicHttpException(404, 'Уведомление не найдено.');
        }

        $notificationRepository->markRead($notification);

        return new Response(null, Response::HTTP_NO_CONTENT);
    }
}
