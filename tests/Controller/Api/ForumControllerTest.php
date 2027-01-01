<?php

declare(strict_types=1);

namespace App\Tests\Controller\Api;

use App\Entity\ForumAttachment;
use App\Tests\WebTestCaseWapinet;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

final class ForumControllerTest extends WebTestCaseWapinet
{
    /** @var list<int> */
    private array $forumIds = [];

    /** @var list<int> */
    private array $topicIds = [];

    /** @var list<int> */
    private array $attachmentIds = [];

    /** @var list<int> */
    private array $userIds = [];

    /** @var list<string> */
    private array $temporaryFiles = [];

    protected function tearDown(): void
    {
        $container = static::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);

        if ([] !== $this->attachmentIds) {
            $attachments = $entityManager->getRepository(ForumAttachment::class)->findBy(['id' => $this->attachmentIds]);

            foreach ($attachments as $attachment) {
                $entityManager->remove($attachment);
            }

            $entityManager->flush();
        }

        $connection = $container->get(Connection::class);

        if ([] !== $this->topicIds) {
            $connection->executeStatement('DELETE FROM forum_topic WHERE id IN (?)', [$this->topicIds], [ArrayParameterType::INTEGER]);
        }

        if ([] !== $this->forumIds) {
            $connection->executeStatement('DELETE FROM forum WHERE id IN (?)', [$this->forumIds], [ArrayParameterType::INTEGER]);
        }

        if ([] !== $this->userIds) {
            $connection->executeStatement('DELETE FROM api_token WHERE user_id IN (?)', [$this->userIds], [ArrayParameterType::INTEGER]);
            $connection->executeStatement('DELETE FROM `user` WHERE id IN (?)', [$this->userIds], [ArrayParameterType::INTEGER]);
        }

        foreach ($this->temporaryFiles as $temporaryFile) {
            if (\is_file($temporaryFile)) {
                \unlink($temporaryFile);
            }
        }

