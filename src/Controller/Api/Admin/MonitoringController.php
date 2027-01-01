<?php

declare(strict_types=1);

namespace App\Controller\Api\Admin;

use App\Dto\Api\Monitoring\MonitoringFailedMessagesResponse;
use App\Dto\Api\Monitoring\MonitoringFrankenphpResponse;
use App\Dto\Api\Monitoring\MonitoringMailerResponse;
use App\Dto\Api\Monitoring\MonitoringManticoreResponse;
use App\Dto\Api\Monitoring\MonitoringMessengerResponse;
use App\Dto\Api\Monitoring\MonitoringMysqlResponse;
use App\Dto\Api\Monitoring\MonitoringPhpResponse;
use App\Dto\Api\Monitoring\MonitoringRetryResponse;
use App\Dto\Api\Monitoring\MonitoringServicesResponse;
use App\Dto\Api\Monitoring\MonitoringSystemResponse;
use App\Dto\Api\Monitoring\MonitoringTestMailRequest;
use App\Dto\Api\Monitoring\MonitoringTestMailResponse;
use App\Exception\PublicHttpException;
use App\Service\Api\Monitoring\FrankenphpMonitoringProvider;
use App\Service\Api\Monitoring\MailerMonitoringProvider;
use App\Service\Api\Monitoring\ManticoreMonitoringProvider;
use App\Service\Api\Monitoring\MessengerMonitoringProvider;
use App\Service\Api\Monitoring\MysqlMonitoringProvider;
use App\Service\Api\Monitoring\PhpMonitoringProvider;
use App\Service\Api\Monitoring\ServicesMonitoringProvider;
use App\Service\Api\Monitoring\SystemMonitoringProvider;
use App\Service\Health\MailerTestSender;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin/monitoring', name: 'api_admin_monitoring_')]
#[OA\Tag(name: 'Admin')]
#[IsGranted('ROLE_ADMIN')]
final class MonitoringController extends AbstractController
{
    #[Route('/system', name: 'system', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Host system metrics',
        content: new Model(type: MonitoringSystemResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Unauthorized')]
    #[OA\Response(response: 403, description: 'Access denied')]
    #[OA\Response(response: 503, description: 'Monitoring subsystem unavailable')]
    public function system(SystemMonitoringProvider $provider): JsonResponse
    {
        return $this->respond(static fn (): MonitoringSystemResponse => $provider->collect(), 'Не удалось получить данные о системе.');
    }

    #[Route('/php', name: 'php', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'PHP runtime metrics',
        content: new Model(type: MonitoringPhpResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Unauthorized')]
    #[OA\Response(response: 403, description: 'Access denied')]
    #[OA\Response(response: 503, description: 'Monitoring subsystem unavailable')]
    public function php(PhpMonitoringProvider $provider): JsonResponse
    {
        return $this->respond(static fn (): MonitoringPhpResponse => $provider->collect(), 'Не удалось получить данные о PHP.');
    }

    #[Route('/frankenphp', name: 'frankenphp', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'FrankenPHP metrics',
        content: new Model(type: MonitoringFrankenphpResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Unauthorized')]
    #[OA\Response(response: 403, description: 'Access denied')]
    #[OA\Response(response: 503, description: 'Monitoring subsystem unavailable')]
    public function frankenphp(FrankenphpMonitoringProvider $provider): JsonResponse
    {
        return $this->respond(static fn (): ?MonitoringFrankenphpResponse => $provider->collect(), 'FrankenPHP недоступен.');
    }

    #[Route('/mysql', name: 'mysql', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'MySQL metrics',
        content: new Model(type: MonitoringMysqlResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Unauthorized')]
    #[OA\Response(response: 403, description: 'Access denied')]
    #[OA\Response(response: 503, description: 'Monitoring subsystem unavailable')]
    public function mysql(MysqlMonitoringProvider $provider): JsonResponse
    {
        return $this->respond(static fn (): MonitoringMysqlResponse => $provider->collect(), 'Не удалось получить данные о MySQL.');
    }

    #[Route('/manticore', name: 'manticore', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Manticore metrics',
        content: new Model(type: MonitoringManticoreResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Unauthorized')]
    #[OA\Response(response: 403, description: 'Access denied')]
    #[OA\Response(response: 503, description: 'Monitoring subsystem unavailable')]
    public function manticore(ManticoreMonitoringProvider $provider): JsonResponse
    {
        return $this->respond(static fn (): MonitoringManticoreResponse => $provider->collect(), 'Manticore недоступен.');
    }

    #[Route('/messenger', name: 'messenger', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Messenger queue metrics',
        content: new Model(type: MonitoringMessengerResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Unauthorized')]
    #[OA\Response(response: 403, description: 'Access denied')]
    #[OA\Response(response: 503, description: 'Monitoring subsystem unavailable')]
    public function messenger(MessengerMonitoringProvider $provider): JsonResponse
    {
        return $this->respond(static fn (): MonitoringMessengerResponse => $provider->collect(), 'Не удалось получить данные о Messenger.');
    }

    #[Route('/messenger/failed', name: 'messenger_failed', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Failed Messenger messages',
        content: new Model(type: MonitoringFailedMessagesResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Unauthorized')]
    #[OA\Response(response: 403, description: 'Access denied')]
    #[OA\Response(response: 503, description: 'Failed transport unavailable')]
    public function failedMessages(MessengerMonitoringProvider $provider): JsonResponse
    {
        return $this->respond(static fn (): MonitoringFailedMessagesResponse => $provider->failedMessages(), 'Не удалось получить список ошибок.');
    }

    #[Route('/messenger/failed/retry', name: 'messenger_failed_retry', methods: ['POST'])]
    #[OA\Response(
        response: 200,
        description: 'Retry result for failed messages',
        content: new Model(type: MonitoringRetryResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Unauthorized')]
    #[OA\Response(response: 403, description: 'Access denied')]
    #[OA\Response(response: 503, description: 'Failed transport unavailable')]
    public function retryFailedMessages(MessengerMonitoringProvider $provider): JsonResponse
    {
        return $this->respond(static fn (): MonitoringRetryResponse => $provider->retryFailed(), 'Не удалось повторить отправку.');
    }

    #[Route('/mailer', name: 'mailer', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Mailer connectivity check',
        content: new Model(type: MonitoringMailerResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Unauthorized')]
    #[OA\Response(response: 403, description: 'Access denied')]
    #[OA\Response(response: 503, description: 'Monitoring subsystem unavailable')]
    public function mailer(MailerMonitoringProvider $provider): JsonResponse
    {
        return $this->respond(static fn (): MonitoringMailerResponse => $provider->collect(), 'Не удалось проверить почту.');
    }

    #[Route('/mailer/test', name: 'mailer_test', methods: ['POST'])]
    #[OA\Response(
        response: 200,
        description: 'Test email sent',
        content: new Model(type: MonitoringTestMailResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Unauthorized')]
    #[OA\Response(response: 403, description: 'Access denied')]
    #[OA\Response(response: 503, description: 'Mailer transport unavailable')]
    public function testMail(
        #[MapRequestPayload]
        MonitoringTestMailRequest $payload,
        MailerTestSender $sender,
    ): JsonResponse {
        return $this->respond(static function () use ($sender, $payload): MonitoringTestMailResponse {
            $sender->send($payload->email);

            return new MonitoringTestMailResponse($payload->email);
        }, 'Не удалось отправить тестовое письмо.');
    }

    #[Route('/services', name: 'services', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Systemd service states',
        content: new Model(type: MonitoringServicesResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Unauthorized')]
    #[OA\Response(response: 403, description: 'Access denied')]
    #[OA\Response(response: 503, description: 'Monitoring subsystem unavailable')]
    public function services(ServicesMonitoringProvider $provider): JsonResponse
    {
        return $this->respond(static fn (): MonitoringServicesResponse => $provider->collect(), 'Не удалось получить состояние сервисов.');
    }

    /**
     * @param callable(): ?object $collect
     */
    private function respond(callable $collect, string $error): JsonResponse
    {
        try {
            $response = $collect();
        } catch (PublicHttpException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new PublicHttpException(Response::HTTP_SERVICE_UNAVAILABLE, $error, $exception);
        }

        if (null === $response) {
            throw new PublicHttpException(Response::HTTP_SERVICE_UNAVAILABLE, $error);
        }

        return $this->json($response);
    }
}
