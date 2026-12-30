<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Attribute\RateLimitByIp;
use App\Dto\Api\Online\OnlineCountResponse;
use App\Dto\Api\Online\OnlineItemResponse;
use App\Dto\Api\Online\OnlineListResponse;
use App\Dto\Api\Online\OnlineVisitRequest;
use App\Repository\OnlineRepository;
use App\Service\Network\IpGeoLookup;
use App\Service\OnlineTracker;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/online', name: 'api_online_')]
#[OA\Tag(name: 'Online')]
final class OnlineController extends AbstractController
{
    private const int CACHE_MAXAGE = 15;

    #[Route('', name: 'list', methods: ['GET'])]
    #[Cache(maxage: self::CACHE_MAXAGE, public: false, vary: ['Authorization'])]
    #[OA\Response(
        response: 200,
        description: 'Current online sessions',
        content: new Model(type: OnlineListResponse::class),
    )]
    public function list(
        OnlineRepository $onlineRepository,
        IpGeoLookup $geoLookup,
    ): JsonResponse {
        $isAdmin = $this->isGranted('ROLE_ADMIN');
        $items = [];

        foreach ($onlineRepository->getRecent() as $online) {
            $ip = $isAdmin ? $online->getIp() : null;
            $items[] = new OnlineItemResponse(
                (int) $online->getId(),
                \DateTimeImmutable::createFromInterface($online->getDatetime()),
                $online->getBrowser(),
                $ip,
                $isAdmin ? $online->getPath() : null,
                null !== $ip ? $geoLookup->lookup($ip) : null,
            );
        }

        return $this->json(new OnlineListResponse($items, $onlineRepository->countActive()));
    }

    #[Route('/visit', name: 'visit', methods: ['POST'])]
    #[RateLimitByIp('api_online_visit')]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: new Model(type: OnlineVisitRequest::class)),
    )]
    #[OA\Response(response: 204, description: 'Online visit recorded')]
    #[OA\Response(response: 422, description: 'Validation error')]
    #[OA\Response(response: 429, description: 'Too many online visit requests')]
    public function visit(
        Request $request,
        #[MapRequestPayload]
        OnlineVisitRequest $payload,
        OnlineTracker $onlineTracker,
    ): Response {
        $onlineTracker->track($request, $payload->path);

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/count', name: 'count', methods: ['GET'])]
    #[Cache(maxage: self::CACHE_MAXAGE, public: true)]
    #[OA\Response(
        response: 200,
        description: 'Current online sessions count',
        content: new Model(type: OnlineCountResponse::class),
    )]
    public function count(OnlineRepository $onlineRepository): JsonResponse
    {
        return $this->json(new OnlineCountResponse($onlineRepository->countActive()));
    }
}
