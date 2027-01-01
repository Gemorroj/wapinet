<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Entity\ForumAttachment;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Vich\UploaderBundle\Templating\Helper\UploaderHelper;

final class ForumMigrateCommandTest extends KernelTestCase
{
    private string $legacyDatabase = '';
    private int $legacyIdBase = 0;
    private string $uploadsDir = '';
    private string $adminUsername = '';
    private string $createdEmailSuffix = '';

    protected function setUp(): void
    {
        self::bootKernel();

        $connection = $this->connection();
        $this->createdEmailSuffix = \bin2hex(\random_bytes(4));
        $this->legacyDatabase = 'wapinet_legacy_'.$this->createdEmailSuffix;
        $this->legacyIdBase = \random_int(1_500_000_000, 2_000_000_000);
        $this->adminUsername = 'mig_admin_'.$this->createdEmailSuffix;
        $this->uploadsDir = \sys_get_temp_dir().'/wapinet_forum_migrate_'.$this->createdEmailSuffix;
        \mkdir($this->uploadsDir.'/uploads', 0o777, true);

        $connection->executeStatement(\sprintf(
            'CREATE DATABASE %s CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci',
            $connection->quoteSingleIdentifier($this->legacyDatabase),
        ));

        $this->createLegacyTables($connection);
        $this->seedData($connection);
    }

    protected function tearDown(): void
    {
        $connection = $this->connection();
        $files = new Filesystem();

        try {
            $attachmentIds = $connection->fetchFirstColumn(
                'SELECT id FROM forum_attachment WHERE legacy_id IN (?)',
                [$this->attachmentLegacyIds()],
                [ArrayParameterType::INTEGER],
            );
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            $attachments = $entityManager->getRepository(ForumAttachment::class)->findBy(['id' => $attachmentIds]);

            foreach ($attachments as $attachment) {
                $entityManager->remove($attachment);
            }

            $entityManager->flush();

            $connection->executeStatement(
                'DELETE FROM forum WHERE legacy_id IN (?)',
                [$this->forumLegacyIds()],
                [ArrayParameterType::INTEGER],
            );
            $connection->executeStatement(
                'DELETE FROM `user` WHERE email LIKE ? OR username = ?',
                ['%'.$this->createdEmailSuffix.'@example.com', $this->adminUsername],
            );
        } finally {
            if ('' !== $this->legacyDatabase) {
                $connection->executeStatement('DROP DATABASE IF EXISTS '.$connection->quoteSingleIdentifier($this->legacyDatabase));
            }

            if ('' !== $this->uploadsDir) {
                $files->remove($this->uploadsDir);
            }

            parent::tearDown();
        }
    }

