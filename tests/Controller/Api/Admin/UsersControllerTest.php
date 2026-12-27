<?php

declare(strict_types=1);

namespace App\Tests\Controller\Api\Admin;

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
