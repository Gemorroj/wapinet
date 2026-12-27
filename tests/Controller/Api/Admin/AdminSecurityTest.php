<?php

declare(strict_types=1);

namespace App\Tests\Controller\Api\Admin;

use App\Tests\WebTestCaseWapinet;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Response;

final class AdminSecurityTest extends WebTestCaseWapinet
{
    /** @var list<int> */
    private array $userIds = [];

    protected function tearDown(): void
    {
        if ([] !== $this->userIds) {
            $connection = static::getContainer()->get(Connection::class);
            $connection->executeStatement('DELETE FROM api_token WHERE user_id IN (?)', [$this->userIds], [ArrayParameterType::INTEGER]);
            $connection->executeStatement('DELETE FROM `user` WHERE id IN (?)', [$this->userIds], [ArrayParameterType::INTEGER]);
        }

        parent::tearDown();
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function adminEndpointsProvider(): iterable
    {
        yield 'monitoring' => ['GET', '/api/admin/monitoring/php'];
        yield 'news' => ['POST', '/api/admin/news'];
        yield 'users' => ['GET', '/api/admin/users'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('adminEndpointsProvider')]
    public function testAnonymousGetsUnauthorized(string $method, string $uri): void
    {
        $client = static::createClient();
        $client->request($method, $uri);

        static::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
        static::assertStringStartsWith(
            'application/problem+json',
            (string) $client->getResponse()->headers->get('Content-Type'),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('adminEndpointsProvider')]
    public function testRegularUserGetsForbidden(string $method, string $uri): void
    {
        $client = static::createClient();
        $connection = static::getContainer()->get(Connection::class);
        $username = 'api_admin_denied_'.\bin2hex(\random_bytes(4));

        $connection->insert('user', [
            'username' => $username,
            'email' => $username.'@example.com',
            'password' => \password_hash('secret', \PASSWORD_DEFAULT),
            'enabled' => 1,
            'created_at' => new \DateTimeImmutable()->format('Y-m-d H:i:s'),
            'salt' => null,
            'roles' => null,
        ]);
        $this->userIds[] = (int) $connection->lastInsertId();

        $client->jsonRequest('POST', '/api/auth/login', ['username' => $username, 'password' => 'secret']);
        static::assertResponseIsSuccessful();
        $token = \json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR)['token'];

        $client->request($method, $uri, server: ['HTTP_AUTHORIZATION' => 'Bearer '.$token]);

        static::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
        static::assertStringStartsWith(
            'application/problem+json',
            (string) $client->getResponse()->headers->get('Content-Type'),
        );
    }
}