    public function testDryRunAndMigrationAndIdempotency(): void
    {
        $application = new Application(static::$kernel);
        $command = $application->find('app:forum-migrate');
        $tester = new CommandTester($command);
        $options = [
            '--legacy-database' => $this->legacyDatabase,
            '--uploads-dir' => $this->uploadsDir,
            '--admin-username' => $this->adminUsername,
        ];

        $tester->execute($options + ['--dry-run' => true]);
        static::assertSame(0, $tester->getStatusCode());
        static::assertStringContainsString('Dry-run completed.', $tester->getDisplay());
        static::assertSame(0, $this->countByLegacyIds($this->connection(), 'forum', $this->forumLegacyIds()));
        static::assertSame(0, $this->countByLegacyIds($this->connection(), 'forum_post', $this->postLegacyIds()));

        $tester->execute($options);
        static::assertSame(0, $tester->getStatusCode());
        static::assertStringContainsString('Forum migration completed.', $tester->getDisplay());

        $connection = $this->connection();
        static::assertSame(1, $this->countByLegacyIds($connection, 'forum', $this->forumLegacyIds()));
        static::assertSame(1, $this->countByLegacyIds($connection, 'forum_topic', $this->topicLegacyIds()));
        static::assertSame(11, $this->countByLegacyIds($connection, 'forum_post', $this->postLegacyIds()));

        $adminId = (int) $connection->fetchOne('SELECT id FROM `user` WHERE username = ?', [$this->adminUsername]);
        static::assertSame($adminId, (int) $connection->fetchOne('SELECT user_id FROM forum_post WHERE legacy_id = ?', [$this->legacyId(1000)]));
        static::assertSame($adminId, (int) $connection->fetchOne('SELECT user_id FROM forum_post WHERE legacy_id = ?', [$this->legacyId(1001)]));

        $emailMatchId = (int) $connection->fetchOne('SELECT id FROM `user` WHERE username = ?', ['main_email_'.$this->createdEmailSuffix]);
        static::assertSame($emailMatchId, (int) $connection->fetchOne('SELECT user_id FROM forum_post WHERE legacy_id = ?', [$this->legacyId(1002)]));
        static::assertSame($emailMatchId, (int) $connection->fetchOne('SELECT user_id FROM forum_post WHERE legacy_id = ?', [$this->legacyId(1003)]));

        $usernameMatchId = (int) $connection->fetchOne('SELECT id FROM `user` WHERE username = ?', ['main_nick_'.$this->createdEmailSuffix]);
        static::assertSame($usernameMatchId, (int) $connection->fetchOne('SELECT user_id FROM forum_post WHERE legacy_id = ?', [$this->legacyId(1004)]));

        $duplicateEmailUserId = (int) $connection->fetchOne('SELECT id FROM `user` WHERE email = ?', ['dup_'.$this->createdEmailSuffix.'@example.com']);
        static::assertGreaterThan(0, $duplicateEmailUserId);
        static::assertSame($duplicateEmailUserId, (int) $connection->fetchOne('SELECT user_id FROM forum_post WHERE legacy_id = ?', [$this->legacyId(1005)]));
        static::assertSame($duplicateEmailUserId, (int) $connection->fetchOne('SELECT user_id FROM forum_post WHERE legacy_id = ?', [$this->legacyId(1006)]));
        static::assertSame('rOGAl', (string) $connection->fetchOne('SELECT username FROM `user` WHERE id = ?', [$duplicateEmailUserId]));
        static::assertSame(1, (int) $connection->fetchOne('SELECT COUNT(*) FROM `user` WHERE email = ?', ['dup_'.$this->createdEmailSuffix.'@example.com']));

        $newUserId = (int) $connection->fetchOne('SELECT id FROM `user` WHERE email = ?', ['new_'.$this->createdEmailSuffix.'@example.com']);
        static::assertGreaterThan(0, $newUserId);
        $newUser = $connection->fetchAssociative('SELECT password, salt FROM `user` WHERE id = ?', [$newUserId]);
        static::assertIsArray($newUser);
        static::assertSame(\sha1('legacy-pass'), $newUser['password']);
        static::assertNull($newUser['salt']);
        static::assertSame($newUserId, (int) $connection->fetchOne('SELECT user_id FROM forum_post WHERE legacy_id = ?', [$this->legacyId(1007)]));
        static::assertNull($connection->fetchOne('SELECT user_id FROM forum_post WHERE legacy_id = ?', [$this->legacyId(1008)]));
        static::assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM `user` WHERE email = ?', ['unused_'.$this->createdEmailSuffix.'@example.com']));

        $message = (string) $connection->fetchOne('SELECT message FROM forum_post WHERE legacy_id = ?', [$this->legacyId(1002)]);
        $newForumId = (int) $connection->fetchOne('SELECT id FROM forum WHERE legacy_id = ?', [$this->legacyId(5)]);
        $newTopicId = (int) $connection->fetchOne('SELECT id FROM forum_topic WHERE legacy_id = ?', [$this->legacyId(100)]);
        static::assertStringContainsString('[url=/api/forum/attachments/', $message);
        static::assertStringContainsString('/preview[/img][/url]', $message);
        static::assertStringContainsString('/download', $message);
        $newFirstPostId = (int) $connection->fetchOne('SELECT id FROM forum_post WHERE legacy_id = ?', [$this->legacyId(1000)]);
        static::assertStringContainsString('/forum/topic/'.$newTopicId.'?post='.$newFirstPostId, $message);
        static::assertStringContainsString('/forum/topic/'.$newTopicId, $message);
        static::assertStringContainsString('/forum/forum/'.$newForumId, $message);

        $codeMessage = (string) $connection->fetchOne('SELECT message FROM forum_post WHERE legacy_id = ?', [$this->legacyId(1009)]);
        static::assertStringContainsString(
            \sprintf('[code]download.php?aid=%d viewtopic.php?id=%d[/code]', $this->legacyId(502), $this->legacyId(100)),
            $codeMessage,
        );
        static::assertStringNotContainsString('/api/forum/attachments', $codeMessage);
        static::assertStringNotContainsString('::thumb', $codeMessage);

        $nestedMessage = (string) $connection->fetchOne('SELECT message FROM forum_post WHERE legacy_id = ?', [$this->legacyId(1010)]);
        static::assertSame(
            \sprintf('http://wapinet.ru/cod/index.php?u=wapinet.ru/forum/viewtopic.php?pid=%d', $this->legacyId(1000)),
            $nestedMessage,
        );

        $attachments = $connection->fetchAllAssociative(
            'SELECT id, file_name, original_name FROM forum_attachment WHERE legacy_id IN (?) ORDER BY legacy_id',
            [$this->attachmentLegacyIds()],
            [ArrayParameterType::INTEGER],
        );
        static::assertCount(2, $attachments);
        static::assertSame('image-hash.ext', $attachments[0]['file_name']);
        static::assertSame('file-hash.ext', $attachments[1]['file_name']);
        static::assertFileExists(static::getContainer()->getParameter('kernel.project_dir').'/public/static/forum/'.new \DateTimeImmutable()->setTimestamp(1700000100)->format('Y/m/d').'/image-hash.ext');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();
        $attachment = $entityManager->getRepository(ForumAttachment::class)->findOneBy(['legacyId' => $this->legacyId(501)]);
        static::assertInstanceOf(ForumAttachment::class, $attachment);
        static::assertSame(
            '/static/forum/'.\date('Y/m/d', 1700000100).'/image-hash.ext',
            static::getContainer()->get(UploaderHelper::class)->asset($attachment, 'file'),
        );

        $editedLegacyId = $this->legacyId(1002);
        $connection->update('forum_post', ['message' => 'Ручная правка после миграции'], ['legacy_id' => $editedLegacyId]);

        $tester->execute($options);
        static::assertSame(0, $tester->getStatusCode());
        static::assertSame(
            'Ручная правка после миграции',
            $connection->fetchOne('SELECT message FROM forum_post WHERE legacy_id = ?', [$editedLegacyId]),
        );
        static::assertSame(1, $this->countByLegacyIds($connection, 'forum', $this->forumLegacyIds()));
        static::assertSame(1, $this->countByLegacyIds($connection, 'forum_topic', $this->topicLegacyIds()));
        static::assertSame(11, $this->countByLegacyIds($connection, 'forum_post', $this->postLegacyIds()));
        static::assertSame(2, $this->countByLegacyIds($connection, 'forum_attachment', $this->attachmentLegacyIds()));

        $target = static::getContainer()->getParameter('kernel.project_dir')
            .'/public/static/forum/'
            .new \DateTimeImmutable()->setTimestamp(1700000100)->format('Y/m/d')
            .'/image-hash.ext';
        \unlink($target);
        static::assertFileDoesNotExist($target);

        $tester->execute($options);
        static::assertSame(0, $tester->getStatusCode());
        static::assertFileExists($target);
    }

