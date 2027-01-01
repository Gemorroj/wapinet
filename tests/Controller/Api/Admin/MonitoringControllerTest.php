<?php

declare(strict_types=1);

namespace App\Tests\Controller\Api\Admin;

use App\Tests\WebTestCaseWapinet;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\Response;

final class MonitoringControllerTest extends WebTestCaseWapinet
{
    /** @var list<int> */
    private array $userIds = [];

    protected function tearDown(): void
    {
        if ([] !== $this->userIds) {
            $connection = static::getContainer()->get(Connection::class);
            $connection->executeStatement(
                'DELETE FROM api_token WHERE user_id IN (?)',
                [$this->userIds],
                [ArrayParameterType::INTEGER],
            );
            $connection->executeStatement(
                'DELETE FROM `user` WHERE id IN (?)',
                [$this->userIds],
                [ArrayParameterType::INTEGER],
            );
        }

        parent::tearDown();
    }

    public function testMonitoringRequiresAuthentication(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/admin/monitoring/php');

        static::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
        static::assertStringStartsWith(
            'application/problem+json',
            (string) $client->getResponse()->headers->get('Content-Type'),
        );
    }

    public function testMonitoringRequiresAdminRole(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $token = $this->login($client, $user['username']);

        $client->request('GET', '/api/admin/monitoring/php', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$token]);