        parent::tearDown();
    }

    public function testPublicReadingAndPostingFlow(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $other = $this->createUser();
        $forumId = $this->createForum('PHP');
        $this->forumIds[] = $forumId;

        $client->request('GET', '/api/forum/forums');
        static::assertResponseIsSuccessful();
        $forums = $this->json($client)['items'];
        $forumRow = $this->row($forums, 'id', $forumId);
        static::assertStringStartsWith('PHP ', (string) $forumRow['name']);

        $client->jsonRequest('POST', '/api/forum/topics', [
            'forumId' => $forumId,
            'subject' => 'Тема форума',
            'message' => '[b]Привет[/b]',
        ]);
        static::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);

        $headers = $this->auth($client, $user['username']);
        $client->jsonRequest('POST', '/api/forum/topics', [
            'forumId' => $forumId,
            'subject' => 'Тема форума',
            'message' => '[b]Привет[/b]',
        ], $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $topic = $this->json($client);
        $this->topicIds[] = (int) $topic['id'];
        static::assertSame('Тема форума', $topic['subject']);
        static::assertSame($user['username'], $topic['user']['username']);
        static::assertTrue($topic['subscribed']);

        $client->request('GET', '/api/forum/forums');
        static::assertResponseIsSuccessful();
        $forumRow = $this->row($this->json($client)['items'], 'id', $forumId);
        static::assertSame(1, $forumRow['topics']);
        static::assertSame(1, $forumRow['posts']);
        static::assertIsString($forumRow['lastPostAt']);

        $client->request('GET', '/api/forum/forums/'.$forumId.'/topics');
        static::assertResponseIsSuccessful();
        $topics = $this->json($client);
        static::assertSame(1, $topics['total']);
        static::assertSame($topic['id'], $topics['items'][0]['id']);

        $client->request('GET', '/api/forum/topics/'.$topic['id']);
        static::assertResponseIsSuccessful();
        $detail = $this->json($client);
        static::assertSame($topic['id'], $detail['topic']['id']);
        static::assertSame(0, $detail['topic']['replies']);
        static::assertSame(1, $detail['posts']['total']);
        static::assertSame('[b]Привет[/b]', $detail['posts']['items'][0]['message']);
        static::assertStringContainsString('gravatar.com/avatar/', $detail['posts']['items'][0]['avatarUrl']);
        static::assertArrayHasKey('isOnline', $detail['posts']['items'][0]);
        static::assertStringContainsString('<strong', $detail['posts']['items'][0]['messageHtml']);
        static::assertFalse($detail['posts']['items'][0]['canEdit']);
        static::assertFalse($detail['posts']['items'][0]['canDelete']);
        $firstPostId = (int) $detail['posts']['items'][0]['id'];
        static::assertSame($firstPostId, $detail['topic']['lastPostId']);

        $client->request('GET', '/api/forum/topics/'.$topic['id'], server: $headers);
        static::assertTrue($this->json($client)['posts']['items'][0]['canEdit']);

        $otherHeaders = $this->auth($client, $other['username']);
        $client->jsonRequest('POST', '/api/forum/topics/'.$topic['id'].'/posts', ['message' => 'Ответ'], $otherHeaders);
        static::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $reply = $this->json($client);
        static::assertSame($other['username'], $reply['user']['username']);
        static::assertTrue($reply['canEdit']);

        $client->jsonRequest('PATCH', '/api/forum/posts/'.$reply['id'], ['message' => 'Чужое изменение'], $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);

        $client->jsonRequest('PATCH', '/api/forum/posts/'.$reply['id'], ['message' => 'Исправлено'], $otherHeaders);
        static::assertResponseIsSuccessful();
        static::assertSame('Исправлено', $this->json($client)['message']);

        $client->request('DELETE', '/api/forum/posts/'.$reply['id'], server: $otherHeaders);
        static::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $client->request('GET', '/api/forum/topics/'.$topic['id']);
        static::assertSame(1, $this->json($client)['posts']['total']);

        $client->jsonRequest('DELETE', '/api/forum/posts/'.$firstPostId, [], $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $client->request('GET', '/api/forum/topics/'.$topic['id']);
        static::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testTopicCanResolvePageByPostId(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $forumId = $this->createForum('PHP');
        $this->forumIds[] = $forumId;
        $topicId = $this->createTopic($forumId, $user['id'], 'Пагинация', 'Первый пост');
        $connection = static::getContainer()->get(Connection::class);
        $now = new \DateTimeImmutable()->format('Y-m-d H:i:s');

        for ($i = 0; $i < 12; ++$i) {
            $connection->insert('forum_post', [
                'topic_id' => $topicId,
                'user_id' => $user['id'],
                'message' => 'Пост '.$i,
                'created_at' => $now,
            ]);
        }

        $targetPostId = (int) $connection->fetchOne(
            'SELECT id FROM forum_post WHERE topic_id = ? AND message = ?',
            [$topicId, 'Пост 11'],
        );

        $client->request('GET', '/api/forum/topics/'.$topicId.'?post='.$targetPostId);
        static::assertResponseIsSuccessful();
        $detail = $this->json($client);
        static::assertSame(2, $detail['posts']['page']);
        static::assertContains($targetPostId, \array_column($detail['posts']['items'], 'id'));

        $client->request('GET', '/api/forum/topics/'.$topicId.'?post='.$targetPostId.'&page=1');
        static::assertResponseIsSuccessful();
        static::assertSame(2, $this->json($client)['posts']['page']);
    }

    public function testTopicViewsIncrementOnRead(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $forumId = $this->createForum('PHP');
        $this->forumIds[] = $forumId;
        $topicId = $this->createTopic($forumId, $user['id'], 'Просмотры', 'Текст');

        $client->request('GET', '/api/forum/topics/'.$topicId);
        static::assertResponseIsSuccessful();
        static::assertSame(1, $this->json($client)['topic']['views']);

        $client->request('GET', '/api/forum/topics/'.$topicId);
        static::assertResponseIsSuccessful();
        static::assertSame(2, $this->json($client)['topic']['views']);
    }

    public function testCannotDeleteFirstPostWhenTopicHasReplies(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $headers = $this->auth($client, $user['username']);
        $forumId = $this->createForum('PHP');
        $this->forumIds[] = $forumId;
        $topicId = $this->createTopic($forumId, $user['id'], 'Тема с ответом', 'Первый пост');
        $firstPostId = $this->firstPostId($topicId);

        $client->jsonRequest('POST', '/api/forum/topics/'.$topicId.'/posts', ['message' => 'Ответ'], $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $client->request('DELETE', '/api/forum/posts/'.$firstPostId, server: $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);

        $client->request('GET', '/api/forum/topics/'.$topicId);
        static::assertResponseIsSuccessful();
        static::assertSame(2, $this->json($client)['posts']['total']);
    }

    public function testAttachmentsAreUploadedDownloadedAndDeleted(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $headers = $this->auth($client, $user['username']);
        $forumId = $this->createForum('SQL');
        $this->forumIds[] = $forumId;

        $topicId = $this->createTopic($forumId, $user['id'], 'Вложения', 'Пост с файлом');
        $postId = $this->firstPostId($topicId);

        $client->request('POST', '/api/forum/posts/'.$postId.'/attachments', [], [
            'file' => $this->uploadedFile('notes.txt', 'attachment content', 'text/plain'),
        ], $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $attachment = $this->json($client);
        $this->attachmentIds[] = (int) $attachment['id'];
        static::assertSame('notes.txt', $attachment['originalName']);
        static::assertSame('/api/forum/attachments/'.$attachment['id'].'/download', $attachment['url']);
        static::assertNull($attachment['previewUrl']);

        $client->request('GET', $attachment['url']);
        static::assertResponseIsSuccessful();
        $response = $client->getResponse();
        static::assertInstanceOf(\Symfony\Component\HttpFoundation\BinaryFileResponse::class, $response);
        static::assertSame('attachment content', (string) \file_get_contents($response->getFile()->getPathname()));
        static::assertStringContainsString('notes.txt', (string) $response->headers->get('Content-Disposition'));

        $client->request('GET', '/api/forum/topics/'.$topicId);
        static::assertSame(1, $this->json($client)['posts']['items'][0]['attachments'][0]['downloads']);

        $client->request('POST', '/api/forum/posts/'.$postId.'/attachments', [], [
            'file' => $this->uploadedFile('cover.jpg', (string) \file_get_contents(__DIR__.'/../../fixtures/audio/cover.jpg'), 'image/jpeg'),
        ], $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $image = $this->json($client);
        $this->attachmentIds[] = (int) $image['id'];
        static::assertSame('/api/forum/attachments/'.$image['id'].'/preview', $image['previewUrl']);

        $client->request('GET', $image['previewUrl']);
        static::assertResponseIsSuccessful();
        static::assertStringStartsWith('image/', (string) $client->getResponse()->headers->get('Content-Type'));

        $client->request('DELETE', '/api/forum/posts/'.$postId, server: $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);
        $this->attachmentIds = [];
    }

    public function testSvgAttachmentIsNotPreviewedInline(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $headers = $this->auth($client, $user['username']);
        $forumId = $this->createForum('PHP');
        $this->forumIds[] = $forumId;
        $postId = $this->firstPostId($this->createTopic($forumId, $user['id'], 'SVG', 'Текст'));

        $client->request('POST', '/api/forum/posts/'.$postId.'/attachments', [], [
            'file' => $this->uploadedFile('image.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'image/svg+xml'),
        ], $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $attachment = $this->json($client);
        $this->attachmentIds[] = (int) $attachment['id'];
        static::assertNull($attachment['previewUrl']);

        $client->request('GET', '/api/forum/attachments/'.$attachment['id'].'/preview');
        static::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testAttachmentUploadValidatesSource(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $headers = $this->auth($client, $user['username']);
        $forumId = $this->createForum('SQL');
        $this->forumIds[] = $forumId;
        $postId = $this->firstPostId($this->createTopic($forumId, $user['id'], 'Валидация вложения', 'Текст'));

        $client->request('POST', '/api/forum/posts/'.$postId.'/attachments', [], [], $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);

        $client->request('POST', '/api/forum/posts/'.$postId.'/attachments', ['url' => 'https://example.com/file.txt'], [
            'file' => $this->uploadedFile('note.txt', 'content', 'text/plain'),
        ], $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function testAttachmentLimitIsEnforced(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $headers = $this->auth($client, $user['username']);
        $forumId = $this->createForum('SQL');
        $this->forumIds[] = $forumId;
        $postId = $this->firstPostId($this->createTopic($forumId, $user['id'], 'Лимит вложений', 'Текст'));

        for ($i = 1; $i <= 5; ++$i) {
            $client->request('POST', '/api/forum/posts/'.$postId.'/attachments', [], [
                'file' => $this->uploadedFile('file-'.$i.'.txt', 'content '.$i, 'text/plain'),
            ], $headers);
            static::assertResponseStatusCodeSame(Response::HTTP_CREATED);
            $this->attachmentIds[] = (int) $this->json($client)['id'];
        }

        $client->request('POST', '/api/forum/posts/'.$postId.'/attachments', [], [
            'file' => $this->uploadedFile('over-limit.txt', 'content 6', 'text/plain'),
        ], $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        static::assertSame(5, (int) static::getContainer()->get(Connection::class)->fetchOne(
            'SELECT COUNT(*) FROM forum_attachment WHERE post_id = ?',
            [$postId],
        ));
    }

    public function testAdminModerationAndForumManagement(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $admin = $this->createUser('ROLE_ADMIN');
        $userHeaders = $this->auth($client, $user['username']);
        $adminHeaders = $this->auth($client, $admin['username']);
        $forumId = $this->createForum('HTML');
        $otherForumId = $this->createForum('CSS');
        $this->forumIds[] = $forumId;
        $this->forumIds[] = $otherForumId;

        $client->jsonRequest('POST', '/api/admin/forum/forums', ['name' => 'Запрещено', 'position' => 1], $userHeaders);
        static::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);

        $client->jsonRequest('POST', '/api/admin/forum/forums', [
            'name' => 'JavaScript',
            'description' => 'JS',
            'position' => 5,
        ], $adminHeaders);
        static::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $createdForum = $this->json($client);
        $this->forumIds[] = (int) $createdForum['id'];

        $client->jsonRequest('PATCH', '/api/admin/forum/forums/'.$createdForum['id'], [
            'name' => 'JS',
            'description' => 'JavaScript',
            'position' => 6,
        ], $adminHeaders);
        static::assertResponseIsSuccessful();
        static::assertSame('JS', $this->json($client)['name']);

        $topicId = $this->createTopic($forumId, $user['id'], 'Тема модерации', 'Текст');
        $postId = $this->firstPostId($topicId);

        $client->request('PUT', '/api/forum/topics/'.$topicId.'/subscription', server: $adminHeaders);
        static::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $client->jsonRequest('PATCH', '/api/admin/forum/topics/'.$topicId, [
            'closed' => true,
            'sticky' => true,
            'forumId' => $otherForumId,
        ], $adminHeaders);
        static::assertResponseIsSuccessful();
        $moderated = $this->json($client);
        static::assertTrue($moderated['closed']);
        static::assertTrue($moderated['sticky']);
        static::assertTrue($moderated['subscribed']);
        static::assertSame($otherForumId, $moderated['forumId']);

        $client->jsonRequest('POST', '/api/forum/topics/'.$topicId.'/posts', ['message' => 'Нельзя'], $userHeaders);
        static::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);

        $client->jsonRequest('PATCH', '/api/forum/posts/'.$postId, ['message' => 'Админ исправил'], $adminHeaders);
        static::assertResponseIsSuccessful();
        static::assertSame('Админ исправил', $this->json($client)['message']);

        $client->request('DELETE', '/api/admin/forum/topics/'.$topicId, server: $adminHeaders);
        static::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $client->request('GET', '/api/forum/topics/'.$topicId);
        static::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $client->request('DELETE', '/api/admin/forum/forums/'.$createdForum['id'], server: $adminHeaders);
        static::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);
    }

    public function testAdminCanReorderForums(): void
    {
        $client = static::createClient();
        $admin = $this->createUser('ROLE_ADMIN');
        $headers = $this->auth($client, $admin['username']);

        $client->jsonRequest('POST', '/api/admin/forum/forums', ['name' => 'Первый'], $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $first = $this->json($client);
        $this->forumIds[] = (int) $first['id'];

        $client->jsonRequest('POST', '/api/admin/forum/forums', ['name' => 'Второй'], $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $second = $this->json($client);
        $this->forumIds[] = (int) $second['id'];
        static::assertGreaterThan($first['position'], $second['position']);

        $client->jsonRequest('PUT', '/api/admin/forum/forums/order', ['ids' => [$second['id'], $first['id']]], $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $client->request('GET', '/api/forum/forums');
        static::assertResponseIsSuccessful();
        $ids = \array_column($this->json($client)['items'], 'id');
        $firstPosition = \array_search($first['id'], $ids, true);
        $secondPosition = \array_search($second['id'], $ids, true);
        static::assertIsInt($firstPosition);
        static::assertIsInt($secondPosition);
        static::assertLessThan($firstPosition, $secondPosition);

        $client->jsonRequest('PUT', '/api/admin/forum/forums/order', ['ids' => []], $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);

        $client->jsonRequest('PUT', '/api/admin/forum/forums/order', ['ids' => [999999]], $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function testSearchWithoutQueryReturnsEmptyPage(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/forum/search');

        static::assertResponseIsSuccessful();
        static::assertSame(0, $this->json($client)['total']);
    }

    public function testSubscriptionsTrackNewPostsAndMarkThemRead(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $other = $this->createUser();
        $headers = $this->auth($client, $user['username']);
        $otherHeaders = $this->auth($client, $other['username']);
        $forumId = $this->createForum('PHP');
        $this->forumIds[] = $forumId;
        $topicId = $this->createTopic($forumId, $other['id'], 'Подписка', 'Первый пост');
        $otherTopicId = $this->createTopic($forumId, $other['id'], 'Другая тема', 'Первый пост');
        $connection = static::getContainer()->get(Connection::class);

        $client->request('PUT', '/api/forum/topics/'.$topicId.'/subscription');
        static::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);

        $client->request('GET', '/api/forum/subscriptions');
        static::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);

        $client->request('PUT', '/api/forum/topics/'.$topicId.'/subscription', server: $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $client->request('PUT', '/api/forum/topics/'.$topicId.'/subscription', server: $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);
        static::assertSame(1, (int) $connection->fetchOne(
            'SELECT COUNT(*) FROM forum_subscription WHERE user_id = ? AND topic_id = ?',
            [$user['id'], $topicId],
        ));

        $client->request('GET', '/api/forum/topics/'.$topicId);
        static::assertFalse($this->json($client)['topic']['subscribed']);

        $client->request('GET', '/api/forum/topics/'.$topicId, server: $headers);
        static::assertResponseIsSuccessful();
        static::assertTrue($this->json($client)['topic']['subscribed']);

        $client->request('GET', '/api/forum/forums/'.$forumId.'/topics', server: $headers);
        static::assertResponseIsSuccessful();
        $topics = $this->json($client)['items'];
        static::assertTrue($this->row($topics, 'id', $topicId)['subscribed']);
        static::assertFalse($this->row($topics, 'id', $otherTopicId)['subscribed']);

        $client->request('GET', '/api/forum/subscriptions', server: $headers);
        static::assertResponseIsSuccessful();
        $subscriptions = $this->json($client);
        static::assertSame(1, $subscriptions['total']);
        static::assertSame($topicId, $subscriptions['items'][0]['id']);
        static::assertTrue($subscriptions['items'][0]['subscribed']);
        static::assertFalse($subscriptions['items'][0]['hasNew']);

        $client->request('GET', '/api/notifications/unread-count', server: $headers);
        $this->assertUnreadCount($client, 0);

        $client->jsonRequest('POST', '/api/forum/topics/'.$topicId.'/posts', ['message' => 'Ответ'], $otherHeaders);
        static::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        static::assertSame(1, static::consumeQueuedMessages());

        $client->request('GET', '/api/notifications/unread-count', server: $headers);
        $this->assertUnreadCount($client, 1);

        $client->request('GET', '/api/notifications', server: $headers);
        static::assertResponseIsSuccessful();
        $notifications = $this->json($client);
        static::assertSame(1, $notifications['total']);
        static::assertSame(1, $notifications['unread']);
        static::assertSame('forum_reply', $notifications['items'][0]['type']);
        static::assertSame($other['username'], $notifications['items'][0]['actor']);
        static::assertSame('Ответ в теме «Подписка»', $notifications['items'][0]['subject']);
        static::assertStringStartsWith('/forum/topic/'.$topicId, $notifications['items'][0]['url']);
        static::assertNull($notifications['items'][0]['readAt']);
        $notificationId = $notifications['items'][0]['id'];

        $client->request('GET', '/api/forum/subscriptions', server: $headers);
        static::assertResponseIsSuccessful();
        $subscriptions = $this->json($client);
        static::assertTrue($subscriptions['items'][0]['hasNew']);

        // Opening the topic marks its forum notification as read.
        $client->request('GET', '/api/forum/topics/'.$topicId, server: $headers);
        static::assertResponseIsSuccessful();
        static::assertTrue($this->json($client)['topic']['subscribed']);

        $client->request('GET', '/api/forum/subscriptions', server: $headers);
        $subscriptions = $this->json($client);
        static::assertFalse($subscriptions['items'][0]['hasNew']);

        $client->request('GET', '/api/notifications', server: $headers);
        static::assertNotNull($this->json($client)['items'][0]['readAt']);

        // A second reply updates the same notification row instead of adding a new one.
        $client->jsonRequest('POST', '/api/forum/topics/'.$topicId.'/posts', ['message' => 'Второй ответ'], $otherHeaders);
        static::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        static::consumeQueuedMessages();

        $client->request('GET', '/api/notifications?unread=1', server: $headers);
        $unread = $this->json($client);
        static::assertSame(1, $unread['total']);
        static::assertSame($notificationId, $unread['items'][0]['id']);
        static::assertNull($unread['items'][0]['readAt']);

        $client->request('GET', '/api/notifications', server: $headers);
        static::assertSame(1, $this->json($client)['total']);

        $client->request('POST', '/api/notifications/'.$notificationId.'/read', server: $otherHeaders);
        static::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $client->request('POST', '/api/notifications/'.$notificationId.'/read', server: $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $client->request('GET', '/api/notifications/unread-count', server: $headers);
        $this->assertUnreadCount($client, 0);

        $client->jsonRequest('POST', '/api/forum/topics/'.$topicId.'/posts', ['message' => 'Третий ответ'], $otherHeaders);
        static::consumeQueuedMessages();
        $connection->insert('notification', [
            'user_id' => $user['id'],
            'type' => 'friend_add',
            'source_type' => 'user',
            'source_id' => $other['id'],
            'dedupe_key' => null,
            'subject' => 'Событие сайта',
            'url' => '/user/profile/'.$other['username'],
            'created_at' => new \DateTimeImmutable()->format('Y-m-d H:i:s'),
            'read_at' => null,
        ]);

        $client->request('GET', '/api/notifications?unread=1', server: $headers);
        $unread = $this->json($client);
        static::assertSame(2, $unread['total']);

        $client->request('POST', '/api/notifications/read-all', server: $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $client->request('GET', '/api/notifications?unread=1', server: $headers);
        $unread = $this->json($client);
        static::assertSame(0, $unread['total']);

        $client->request('DELETE', '/api/forum/topics/'.$topicId.'/subscription', server: $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $client->request('DELETE', '/api/forum/topics/'.$topicId.'/subscription', server: $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $client->request('GET', '/api/forum/subscriptions', server: $headers);
        static::assertSame(0, $this->json($client)['total']);

        $client->request('GET', '/api/notifications', server: $headers);
        $types = \array_column($this->json($client)['items'], 'type');
        static::assertNotContains('forum_reply', $types);
    }

    public function testTopicCreationAndReplyAutoSubscribeAuthor(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $other = $this->createUser();
        $headers = $this->auth($client, $user['username']);
        $otherHeaders = $this->auth($client, $other['username']);
        $forumId = $this->createForum('PHP');
        $this->forumIds[] = $forumId;

        $client->jsonRequest('POST', '/api/forum/topics', [
            'forumId' => $forumId,
            'subject' => 'Автоподписка',
            'message' => 'Первый пост',
        ], $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $topicId = (int) $this->json($client)['id'];
        $this->topicIds[] = $topicId;

        $connection = static::getContainer()->get(Connection::class);
        static::assertSame(1, (int) $connection->fetchOne(
            'SELECT COUNT(*) FROM forum_subscription WHERE user_id = ? AND topic_id = ?',
            [$user['id'], $topicId],
        ));

        $client->jsonRequest('POST', '/api/forum/topics/'.$topicId.'/posts', ['message' => 'Ответ автора'], $headers);
        static::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        static::consumeQueuedMessages();

        $client->request('GET', '/api/notifications?unread=1', server: $headers);
        static::assertSame(0, $this->json($client)['total']);

        $client->jsonRequest('POST', '/api/forum/topics/'.$topicId.'/posts', ['message' => 'Ответ другого'], $otherHeaders);
        static::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        static::consumeQueuedMessages();

        static::assertSame(1, (int) $connection->fetchOne(
            'SELECT COUNT(*) FROM forum_subscription WHERE user_id = ? AND topic_id = ?',
            [$other['id'], $topicId],
        ));

        $client->request('GET', '/api/notifications?unread=1', server: $headers);
        static::assertSame(1, $this->json($client)['total']);

        $client->request('GET', '/api/notifications?unread=1', server: $otherHeaders);
        static::assertSame(0, $this->json($client)['total']);
    }

    private function createForum(string $name): int
    {
        $connection = static::getContainer()->get(Connection::class);
        $connection->insert('forum', [
            'name' => $name.' '.\bin2hex(\random_bytes(3)),
            'position' => 0,
        ]);

        return (int) $connection->lastInsertId();
    }

    private function createTopic(int $forumId, int $userId, string $subject, string $message): int
    {
        $connection = static::getContainer()->get(Connection::class);
        $now = new \DateTimeImmutable()->format('Y-m-d H:i:s');
        $connection->insert('forum_topic', [
            'forum_id' => $forumId,
            'user_id' => $userId,
            'subject' => $subject,
            'created_at' => $now,
            'last_post_at' => $now,
            'closed' => 0,
            'sticky' => 0,
            'views' => 0,
        ]);
        $topicId = (int) $connection->lastInsertId();
        $this->topicIds[] = $topicId;
        $connection->insert('forum_post', [
            'topic_id' => $topicId,
            'user_id' => $userId,
            'message' => $message,
            'created_at' => $now,
        ]);

        return $topicId;
    }

    private function firstPostId(int $topicId): int
    {
        return (int) static::getContainer()->get(Connection::class)->fetchOne(
            'SELECT id FROM forum_post WHERE topic_id = ? ORDER BY id ASC LIMIT 1',
            [$topicId],
        );
    }

    /**
     * @return array{id: int, username: string}
     */
    private function createUser(?string $roles = null): array
    {
        $connection = static::getContainer()->get(Connection::class);
        $username = 'forum_'.\bin2hex(\random_bytes(4));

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

    /**
     * @return array<string, string>
     */
    private function auth(KernelBrowser $client, string $username): array
    {
        $client->jsonRequest('POST', '/api/auth/login', [
            'username' => $username,
            'password' => 'secret',
        ]);

        $token = $this->json($client)['token'];

        return ['HTTP_AUTHORIZATION' => 'Bearer '.$token];
    }

    private function uploadedFile(string $name, string $content, string $mime): UploadedFile
    {
        $path = (string) \tempnam(\sys_get_temp_dir(), 'wapinet_forum_');
        \file_put_contents($path, $content);
        $this->temporaryFiles[] = $path;

        return new UploadedFile($path, $name, $mime, null, true);
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array<string, mixed>
     */
    private function row(array $rows, string $key, int $value): array
    {
        foreach ($rows as $row) {
            if (($row[$key] ?? null) === $value) {
                return $row;
            }
        }

        static::fail(\sprintf('Row with %s=%d not found.', $key, $value));
    }

    private function assertUnreadCount(KernelBrowser $client, int $expected): void
    {
        static::assertSame(['unread' => $expected], $this->json($client));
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