    private function createLegacyTables(Connection $connection): void
    {
        $connection->executeStatement('CREATE TABLE '.$this->legacyTable($connection, 'forums').' (id INT PRIMARY KEY, forum_name VARCHAR(200), forum_desc TEXT, disp_position INT, cat_id INT)');
        $connection->executeStatement('CREATE TABLE '.$this->legacyTable($connection, 'topics').' (id INT PRIMARY KEY, poster VARCHAR(200), subject VARCHAR(255), posted INT, last_post INT, num_views INT, closed TINYINT, sticky TINYINT, moved_to INT NULL, forum_id INT)');
        $connection->executeStatement('CREATE TABLE '.$this->legacyTable($connection, 'posts').' (id INT PRIMARY KEY, poster VARCHAR(200), poster_id INT, poster_ip VARCHAR(45), message LONGTEXT, posted INT, edited INT NULL, topic_id INT)');
        $connection->executeStatement('CREATE TABLE '.$this->legacyTable($connection, 'users').' (id INT PRIMARY KEY, group_id INT, username VARCHAR(200), password VARCHAR(40), email VARCHAR(50), registered INT)');
        $connection->executeStatement('CREATE TABLE '.$this->legacyTable($connection, 'attachments').' (id INT PRIMARY KEY, post_id INT, uploaded INT, filename VARCHAR(255), mime VARCHAR(64), location TEXT, size INT, downloads INT)');
    }

