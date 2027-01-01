<?php

declare(strict_types=1);

namespace App\Tests\Controller\Api\Admin;

use App\Message\NewsEmailMessage;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Response;

final class NewsControllerTest extends AdminApiTestCase
{
    /** @var list<int> */
    private array $newsIds = [];

    protected function tearDown(): void
    {
        if ([] !== $this->newsIds) {
            $connection = static::getContainer()->get(Connection::class);

            foreach ($this->newsIds as $id) {
                $connection->delete('news', ['id' => $id]);
            }
        }

        parent::tearDown();
    }

    public function testAdminCanCreateUpdateAndDeleteNews(): void
    {
        [$client, $token] = $this->createAdminClient();
        $headers = ['HTTP_AUTHORIZATION' => 'Bearer '.$token];
        $subject = 'admin_news_'.\bin2hex(\random_bytes(4));

        $client->jsonRequest('POST', '/api/admin/news', ['subject' => $subject, 'body' => 'Body'], $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $created = $this->json($client);
        $id = (int) $created['id'];
        $this->newsIds[] = $id;

        static::assertSame($subject, $created['subject']);
        static::assertSame('Body', $created['body']);
        static::assertArrayNotHasKey('createdBy', $created);

        $client->jsonRequest('PATCH', '/api/admin/news/'.$id, ['subject' => $subject.'_updated', 'body' => 'Updated body'], $headers);
        static::assertResponseIsSuccessful();
        $updated = $this->json($client);
        static::assertSame($subject.'_updated', $updated['subject']);
        static::assertSame('Updated body', $updated['body']);

        $client->request('GET', '/api/news/'.$id);
        static::assertResponseIsSuccessful();
        static::assertSame('Updated body', $this->json($client)['body']);

        $client->request('GET', '/api/news');
        static::assertResponseIsSuccessful();
        static::assertSame($id, $this->json($client)['items'][0]['id']);

        $client->request('DELETE', '/api/admin/news/'.$id, server: $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $client->request('GET', '/api/news/'.$id);
        static::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testCreateValidatesRequiredFields(): void
    {
        [$client, $token] = $this->createAdminClient();
        $client->jsonRequest('POST', '/api/admin/news', [], ['HTTP_AUTHORIZATION' => 'Bearer '.$token]);

        static::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        static::assertStringStartsWith(
            'application/problem+json',
            (string) $client->getResponse()->headers->get('Content-Type'),
        );
    }

    public function testCreateQueuesNewsEmail(): void
    {
        [$client, $token] = $this->createAdminClient();
        $headers = ['HTTP_AUTHORIZATION' => 'Bearer '.$token];

        $client->jsonRequest('POST', '/api/admin/news', ['subject' => 'Рассылка '.\bin2hex(\random_bytes(3)), 'body' => 'Body'], $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $this->newsIds[] = (int) $this->json($client)['id'];

        static::assertQueuedMessageCount(1, 'async', NewsEmailMessage::class);
    }
}
