<?php

declare(strict_types=1);

namespace App\Tests\Controller\Api;

use App\Tests\WebTestCaseWapinet;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\Response;

final class NotificationControllerTest extends WebTestCaseWapinet
{
    /** @var list<int> */
    private array $userIds = [];

    protected function tearDown(): void
    {
        $connection = static::getContainer()->get(Connection::class);

        if ([] !== $this->userIds) {
            $connection->executeStatement('DELETE FROM api_token WHERE user_id IN (?)', [$this->userIds], [ArrayParameterType::INTEGER]);
            $connection->executeStatement('DELETE FROM user_friend WHERE user_id IN (?) OR friend_id IN (?)', [$this->userIds, $this->userIds], [ArrayParameterType::INTEGER, ArrayParameterType::INTEGER]);
            $connection->executeStatement('DELETE FROM `user` WHERE id IN (?)', [$this->userIds], [ArrayParameterType::INTEGER]);
        }

        parent::tearDown();
    }

    public function testNotificationsRequireAuthentication(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/notifications');
        static::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);

        $client->request('GET', '/api/notifications/unread-count');
        static::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);

        $client->request('POST', '/api/notifications/read-all');
        static::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);

        $client->request('POST', '/api/notifications/1/read');
        static::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testEmptyNotificationsList(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $headers = $this->auth($client, $user['username']);

        $client->request('GET', '/api/notifications', server: $headers);
        static::assertResponseIsSuccessful();
        $data = $this->json($client);
        static::assertSame([], $data['items']);
        static::assertSame(0, $data['total']);
        static::assertSame(1, $data['page']);
        static::assertSame(0, $data['unread']);
    }

    public function testFriendEventsCreateNotifications(): void
    {
        $client = static::createClient();
        $target = $this->createUser();
        $actor = $this->createUser();
        $targetHeaders = $this->auth($client, $target['username']);
        $actorHeaders = $this->auth($client, $actor['username']);

        $client->request('POST', '/api/users/'.$target['username'].'/friends', server: $actorHeaders);
        static::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);
        static::assertGreaterThanOrEqual(1, static::consumeQueuedMessages());

        $client->request('GET', '/api/notifications', server: $targetHeaders);
        static::assertResponseIsSuccessful();
        $notifications = $this->json($client);
        static::assertSame(1, $notifications['total']);
        static::assertSame(1, $notifications['unread']);
        static::assertSame('friend_add', $notifications['items'][0]['type']);
        static::assertSame($actor['username'], $notifications['items'][0]['actor']);
        static::assertSame('Новый друг', $notifications['items'][0]['subject']);
        static::assertSame('/user/profile/'.$actor['username'], $notifications['items'][0]['url']);
        static::assertNull($notifications['items'][0]['readAt']);

        $client->request('GET', '/api/notifications/unread-count', server: $targetHeaders);
        static::assertSame(['unread' => 1], $this->json($client));

        $notificationId = $notifications['items'][0]['id'];

        $client->request('POST', '/api/notifications/'.$notificationId.'/read', server: $actorHeaders);
        static::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $client->request('POST', '/api/notifications/'.$notificationId.'/read', server: $targetHeaders);
        static::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $client->request('GET', '/api/notifications/unread-count', server: $targetHeaders);
        static::assertSame(['unread' => 0], $this->json($client));

        $client->request('DELETE', '/api/users/'.$target['username'].'/friends', server: $actorHeaders);
        static::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);
        static::assertGreaterThanOrEqual(1, static::consumeQueuedMessages());

        $client->request('GET', '/api/notifications?unread=1', server: $targetHeaders);
        $unread = $this->json($client);
        static::assertSame(1, $unread['total']);
        static::assertSame('friend_delete', $unread['items'][0]['type']);
        static::assertSame('Удаление из друзей', $unread['items'][0]['subject']);
        static::assertSame($actor['username'], $unread['items'][0]['actor']);
        static::assertSame('/user/profile/'.$actor['username'], $unread['items'][0]['url']);

        $client->request('POST', '/api/notifications/read-all', server: $targetHeaders);
        static::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $client->request('GET', '/api/notifications', server: $targetHeaders);
        static::assertSame(0, $this->json($client)['unread']);
        static::assertSame(2, $this->json($client)['total']);

        $client->request('GET', '/api/notifications?unread=1', server: $targetHeaders);
        static::assertSame(0, $this->json($client)['total']);
    }

    /**
     * @return array{id: int, username: string}
     */
    private function createUser(): array
    {
        $connection = static::getContainer()->get(Connection::class);
        $username = 'notify_'.\bin2hex(\random_bytes(4));

        $connection->insert('user', [
            'username' => $username,
            'email' => $username.'@example.com',
            'password' => \password_hash('secret', \PASSWORD_DEFAULT),
            'enabled' => 1,
            'created_at' => new \DateTimeImmutable()->format('Y-m-d H:i:s'),
            'salt' => null,
            'roles' => null,
        ]);

        $id = (int) $connection->lastInsertId();
        $this->userIds[] = $id;

        return ['id' => $id, 'username' => $username];
    }

    /**
     * @return array<string, string>
     */
    private function auth(KernelBrowser $client, string $username): array
    {
        $client->jsonRequest('POST', '/api/auth/login', [
            'username' => $username,
            'password' => 'secret',
        ]);
        static::assertResponseIsSuccessful();

        return ['HTTP_AUTHORIZATION' => 'Bearer '.$this->json($client)['token']];
    }

    /**
     * @return array<string, mixed>
     */
    private function json(KernelBrowser $client): array
    {
        $data = \json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($data));

        return $data;
    }
}