    private function seedData(Connection $connection): void
    {
        $suffix = $this->createdEmailSuffix;
        $connection->insert('user', [
            'username' => $this->adminUsername,
            'email' => 'mig_admin_'.$suffix.'@example.com',
            'password' => \password_hash('secret', \PASSWORD_DEFAULT),
            'enabled' => 1,
            'created_at' => '2020-01-01 00:00:00',
            'salt' => null,
            'roles' => 'ROLE_ADMIN',
        ]);
        $connection->insert('user', [
            'username' => 'main_email_'.$suffix,
            'email' => 'priority_'.$suffix.'@example.com',
            'password' => \password_hash('secret', \PASSWORD_DEFAULT),
            'enabled' => 1,
            'created_at' => '2020-01-01 00:00:00',
            'salt' => null,
            'roles' => null,
        ]);
        $connection->insert('user', [
            'username' => 'main_nick_'.$suffix,
            'email' => 'main_nick_'.$suffix.'@example.com',
            'password' => \password_hash('secret', \PASSWORD_DEFAULT),
            'enabled' => 1,
            'created_at' => '2020-01-01 00:00:00',
            'salt' => null,
            'roles' => null,
        ]);
        $connection->insert('user', [
            'username' => 'main_same_nick_'.$suffix,
            'email' => 'same_nick_'.$suffix.'@example.com',
            'password' => \password_hash('secret', \PASSWORD_DEFAULT),
            'enabled' => 1,
            'created_at' => '2020-01-01 00:00:00',
            'salt' => null,
            'roles' => null,
        ]);

        $connection->insert($this->legacyTable($connection, 'forums'), ['id' => $this->legacyId(5), 'forum_name' => 'PHP', 'forum_desc' => 'PHP section', 'disp_position' => 1, 'cat_id' => 1]);
        $connection->insert($this->legacyTable($connection, 'topics'), [
            'id' => $this->legacyId(100),
            'poster' => 'Admin',
            'subject' => 'Мигрированная тема',
            'posted' => 1700000000,
            'last_post' => 1700000500,
            'num_views' => 42,
            'closed' => 0,
            'sticky' => 1,
            'moved_to' => null,
            'forum_id' => $this->legacyId(5),
        ]);

        $connection->insert($this->legacyTable($connection, 'users'), ['id' => 2, 'group_id' => 1, 'username' => 'Admin', 'password' => \sha1('admin-pass'), 'email' => 'admin@example.com', 'registered' => 1200000000]);
        $connection->insert($this->legacyTable($connection, 'users'), ['id' => 3, 'group_id' => 1, 'username' => 'Gemorroj', 'password' => \sha1('gem-pass'), 'email' => 'gem@example.com', 'registered' => 1200000000]);
        $connection->insert($this->legacyTable($connection, 'users'), ['id' => 10, 'group_id' => 4, 'username' => 'main_same_nick_'.$suffix, 'password' => \sha1('pass'), 'email' => 'priority_'.$suffix.'@example.com', 'registered' => 1300000000]);
        $connection->insert($this->legacyTable($connection, 'users'), ['id' => 11, 'group_id' => 4, 'username' => 'main_nick_'.$suffix, 'password' => \sha1('pass'), 'email' => 'other_'.$suffix.'@example.com', 'registered' => 1300000000]);
        $connection->insert($this->legacyTable($connection, 'users'), ['id' => 20, 'group_id' => 4, 'username' => 'Mr.proper', 'password' => \sha1('pass'), 'email' => 'dup_'.$suffix.'@example.com', 'registered' => 1300000000]);
        $connection->insert($this->legacyTable($connection, 'users'), ['id' => 21, 'group_id' => 4, 'username' => 'rOGAl', 'password' => \sha1('pass'), 'email' => 'dup_'.$suffix.'@example.com', 'registered' => 1300000000]);
        $connection->insert($this->legacyTable($connection, 'users'), ['id' => 30, 'group_id' => 4, 'username' => 'new_user', 'password' => \sha1('legacy-pass'), 'email' => 'new_'.$suffix.'@example.com', 'registered' => 1300000000]);
        $connection->insert($this->legacyTable($connection, 'users'), ['id' => 40, 'group_id' => 4, 'username' => 'unused', 'password' => \sha1('pass'), 'email' => 'unused_'.$suffix.'@example.com', 'registered' => 1300000000]);

        $posts = [
            [1000, 100, 2, 'Admin', '[b]Первый[/b]', 1700000000, null],
            [1001, 100, 3, 'Gemorroj', 'Ответ админа', 1700000010, null],
            [1002, 100, 10, 'main_same_nick_'.$suffix, \sprintf(
                '::thumb%d:: and http://wapinet.ru/forum/download.php?aid=%d and wapinet.ru/forum/wap/viewtopic.php?pid=%d#p1000 and http://wapinet.ru/forum/viewtopic.php?id=%d and http://wapinet.ru/forum/viewforum.php?id=%d',
                $this->legacyId(501),
                $this->legacyId(502),
                $this->legacyId(1000),
                $this->legacyId(100),
                $this->legacyId(5),
            ), 1700000020, 1700000030],
            [1003, 100, 10, 'main_same_nick_'.$suffix, 'Ещё пост email', 1700000040, null],
            [1004, 100, 11, 'main_nick_'.$suffix, 'Fallback по нику', 1700000050, null],
            [1005, 100, 20, 'Mr.proper', 'Дубль 1', 1700000060, null],
            [1006, 100, 21, 'rOGAl', 'Дубль 2', 1700000070, null],
            [1007, 100, 30, 'new_user', 'Новый пользователь', 1700000080, null],
            [1008, 100, 1, 'Гость', 'Гостевой пост', 1700000090, null],
            [1009, 100, 30, 'new_user', \sprintf('[code]download.php?aid=%d viewtopic.php?id=%d[/code] ::thumb$1::', $this->legacyId(502), $this->legacyId(100)), 1700000095, null],
            [1010, 100, 30, 'new_user', \sprintf('http://wapinet.ru/cod/index.php?u=wapinet.ru/forum/viewtopic.php?pid=%d', $this->legacyId(1000)), 1700000098, null],
        ];

        foreach ($posts as [$id, $topicId, $posterId, $poster, $message, $posted, $edited]) {
            $connection->insert($this->legacyTable($connection, 'posts'), [
                'id' => $this->legacyId($id),
                'poster' => $poster,
                'poster_id' => $posterId,
                'poster_ip' => '127.0.0.1',
                'message' => $message,
                'posted' => $posted,
                'edited' => $edited,
                'topic_id' => $this->legacyId($topicId),
            ]);
        }

        \file_put_contents($this->uploadsDir.'/uploads/image-hash.ext', 'fake-image-content');
        \file_put_contents($this->uploadsDir.'/uploads/file-hash.ext', 'fake-file-content');

        $connection->insert($this->legacyTable($connection, 'attachments'), [
            'id' => $this->legacyId(501),
            'post_id' => $this->legacyId(1002),
            'uploaded' => 1700000100,
            'filename' => 'picture.png',
            'mime' => 'image/png',
            'location' => 'uploads/image-hash.ext',
            'size' => 18,
            'downloads' => 3,
        ]);
        $connection->insert($this->legacyTable($connection, 'attachments'), [
            'id' => $this->legacyId(502),
            'post_id' => $this->legacyId(1002),
            'uploaded' => 1700000100,
            'filename' => 'file.txt',
            'mime' => 'text/plain',
            'location' => 'uploads/file-hash.ext',
            'size' => 17,
            'downloads' => 1,
        ]);
    }

