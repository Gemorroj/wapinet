<?php

declare(strict_types=1);

namespace App\Tests\Controller\Api\Admin;

use App\Tests\WebTestCaseWapinet;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

abstract class AdminApiTestCase extends WebTestCaseWapinet
{
    /** @var list<int> */
    private array $userIds = [];

    protected function tearDown(): void
    {
        if ([] !== $this->userIds) {
            $connection = static::getContainer()->get(Connection::class);
            $subscriberIds = $connection->fetchFirstColumn(
                'SELECT subscriber_id FROM `user` WHERE id IN (?) AND subscriber_id IS NOT NULL',
                [$this->userIds],
                [ArrayParameterType::INTEGER],
            );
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

            if ([] !== $subscriberIds) {
                $connection->executeStatement(
                    'DELETE FROM user_subscriber WHERE id IN (?)',
                    [$subscriberIds],
                    [ArrayParameterType::INTEGER],
                );
            }
        }

        parent::tearDown();
    }

    /**
     * @return array{id: int, username: string}
     */
    protected function createUser(?string $roles = null, bool $enabled = true): array
    {
        $connection = static::getContainer()->get(Connection::class);
        $username = 'api_admin_'.\bin2hex(\random_bytes(4));

        $connection->insert('user', [
            'username' => $username,
            'email' => $username.'@example.com',
            'password' => \password_hash('secret', \PASSWORD_DEFAULT),
            'enabled' => $enabled ? 1 : 0,
            'created_at' => new \DateTimeImmutable()->format('Y-m-d H:i:s'),
            'salt' => null,
            'roles' => $roles,
        ]);

        $id = (int) $connection->lastInsertId();
        $this->userIds[] = $id;

        return ['id' => $id, 'username' => $username];
    }

    protected function createAdminClient(): array
    {
        $client = static::createClient();
        $admin = $this->createUser('ROLE_ADMIN');
        $token = $this->login($client, $admin['username']);

        return [$client, $token, $admin];
    }

    protected function login(KernelBrowser $client, string $username): string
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
    protected function json(KernelBrowser $client): array
    {
        return \json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
    }
}
