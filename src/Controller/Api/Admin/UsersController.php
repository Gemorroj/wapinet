<?php

declare(strict_types=1);

namespace App\Controller\Api\Admin;

use App\Dto\Api\User\AdminUserListQuery;
use App\Dto\Api\User\AdminUserListResponse;
use App\Dto\Api\User\AdminUserResponse;
use App\Dto\Api\User\AdminUserUpdateRequest;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\Api\User\UserPresenter;
use App\Service\Api\User\UserService;
use App\Service\Paginate;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin/users', name: 'api_admin_users_')]
#[OA\Tag(name: 'Admin')]
#[IsGranted('ROLE_ADMIN')]
final class UsersController extends AbstractController
{
    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Paginated users for administration',
        content: new Model(type: AdminUserListResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Unauthorized')]
    #[OA\Response(response: 403, description: 'Access denied')]
    public function list(
        #[MapQueryString]
        AdminUserListQuery $query,
        UserRepository $userRepository,
        Paginate $paginate,
        UserPresenter $presenter,
    ): JsonResponse {
        $pager = $paginate->paginate(
            $userRepository->getListQueryBuilder($query->q),
            $query->page,
            $query->perPage,
        );
        $items = [];

        /** @var User $user */
        foreach ($pager->getCurrentPageResults() as $user) {
            $items[] = $presenter->adminListItem($user);
        }

        return $this->json(new AdminUserListResponse(
            $items,
            $pager->getNbResults(),
            $pager->getCurrentPage(),
            $pager->getMaxPerPage(),
        ));
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'User details for administration',
        content: new Model(type: AdminUserResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Unauthorized')]
    #[OA\Response(response: 403, description: 'Access denied')]
    #[OA\Response(response: 404, description: 'User not found')]
    public function show(
        #[MapEntity(id: 'id', message: 'Пользователь не найден.')]
        User $user,
        UserPresenter $presenter,
    ): JsonResponse {
        return $this->json($presenter->adminUser($user));
    }

    #[Route('/{id}', name: 'update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: new Model(type: AdminUserUpdateRequest::class)),
    )]
    #[OA\Response(
        response: 200,
        description: 'Updated user',
        content: new Model(type: AdminUserResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Unauthorized')]
    #[OA\Response(response: 403, description: 'Access denied')]
    #[OA\Response(response: 404, description: 'User not found')]
    #[OA\Response(response: 409, description: 'Username or email already exists')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function update(
        #[MapEntity(id: 'id', message: 'Пользователь не найден.')]
        User $user,
        #[MapRequestPayload]
        AdminUserUpdateRequest $payload,
        #[CurrentUser]
        User $currentUser,
        UserService $userService,
        UserPresenter $presenter,
    ): JsonResponse {
        return $this->json($presenter->adminUser($userService->update($user, $payload, $currentUser)));
    }

    #[Route('/{id}', name: 'delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[OA\Response(response: 204, description: 'User deleted')]
    #[OA\Response(response: 401, description: 'Unauthorized')]
    #[OA\Response(response: 403, description: 'Access denied')]
    #[OA\Response(response: 404, description: 'User not found')]
    #[OA\Response(response: 422, description: 'Cannot delete own account')]
    public function delete(
        #[MapEntity(id: 'id', message: 'Пользователь не найден.')]
        User $user,
        #[CurrentUser]
        User $currentUser,
        UserService $userService,
    ): Response {
        $userService->delete($user, $currentUser);

        return new Response(null, Response::HTTP_NO_CONTENT);
    }
}