    private function legacyTable(Connection $connection, string $table): string
    {
        return $connection->quoteSingleIdentifier($this->legacyDatabase).'.'.$connection->quoteSingleIdentifier($table);
    }

    private function legacyId(int $id): int
    {
        return $this->legacyIdBase + $id;
    }

    /**
     * @return list<int>
     */
    private function forumLegacyIds(): array
    {
        return [$this->legacyId(5)];
    }

    /**
     * @return list<int>
     */
    private function topicLegacyIds(): array
    {
        return [$this->legacyId(100)];
    }

    /**
     * @return list<int>
     */
    private function postLegacyIds(): array
    {
        return \array_map(fn (int $id): int => $this->legacyId($id), \range(1000, 1010));
    }

    /**
     * @return list<int>
     */
    private function attachmentLegacyIds(): array
    {
        return [$this->legacyId(501), $this->legacyId(502)];
    }

    /**
     * @param list<int> $ids
     */
    private function countByLegacyIds(Connection $connection, string $table, array $ids): int
    {
        return (int) $connection->fetchOne(
            'SELECT COUNT(*) FROM '.$connection->quoteSingleIdentifier($table).' WHERE legacy_id IN (?)',
            [$ids],
            [ArrayParameterType::INTEGER],
        );
    }

    private function connection(): Connection
    {
        return static::getContainer()->get(Connection::class);
    }
}
