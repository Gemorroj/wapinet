<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Command\UsersDeleteInactiveCommand;
use App\Repository\NotificationRepository;
use App\Repository\UserRepository;
use App\Tests\WebTestCaseWapinet;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class UsersDeleteInactiveCommandTest extends WebTestCaseWapinet
{
    private const string LIFETIME = '1000 years';

    /** @var list<int> */
    private array $userIds = [];

    /** @var list<int> */
    private array $forumIds = [];

    /** @var list<int> */
    private array $topicIds = [];

    /** @var list<int> */
    private array $subscriberIds = [];

    public function testDefaultLifetimeIsThreeYears(): void
    {
        static::createClient();
        $command = $this->createCommand(static::getContainer());

        static::assertSame('3 years', $command->getDefinition()->getArgument('lifetime')->getDefault());
    }

    public function testDeletesOnlyOldUsersWithoutAnyActivity(): void
    {
        static::createClient();
        $container = static::getContainer();
        $connection = $container->get(Connection::class);

        try {
            $now = new \DateTimeImmutable();
            $old = $now->modify('-1005 years')->format('Y-m-d H:i:s');
            $new = $now->modify('-995 years')->format('Y-m-d H:i:s');

            $connection->insert('user_subscriber', ['email_news' => 1]);
            $subscriberId = (int) $connection->lastInsertId();
            $this->subscriberIds[] = $subscriberId;

            $deletedIds = [
                $this->insertUser($connection, $old, $old, $old),
                $this->insertUser($connection, $old, null, null, $subscriberId),
            ];
            $keptIds = [
                'recent created' => $this->insertUser($connection, $new, $old, $old),
                'recent updated' => $this->insertUser($connection, $old, $new, $old),
                'recent activity' => $this->insertUser($connection, $old, $old, $new),
                'admin' => $this->insertUser($connection, $old, $old, $old, roles: 'ROLE_ADMIN'),
            ];

            $connection->insert('forum', [
                'name' => 'Inactive users test '.$this->suffix(),
                'description' => null,
                'position' => 0,
            ]);
            $forumId = (int) $connection->lastInsertId();
            $this->forumIds[] = $forumId;

            $topicUserId = $this->insertUser($connection, $old, $old, $old);
            $keptIds['forum topic'] = $topicUserId;
            $connection->insert('forum_topic', [
                'forum_id' => $forumId,
                'user_id' => $topicUserId,
                'subject' => 'Topic '.$this->suffix(),
                'created_at' => $old,
                'last_post_at' => $old,
                'closed' => 0,
                'sticky' => 0,
                'views' => 0,
            ]);
            $topicId = (int) $connection->lastInsertId();
            $this->topicIds[] = $topicId;

            $postUserId = $this->insertUser($connection, $old, $old, $old);
            $keptIds['forum post'] = $postUserId;
            $connection->insert('forum_post', [
                'topic_id' => $topicId,
                'user_id' => $postUserId,
                'message' => 'Test post',
                'ip' => '127.0.0.1',
                'created_at' => $old,
                'updated_at' => null,
            ]);

            $subscriptionUserId = $this->insertUser($connection, $old, $old, $old);
            $deletedIds[] = $subscriptionUserId;
            $connection->insert('forum_subscription', [
                'user_id' => $subscriptionUserId,
                'topic_id' => $topicId,
                'created_at' => $old,
            ]);

            $fileUserId = $this->insertUser($connection, $old, $old, $old);
            $keptIds['file'] = $fileUserId;
            $fileHash = \md5($this->suffix());
            $connection->insert('file', [
                'user_id' => $fileUserId,
                'ip' => '127.0.0.1',
                'browser' => 'test',
                'created_at' => $old,
                'updated_at' => null,
                'count_views' => 0,
                'mime_type' => 'text/plain',
                'file_size' => 1,
                'file_name' => $fileHash.'.txt',
                'original_file_name' => 'test.txt',
                'description' => '',
                'hash' => $fileHash,
                'hidden' => 0,
            ]);

            $gistUserId = $this->insertUser($connection, $old, $old, $old);
            $keptIds['gist'] = $gistUserId;
            $connection->insert('gist', [
                'user_id' => $gistUserId,
                'ip' => '127.0.0.1',
                'browser' => 'test',
                'created_at' => $old,
                'updated_at' => null,
                'body' => 'Test body',
                'subject' => 'Test subject',
            ]);

            $guestbookUserId = $this->insertUser($connection, $old, $old, $old);
            $keptIds['guestbook'] = $guestbookUserId;
            $connection->insert('guestbook', [
                'user_id' => $guestbookUserId,
                'ip' => '127.0.0.1',
                'browser' => 'test',
                'created_at' => $old,
                'updated_at' => null,
                'message' => 'Test message',
            ]);

            $notificationUserId = $this->insertUser($connection, $old, $old, $old);
            $deletedIds[] = $notificationUserId;
            $connection->insert('notification', [
                'user_id' => $notificationUserId,
                'type' => 'friend_add',
                'subject' => 'Test notification',
                'created_at' => $old,
            ]);

            $tokenUserId = $this->insertUser($connection, $old, $old, $old);
            $deletedIds[] = $tokenUserId;
            $connection->insert('api_token', [
                'user_id' => $tokenUserId,
                'token_hash' => \hash('sha256', $this->suffix()),
                'name' => 'test',
                'created_at' => $old,
                'expires_at' => $old,
            ]);

            $friendTarget = $keptIds['recent created'];
            $friendUserId = $this->insertUser($connection, $old, $old, $old);
            $keptIds['friend as user'] = $friendUserId;
            $connection->insert('user_friend', [
                'user_id' => $friendUserId,
                'friend_id' => $friendTarget,
                'created_at' => $old,
            ]);

            $friendAsFriendId = $this->insertUser($connection, $old, $old, $old);
            $keptIds['friend as friend'] = $friendAsFriendId;
            $connection->insert('user_friend', [
                'user_id' => $friendTarget,
                'friend_id' => $friendAsFriendId,
                'created_at' => $old,
            ]);

            $connection->insert('notification', [
                'user_id' => $keptIds['recent updated'],
                'type' => 'friend_add',
                'source_type' => 'user',
                'source_id' => $deletedIds[0],
                'subject' => 'Notification about deleted user',
                'created_at' => $old,
            ]);

            $dryRunTester = new CommandTester($this->createCommand($container));
            $dryRunExitCode = $dryRunTester->execute(['lifetime' => self::LIFETIME, '--dry-run' => true]);

            static::assertSame(Command::SUCCESS, $dryRunExitCode);
            static::assertStringContainsString('Would delete "5" inactive users.', $dryRunTester->getDisplay());

            foreach ($deletedIds as $userId) {
                static::assertSame(1, (int) $connection->fetchOne('SELECT COUNT(*) FROM user WHERE id = ?', [$userId]));
            }

            $tester = new CommandTester($this->createCommand($container));
            $exitCode = $tester->execute(['lifetime' => self::LIFETIME]);

            static::assertSame(Command::SUCCESS, $exitCode);
            static::assertStringContainsString('Deleted "5" inactive users.', $tester->getDisplay());

            foreach ($deletedIds as $userId) {
                static::assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM user WHERE id = ?', [$userId]));
            }

            static::assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM user_subscriber WHERE id = ?', [$subscriberId]));
            static::assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM forum_subscription WHERE user_id = ?', [$subscriptionUserId]));
            static::assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM notification WHERE user_id = ?', [$notificationUserId]));
            static::assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM api_token WHERE user_id = ?', [$tokenUserId]));
            static::assertSame(
                0,
                (int) $connection->fetchOne('SELECT COUNT(*) FROM notification WHERE source_type = ? AND source_id = ?', ['user', $deletedIds[0]]),
            );

            foreach ($keptIds as $label => $userId) {
                static::assertSame(1, (int) $connection->fetchOne('SELECT COUNT(*) FROM user WHERE id = ?', [$userId]), $label);
            }
        } finally {
            $this->cleanup($connection);
        }
    }

    private function createCommand(\Symfony\Component\DependencyInjection\ContainerInterface $container): UsersDeleteInactiveCommand
    {
        return new UsersDeleteInactiveCommand(
            $container->get(EntityManagerInterface::class),
            $container->get(UserRepository::class),
            $container->get(NotificationRepository::class),
            $container->get(ClockInterface::class),
            new NullLogger(),
        );
    }

    private function insertUser(
        Connection $connection,
        string $createdAt,
        ?string $updatedAt,
        ?string $lastActivity,
        ?int $subscriberId = null,
        ?string $roles = null,
    ): int {
        $suffix = $this->suffix();
        $connection->insert('user', [
            'username' => 'inactive-test-'.$suffix,
            'email' => 'inactive-test-'.$suffix.'@example.test',
            'enabled' => 1,
            'password' => '',
            'roles' => $roles,
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
            'last_activity' => $lastActivity,
            'subscriber_id' => $subscriberId,
        ]);
        $userId = (int) $connection->lastInsertId();
        $this->userIds[] = $userId;

        return $userId;
    }

    private function suffix(): string
    {
        return \bin2hex(\random_bytes(8));
    }

    private function cleanup(Connection $connection): void
    {
        if ([] === $this->userIds && [] === $this->forumIds && [] === $this->topicIds && [] === $this->subscriberIds) {
            return;
        }

        if ([] !== $this->userIds) {
            $userIds = $this->userIds;
            $int = [ArrayParameterType::INTEGER];

            foreach (['notification', 'api_token', 'file', 'gist', 'guestbook', 'forum_post', 'forum_subscription'] as $table) {
                $connection->executeStatement('DELETE FROM '.$table.' WHERE user_id IN (?)', [$userIds], $int);
            }

            $connection->executeStatement('DELETE FROM user_friend WHERE user_id IN (?) OR friend_id IN (?)', [$userIds, $userIds], [$int[0], $int[0]]);
            $connection->executeStatement('DELETE FROM forum_topic WHERE user_id IN (?)', [$userIds], $int);
            $connection->executeStatement('DELETE FROM user WHERE id IN (?)', [$userIds], $int);
        }

        if ([] !== $this->topicIds) {
            $int = [ArrayParameterType::INTEGER];
            $connection->executeStatement('DELETE FROM forum_post WHERE topic_id IN (?)', [$this->topicIds], $int);
            $connection->executeStatement('DELETE FROM forum_subscription WHERE topic_id IN (?)', [$this->topicIds], $int);
            $connection->executeStatement('DELETE FROM forum_topic WHERE id IN (?)', [$this->topicIds], $int);
        }

        if ([] !== $this->forumIds) {
            $connection->executeStatement('DELETE FROM forum WHERE id IN (?)', [$this->forumIds], [ArrayParameterType::INTEGER]);
        }

        if ([] !== $this->subscriberIds) {
            $connection->executeStatement('DELETE FROM user_subscriber WHERE id IN (?)', [$this->subscriberIds], [ArrayParameterType::INTEGER]);
        }
    }
}
