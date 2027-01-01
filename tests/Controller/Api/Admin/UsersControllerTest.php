<?php

declare(strict_types=1);

namespace App\Tests\Controller\Api\Admin;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

final class UsersControllerTest extends AdminApiTestCase
{
    public function testAdminCanListShowUpdateAndDeleteUser(): void
    {
        [$client, $token, $admin] = $this->createAdminClient();
        $headers = ['HTTP_AUTHORIZATION' => 'Bearer '.$token];
        $target = $this->createUser();

        $client->request('GET', '/api/admin/users?q='.\rawurlencode($target['username']), server: $headers);
        static::assertResponseIsSuccessful();
        $list = $this->json($client);
        static::assertSame($target['id'], $list['items'][0]['id']);
        static::assertFalse($list['items'][0]['admin']);
        static::assertTrue($list['items'][0]['enabled']);

        $client->request('GET', '/api/admin/users/'.$target['id'], server: $headers);
        static::assertResponseIsSuccessful();
        $shown = $this->json($client);
        static::assertSame($target['username'], $shown['username']);
        static::assertSame($target['username'].'@example.com', $shown['email']);
        static::assertNull($shown['birthday']);
        static::assertNull($shown['country']);
        static::assertNull($shown['vk']);

        $updatedEmail = $target['username'].'_new@example.com';
        $client->jsonRequest('PUT', '/api/admin/users/'.$target['id'], [
            'username' => $target['username'],
            'email' => $updatedEmail,
            'enabled' => false,
            'admin' => true,
            'sex' => 'f',
            'birthday' => '1990-05-06',
            'timezone' => 'Europe/Moscow',
            'country' => 'BY',
            'vk' => 'id123456789',
            'info' => 'About',
        ], $headers);
        static::assertResponseIsSuccessful();
        $updated = $this->json($client);
        static::assertSame($updatedEmail, $updated['email']);
        static::assertFalse($updated['enabled']);
        static::assertTrue($updated['admin']);
        static::assertSame('f', $updated['sex']);
        static::assertSame('1990-05-06', $updated['birthday']);
        static::assertSame('Europe/Moscow', $updated['timezone']);
        static::assertSame('BY', $updated['country']);
        static::assertSame('id123456789', $updated['vk']);
        static::assertSame('About', $updated['info']);

        $client->jsonRequest('PUT', '/api/admin/users/'.$admin['id'], [
            'username' => $admin['username'],
            'email' => $admin['username'].'@example.com',
            'enabled' => false,
            'admin' => true,
        ], $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        static::assertStringStartsWith(
            'application/problem+json',
            (string) $client->getResponse()->headers->get('Content-Type'),
        );

        $client->request('DELETE', '/api/admin/users/'.$admin['id'], server: $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);

        $client->request('DELETE', '/api/admin/users/'.$target['id'], server: $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $client->request('GET', '/api/admin/users/'.$target['id'], server: $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testDeletingUserRemovesFriendsNotificationsAndFiles(): void
    {
        [$client, $token, $admin] = $this->createAdminClient();
        $headers = ['HTTP_AUTHORIZATION' => 'Bearer '.$token];
        $target = $this->createUser();
        $targetToken = $this->login($client, $target['username']);
        $connection = static::getContainer()->get(Connection::class);
        $sourcePath = (string) \tempnam(\sys_get_temp_dir(), 'wapinet_admin_delete_');
        \file_put_contents($sourcePath, 'owned file content');
        $storedPath = null;

        try {
            $connection->insert('user_friend', [
                'user_id' => $target['id'],
                'friend_id' => $admin['id'],
                'created_at' => new \DateTimeImmutable()->format('Y-m-d H:i:s'),
            ]);
            $connection->insert('user_friend', [
                'user_id' => $admin['id'],
                'friend_id' => $target['id'],
                'created_at' => new \DateTimeImmutable()->format('Y-m-d H:i:s'),
            ]);
            $client->request('POST', '/api/files', ['description' => 'Owned file'], [
                'file' => new UploadedFile($sourcePath, 'owned.txt', 'text/plain', null, true),
            ], ['HTTP_AUTHORIZATION' => 'Bearer '.$targetToken]);
            static::assertResponseStatusCodeSame(Response::HTTP_CREATED);
            $file = $this->json($client);
            $storedPath = static::getContainer()->getParameter('kernel.project_dir').'/public'.$file['links']['url'];
            static::assertFileExists($storedPath);

            $connection->insert('notification', [
                'user_id' => $admin['id'],
                'type' => 'friend_file_add',
                'source_type' => 'file',
                'source_id' => $file['id'],
                'subject' => 'Файл: owned.txt',
                'url' => '/files/'.$file['id'],
                'created_at' => new \DateTimeImmutable()->format('Y-m-d H:i:s'),
            ]);

            $client->request('DELETE', '/api/admin/users/'.$target['id'], server: $headers);
            static::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

            static::assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM file WHERE id = ?', [$file['id']]));
            static::assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM user_friend WHERE user_id = ? OR friend_id = ?', [$target['id'], $target['id']]));
            static::assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM notification WHERE source_type = ? AND source_id = ?', ['file', $file['id']]));
            static::assertFileDoesNotExist($storedPath);
        } finally {
            @\unlink($sourcePath);

            if (null !== $storedPath && \is_file($storedPath)) {
                @\unlink($storedPath);
            }
        }
    }

    public function testDeletingUserRemovesOnlyItsSubscriber(): void
    {
        [$client, $token, $admin] = $this->createAdminClient();
        $headers = ['HTTP_AUTHORIZATION' => 'Bearer '.$token];
        $connection = static::getContainer()->get(Connection::class);

        $client->jsonRequest('PUT', '/api/users/subscriber', ['emailNews' => true], $headers);
        static::assertResponseIsSuccessful();
        $adminSubscriberId = (int) $connection->fetchOne('SELECT subscriber_id FROM `user` WHERE id = ?', [$admin['id']]);
        static::assertGreaterThan(0, $adminSubscriberId);

        $target = $this->createUser();
        $client->jsonRequest('PUT', '/api/users/subscriber', ['emailNews' => true], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$this->login($client, $target['username']),
        ]);
        static::assertResponseIsSuccessful();
        $targetSubscriberId = (int) $connection->fetchOne('SELECT subscriber_id FROM `user` WHERE id = ?', [$target['id']]);
        static::assertGreaterThan(0, $targetSubscriberId);
        static::assertNotSame($adminSubscriberId, $targetSubscriberId);

        $client->request('DELETE', '/api/admin/users/'.$target['id'], server: $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        static::assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM user_subscriber WHERE id = ?', [$targetSubscriberId]));
        static::assertSame(1, (int) $connection->fetchOne('SELECT COUNT(*) FROM user_subscriber WHERE id = ?', [$adminSubscriberId]));
    }

    public function testAdminCanChangeUserPassword(): void
    {
        [$client, $token] = $this->createAdminClient();
        $headers = ['HTTP_AUTHORIZATION' => 'Bearer '.$token];
        $target = $this->createUser();
        $oldToken = $this->login($client, $target['username']);

        $client->jsonRequest('PUT', '/api/admin/users/'.$target['id'], [
            'username' => $target['username'],
            'email' => $target['username'].'@example.com',
            'enabled' => true,
            'admin' => false,
            'password' => 'new-secret',
        ], $headers);
        static::assertResponseIsSuccessful();

        $client->request('GET', '/api/me', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$oldToken]);
        static::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);

        $client->jsonRequest('POST', '/api/auth/login', [
            'username' => $target['username'],
            'password' => 'new-secret',
        ]);
        static::assertResponseIsSuccessful();

        $client->jsonRequest('POST', '/api/auth/login', [
            'username' => $target['username'],
            'password' => 'secret',
        ]);
        static::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testUpdateWithoutPasswordKeepsPassword(): void
    {
        [$client, $token] = $this->createAdminClient();
        $headers = ['HTTP_AUTHORIZATION' => 'Bearer '.$token];
        $target = $this->createUser();

        $client->jsonRequest('PUT', '/api/admin/users/'.$target['id'], [
            'username' => $target['username'],
            'email' => $target['username'].'@example.com',
            'enabled' => true,
            'admin' => false,
        ], $headers);
        static::assertResponseIsSuccessful();

        $loginClient = $client;
        $loginClient->jsonRequest('POST', '/api/auth/login', [
            'username' => $target['username'],
            'password' => 'secret',
        ]);
        static::assertResponseIsSuccessful();
    }

    public function testUpdateTreatsEmptyPasswordAsUnchanged(): void
    {
        [$client, $token] = $this->createAdminClient();
        $headers = ['HTTP_AUTHORIZATION' => 'Bearer '.$token];
        $target = $this->createUser();

        $client->jsonRequest('PUT', '/api/admin/users/'.$target['id'], [
            'username' => $target['username'],
            'email' => $target['username'].'@example.com',
            'enabled' => true,
            'admin' => false,
            'password' => '',
        ], $headers);
        static::assertResponseIsSuccessful();

        $client->jsonRequest('POST', '/api/auth/login', [
            'username' => $target['username'],
            'password' => 'secret',
        ]);
        static::assertResponseIsSuccessful();
    }

    public function testUpdateRejectsDuplicateUsernameAndEmail(): void
    {
        [$client, $token] = $this->createAdminClient();
        $headers = ['HTTP_AUTHORIZATION' => 'Bearer '.$token];
        $target = $this->createUser();
        $other = $this->createUser();
        $payload = [
            'username' => $target['username'],
            'email' => $target['username'].'@example.com',
            'enabled' => true,
            'admin' => false,
        ];

        $client->jsonRequest('PUT', '/api/admin/users/'.$target['id'], ['username' => $other['username']] + $payload, $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_CONFLICT);

        $client->jsonRequest('PUT', '/api/admin/users/'.$target['id'], ['email' => $other['username'].'@example.com'] + $payload, $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_CONFLICT);
    }

    public function testUpdateValidatesFields(): void
    {
        [$client, $token] = $this->createAdminClient();
        $target = $this->createUser();

        $client->jsonRequest('PUT', '/api/admin/users/'.$target['id'], [
            'username' => $target['username'],
            'email' => 'not-an-email',
            'enabled' => true,
            'admin' => false,
        ], ['HTTP_AUTHORIZATION' => 'Bearer '.$token]);

        static::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