        static::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
        static::assertStringStartsWith(
            'application/problem+json',
            (string) $client->getResponse()->headers->get('Content-Type'),
        );
    }

    public function testAdminCanReadPhpMonitoring(): void
    {
        $data = $this->requestAdminJson('/api/admin/monitoring/php');

        static::assertIsString($data['version']);
        static::assertIsInt($data['memoryLimit']);
        static::assertIsArray($data['extensions']);
        static::assertIsBool($data['opcache']['enabled']);
        static::assertIsBool($data['apcu']['enabled']);
    }

    public function testAdminCanReadSystemMonitoring(): void
    {
        $data = $this->requestAdminJson('/api/admin/monitoring/system');

        static::assertIsString($data['general']['osName']);
        static::assertIsString($data['general']['architecture']);
        static::assertIsString($data['general']['kernel']);
        static::assertIsArray($data['network']);
        static::assertIsArray($data['disk']['drives']);
        static::assertIsArray($data['disk']['mounts']);
    }

    public function testAdminCanReadMysqlMonitoring(): void
    {
        $data = $this->requestAdminJson('/api/admin/monitoring/mysql');

        static::assertIsString($data['version']);
        static::assertIsString($data['sqlMode']);
        static::assertIsInt($data['maxConnections']);
        static::assertIsInt($data['uptime']);
        static::assertIsInt($data['dataLength']);
        static::assertIsInt($data['indexLength']);
    }

    public function testAdminCanReadMessengerMonitoring(): void
    {
        $data = $this->requestAdminJson('/api/admin/monitoring/messenger');

        static::assertArrayHasKey('async', $data);
        static::assertArrayHasKey('failed', $data);
    }

    public function testAdminCanReadMailerMonitoring(): void
    {
        $data = $this->requestAdminJson('/api/admin/monitoring/mailer');

        static::assertSame('smtp', $data['scheme']);
        static::assertIsBool($data['checked']);
        static::assertIsBool($data['available']);
        static::assertIsArray($data['capabilities']);
    }

    public function testAdminCanSendTestMailToRequestedEmail(): void
    {
        $client = $this->adminClient();
        $headers = ['HTTP_AUTHORIZATION' => 'Bearer '.$this->token];

        $client->jsonRequest('POST', '/api/admin/monitoring/mailer/test', ['email' => 'recipient@example.com'], $headers);

        static::assertResponseIsSuccessful();
        static::assertSame('recipient@example.com', $this->json($client)['email']);

        $client->jsonRequest('POST', '/api/admin/monitoring/mailer/test', ['email' => 'not-an-email'], $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        static::assertStringStartsWith(
            'application/problem+json',
            (string) $client->getResponse()->headers->get('Content-Type'),
        );
    }

    public function testAdminCanReadServicesMonitoring(): void
    {
        $data = $this->requestAdminJson('/api/admin/monitoring/services');

        static::assertIsArray($data['services']);

        foreach ($data['services'] as $service) {
            static::assertIsString($service['name']);
            static::assertIsBool($service['found']);
            static::assertIsBool($service['started']);
        }
    }

    public function testAdminCanListAndRetryFailedMessages(): void
    {
        $client = $this->adminClient();
        $headers = ['HTTP_AUTHORIZATION' => 'Bearer '.$this->token];

        $client->request('GET', '/api/admin/monitoring/messenger/failed', server: $headers);
        static::assertResponseIsSuccessful();
        static::assertIsArray($this->json($client)['items']);

        $client->request('POST', '/api/admin/monitoring/messenger/failed/retry', server: $headers);
        static::assertResponseIsSuccessful();
        $result = $this->json($client);
        static::assertIsInt($result['retried']);
        static::assertIsInt($result['failed']);
    }

    public function testAdminCanReadManticoreMonitoring(): void
    {
        $client = $this->adminClient();

        $client->request('GET', '/api/admin/monitoring/manticore', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$this->token]);

        if (Response::HTTP_OK === $client->getResponse()->getStatusCode()) {
            $data = $this->json($client);
            static::assertArrayHasKey('version', $data);
            static::assertArrayHasKey('uptime', $data);
            static::assertArrayHasKey('commandSearch', $data);

            return;
        }

        static::assertResponseStatusCodeSame(Response::HTTP_SERVICE_UNAVAILABLE);
        static::assertStringStartsWith(
            'application/problem+json',
            (string) $client->getResponse()->headers->get('Content-Type'),
        );
    }

    public function testAdminCanReadFrankenphpMonitoring(): void
    {
        $client = $this->adminClient();

        $client->request('GET', '/api/admin/monitoring/frankenphp', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$this->token]);

        if (Response::HTTP_OK === $client->getResponse()->getStatusCode()) {
            $data = $this->json($client);
            static::assertIsString($data['version']);
            static::assertIsArray($data['processes']);
            static::assertIsArray($data['threads']);

            return;
        }

        static::assertResponseStatusCodeSame(Response::HTTP_SERVICE_UNAVAILABLE);
        static::assertStringStartsWith(
            'application/problem+json',
            (string) $client->getResponse()->headers->get('Content-Type'),
        );
    }

    private ?string $token = null;

    /**
     * @return array<string, mixed>
     */
    private function requestAdminJson(string $uri): array
    {
        $client = $this->adminClient();
        $client->request('GET', $uri, server: ['HTTP_AUTHORIZATION' => 'Bearer '.$this->token]);

        static::assertResponseIsSuccessful();

        return $this->json($client);
    }

    private function adminClient(): KernelBrowser
    {
        $client = static::createClient();
        $admin = $this->createUser('ROLE_ADMIN');
        $this->token = $this->login($client, $admin['username']);

        return $client;
    }

    /**
     * @return array{id: int, username: string}
     */
    private function createUser(?string $roles = null): array
    {
        $connection = static::getContainer()->get(Connection::class);
        $username = 'api_admin_monitoring_'.\bin2hex(\random_bytes(4));

        $connection->insert('user', [
            'username' => $username,
            'email' => $username.'@example.com',
            'password' => \password_hash('secret', \PASSWORD_DEFAULT),
            'enabled' => 1,
            'created_at' => new \DateTimeImmutable()->format('Y-m-d H:i:s'),
            'salt' => null,
            'roles' => $roles,
        ]);

        $id = (int) $connection->lastInsertId();
        $this->userIds[] = $id;

        return ['id' => $id, 'username' => $username];
    }

    private function login(KernelBrowser $client, string $username): string
    {
        $client->jsonRequest('POST', '/api/auth/login', [
            'username' => $username,
            'password' => 'secret',
        ]);

        static::assertResponseIsSuccessful();

        return $this->json($client)['token'];
    }

    /**
     * @return array<string, mixed>
     */
    private function json(KernelBrowser $client): array
    {
        return \json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
    }
}
