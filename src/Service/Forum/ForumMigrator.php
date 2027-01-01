<?php

declare(strict_types=1);

namespace App\Service\Forum;

use App\Entity\Forum;
use App\Entity\ForumAttachment;
use App\Entity\ForumPost;
use App\Entity\ForumTopic;
use App\Entity\User;
use App\Enum\FileMime;
use App\Service\FileManager;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;

final readonly class ForumMigrator
{
    public function __construct(
        private Connection $connection,
        private EntityManagerInterface $entityManager,
        private Filesystem $filesystem,
        #[Autowire('%kernel.project_dir%')]
        private string $projectDir,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function migrate(string $legacyDatabase, string $uploadsDir, string $adminUsername, bool $dryRun): array
    {
        $legacy = $this->connection->quoteSingleIdentifier($legacyDatabase);
        $report = $this->emptyReport($dryRun);

        $userMap = $this->resolveUsers($legacy, $adminUsername, $dryRun, $report);

        if ($dryRun) {
            $report = $this->fillDryRunReport($legacy, $uploadsDir, $report);

            return $report;
        }

        $forumMap = $this->importForums($legacy, $report);
        $topicMap = $this->importTopics($legacy, $forumMap, $userMap, $report);
        $postMap = $this->importPosts($legacy, $topicMap, $userMap, $report);
        $attachmentMap = $this->importAttachments($legacy, $uploadsDir, $postMap, $report);
        $this->rewriteMessages($legacy, $postMap, $topicMap, $forumMap, $attachmentMap, $report);

        return $report;
    }

    /**
     * @param array<string, mixed> $report
     *
     * @return array<int, int|null>
     */
    private function resolveUsers(string $legacy, string $adminUsername, bool $dryRun, array &$report): array
    {
        $mainUsers = $this->connection->fetchAllAssociative('SELECT id, username, email FROM `user`');
        $byEmail = [];
        $byUsername = [];

        foreach ($mainUsers as $mainUser) {
            $email = $this->normalizeEmail((string) $mainUser['email']);

            if ('' !== $email) {
                $byEmail[$email] = (int) $mainUser['id'];
            }

            $byUsername[$this->normalizeUsername((string) $mainUser['username'])] = (int) $mainUser['id'];
        }

        $adminKey = $this->normalizeUsername($adminUsername);

        if (!isset($byUsername[$adminKey])) {
            throw new \RuntimeException(\sprintf('Основной пользователь "%s" для администраторов форума не найден.', $adminUsername));
        }

        $adminUserId = $byUsername[$adminKey];
        $legacyUsers = $this->connection->fetchAllAssociative(
            "SELECT u.id, u.username, u.email, u.password, u.group_id, u.registered
             FROM {$legacy}.`users` u
             WHERE u.id > 1
               AND EXISTS (SELECT 1 FROM {$legacy}.`posts` p WHERE p.poster_id = u.id)
             ORDER BY u.id",
        );

        $report['legacy_users_with_posts'] = \count($legacyUsers);
        $map = [];
        $pending = [];

        foreach ($legacyUsers as $legacyUser) {
            $legacyId = (int) $legacyUser['id'];
            $email = $this->normalizeEmail((string) $legacyUser['email']);
            $username = $this->normalizeUsername((string) $legacyUser['username']);

            if (1 === (int) $legacyUser['group_id']) {
                $map[$legacyId] = $adminUserId;
                ++$report['users_admin_override'];
                continue;
            }

            if ('' !== $email && isset($byEmail[$email])) {
                $map[$legacyId] = $byEmail[$email];
                ++$report['users_email_match'];
                continue;
            }

            if ('' !== $username && isset($byUsername[$username])) {
                $map[$legacyId] = $byUsername[$username];
                ++$report['users_username_match'];
                continue;
            }

            $pending[] = $legacyUser;
        }

        $groups = [];
        $noEmail = [];

        foreach ($pending as $legacyUser) {
            $email = $this->normalizeEmail((string) $legacyUser['email']);

            if ('' === $email) {
                $noEmail[] = $legacyUser;
            } else {
                $groups[$email][] = $legacyUser;
            }
        }

        foreach ($noEmail as $legacyUser) {
            ++$report['users_skipped_no_email'];
            $report['warnings'][] = \sprintf('Пользователь #%d "%s" пропущен: нет email.', $legacyUser['id'], $legacyUser['username']);
        }

        $usedUsernames = $byUsername;
        $created = [];

        foreach ($groups as $group) {
            \usort($group, static fn (array $left, array $right): int => (int) $right['id'] <=> (int) $left['id']);
            $primary = $group[0];
            $memberIds = \array_map(static fn (array $user): int => (int) $user['id'], $group);

            ++$report['users_new'];

            if (\count($group) > 1) {
                $report['users_duplicate_merged'] += \count($group) - 1;
            }

            if ($dryRun) {
                foreach ($memberIds as $memberId) {
                    $map[$memberId] = 0;
                }
                continue;
            }

            $baseUsername = \trim((string) $primary['username']);

            if ('' === $baseUsername) {
                $baseUsername = 'user_'.$primary['id'];
            }

            $username = $baseUsername;
            $suffix = 2;

            while (isset($usedUsernames[$this->normalizeUsername($username)])) {
                $username = $baseUsername.'_'.$suffix;
                ++$suffix;
            }

            if ($username !== $baseUsername) {
                ++$report['users_renamed'];
                $report['warnings'][] = \sprintf('Пользователь #%d: username "%s" занят, использован "%s".', $primary['id'], $baseUsername, $username);
            }

            $usedUsernames[$this->normalizeUsername($username)] = true;

            $user = new User();
            $user->setUsername($username);
            $user->setEmail(\trim((string) $primary['email']));
            $user->setPassword(\trim((string) $primary['password']));
            $user->setSalt(null);
            $user->setRoles(null);
            $user->setEnabled(true);
            $user->setCreatedAt($this->dateFromTimestamp((int) $primary['registered']));
            $this->entityManager->persist($user);
            $created[] = ['user' => $user, 'members' => $memberIds];
        }

        if (!$dryRun && [] !== $created) {
            $this->entityManager->flush();

            foreach ($created as $item) {
                $userId = (int) $item['user']->getId();

                foreach ($item['members'] as $memberId) {
                    $map[$memberId] = $userId;
                }
            }

            $this->entityManager->clear();
        }

        return $map;
    }

    /**
     * @param array<string, mixed> $report
     *
     * @return array<int, int>
     */
    private function importForums(string $legacy, array &$report): array
    {
        $existing = $this->existingLegacyMap('forum');
        $map = $existing;
        $rows = $this->connection->fetchAllAssociative(
            "SELECT id, forum_name, forum_desc, disp_position
             FROM {$legacy}.`forums`
             ORDER BY cat_id, disp_position, id",
        );
        $report['legacy_forums'] = \count($rows);

        foreach ($rows as $row) {
            $legacyId = (int) $row['id'];

            if (isset($existing[$legacyId])) {
                continue;
            }

            $forum = new Forum();
            $forum->setName('' !== \trim((string) $row['forum_name']) ? \trim((string) $row['forum_name']) : 'Раздел '.$legacyId);
            $forum->setDescription($row['forum_desc']);
            $forum->setPosition((int) $row['disp_position']);
            $forum->setLegacyId($legacyId);
            $this->entityManager->persist($forum);
            $this->entityManager->flush();
            $map[$legacyId] = (int) $forum->getId();
            ++$report['forums_created'];
        }

        $this->entityManager->clear();

        return $map;
    }

    /**
     * @param array<int, int>      $forumMap
     * @param array<int, int|null> $userMap
     * @param array<string, mixed> $report
     *
     * @return array<int, int>
     */
    private function importTopics(string $legacy, array $forumMap, array $userMap, array &$report): array
    {
        $existing = $this->existingLegacyMap('forum_topic');
        $map = $existing;
        $rows = $this->connection->fetchAllAssociative(
            "SELECT t.id, t.forum_id, t.subject, t.posted, t.last_post, t.num_views, t.closed, t.sticky,
                    (SELECT p.poster_id FROM {$legacy}.`posts` p WHERE p.topic_id = t.id ORDER BY p.id ASC LIMIT 1) AS first_poster_id
             FROM {$legacy}.`topics` t
             WHERE t.moved_to IS NULL
             ORDER BY t.id",
        );
        $report['legacy_topics'] = \count($rows);
        $pending = [];

        foreach ($rows as $row) {
            $legacyId = (int) $row['id'];

            if (isset($existing[$legacyId])) {
                continue;
            }

            $forumId = $forumMap[(int) $row['forum_id']] ?? null;

            if (null === $forumId) {
                $report['warnings'][] = \sprintf('Тема #%d пропущена: раздел #%d не найден.', $legacyId, $row['forum_id']);
                continue;
            }

            $topic = new ForumTopic();
            $topic->setForum($this->entityManager->getReference(Forum::class, $forumId));
            $userId = $userMap[(int) ($row['first_poster_id'] ?? 0)] ?? null;

            if (null !== $userId) {
                $topic->setUser($this->entityManager->getReference(User::class, $userId));
            }

            $topic->setSubject((string) $row['subject']);
            $createdAt = $this->dateFromTimestamp((int) $row['posted']);
            $topic->setCreatedAt($createdAt);
            $topic->setLastPostAt(0 < (int) $row['last_post'] ? $this->dateFromTimestamp((int) $row['last_post']) : $createdAt);
            $topic->setViews((int) $row['num_views']);
            $topic->setClosed(1 === (int) $row['closed']);
            $topic->setSticky(1 === (int) $row['sticky']);
            $topic->setLegacyId($legacyId);
            $this->entityManager->persist($topic);
            $pending[] = [$legacyId, $topic];
            ++$report['topics_created'];

            if (\count($pending) >= 200) {
                $this->flushPending($pending, $map);
            }
        }

        $this->flushPending($pending, $map);

        return $map;
    }

    /**
     * @param array<int, int>      $topicMap
     * @param array<int, int|null> $userMap
     * @param array<string, mixed> $report
     *
     * @return array<int, int>
     */
    private function importPosts(string $legacy, array $topicMap, array $userMap, array &$report): array
    {
        $existing = $this->existingLegacyMap('forum_post');
        $map = $existing;
        $lastId = 0;
        $pending = [];

        do {
            $rows = $this->connection->fetchAllAssociative(
                "SELECT p.id, p.poster_id, p.message, p.posted, p.edited, p.topic_id, p.poster_ip
                 FROM {$legacy}.`posts` p
                 WHERE p.id > ?
                 ORDER BY p.id
                 LIMIT 1000",
                [$lastId],
            );

            foreach ($rows as $row) {
                $legacyId = (int) $row['id'];
                $lastId = $legacyId;
                ++$report['legacy_posts'];

                if (isset($existing[$legacyId])) {
                    continue;
                }

                $topicId = $topicMap[(int) $row['topic_id']] ?? null;

                if (null === $topicId) {
                    $report['warnings'][] = \sprintf('Сообщение #%d пропущено: тема #%d не найдена.', $legacyId, $row['topic_id']);
                    continue;
                }

                $post = new ForumPost();
                $post->setTopic($this->entityManager->getReference(ForumTopic::class, $topicId));
                $userId = $userMap[(int) $row['poster_id']] ?? null;

                if (null !== $userId) {
                    $post->setUser($this->entityManager->getReference(User::class, $userId));
                }

                $post->setMessage((string) $row['message']);
                $ip = \trim((string) ($row['poster_ip'] ?? ''));
                $post->setIp('' !== $ip ? $ip : null);
                $post->setCreatedAt($this->dateFromTimestamp((int) $row['posted']));

                if (0 < (int) $row['edited']) {
                    $post->setUpdatedAt($this->dateFromTimestamp((int) $row['edited']));
                }

                $post->setLegacyId($legacyId);
                $this->entityManager->persist($post);
                $pending[] = [$legacyId, $post];
                ++$report['posts_created'];

                if (\count($pending) >= 200) {
                    $this->flushPending($pending, $map);
                }
            }
        } while (1000 === \count($rows));

        $this->flushPending($pending, $map);

        return $map;
    }

    /**
     * @param array<int, int>      $postMap
     * @param array<string, mixed> $report
     *
     * @return array<int, array{id: int, mime: string, name: string}>
     */
    private function importAttachments(string $legacy, string $uploadsDir, array $postMap, array &$report): array
    {
        $existing = $this->existingLegacyMap('forum_attachment');
        $rows = $this->connection->fetchAllAssociative(
            "SELECT id, post_id, uploaded, filename, mime, location, size, downloads
             FROM {$legacy}.`attachments`
             ORDER BY id",
        );
        $report['legacy_attachments'] = \count($rows);
        $map = [];
        $pending = [];

        foreach ($rows as $row) {
            $legacyId = (int) $row['id'];
            $mime = '' !== \trim((string) $row['mime']) ? \trim((string) $row['mime']) : 'application/octet-stream';
            $name = FileManager::sanitizeFileName((string) $row['filename']);
            $fileName = FileManager::sanitizeFileName((string) $row['location'], 'legacy-'.$legacyId);

            if (isset($existing[$legacyId])) {
                $this->restoreAttachmentFile($uploadsDir, $legacyId, $existing[$legacyId], (string) $row['location'], $report);
                $map[$legacyId] = ['id' => $existing[$legacyId], 'mime' => $mime, 'name' => $name];
                continue;
            }

            $postId = $postMap[(int) $row['post_id']] ?? null;

            if (null === $postId) {
                $report['warnings'][] = \sprintf('Вложение #%d пропущено: сообщение #%d не найдено.', $legacyId, $row['post_id']);
                continue;
            }

            $createdAt = $this->dateFromTimestamp((int) $row['uploaded']);
            $source = $this->attachmentSource($uploadsDir, (string) $row['location']);

            $this->copyAttachmentFile($source, $legacyId, $createdAt, $fileName, (string) $row['location'], $report);

            $attachment = new ForumAttachment();
            $attachment->setPost($this->entityManager->getReference(ForumPost::class, $postId));
            $attachment->setOriginalName($name);
            $attachment->setFileName($fileName);
            $attachment->setMimeType($mime);
            $attachment->setFileSize((int) $row['size']);
            $attachment->setDownloads((int) $row['downloads']);
            $attachment->setCreatedAt($createdAt);
            $attachment->setLegacyId($legacyId);
            $this->entityManager->persist($attachment);
            $pending[] = [$legacyId, $attachment, $mime, $name];
            ++$report['attachments_created'];

            if (\count($pending) >= 100) {
                $this->flushPendingAttachments($pending, $map);
            }
        }

        $this->flushPendingAttachments($pending, $map);

        return $map;
    }

    /**
     * @param array<int, int>                                        $postMap
     * @param array<int, int>                                        $topicMap
     * @param array<int, int>                                        $forumMap
     * @param array<int, array{id: int, mime: string, name: string}> $attachmentMap
     * @param array<string, mixed>                                   $report
     */
    private function rewriteMessages(
        string $legacy,
        array $postMap,
        array $topicMap,
        array $forumMap,
        array $attachmentMap,
        array &$report,
    ): void {
        $rows = $this->connection->fetchAllAssociative(
            "SELECT id, message
             FROM {$legacy}.`posts`
             WHERE message LIKE '%::thumb%'
                OR message LIKE '%download.php%'
                OR message LIKE '%viewtopic.php%'
                OR message LIKE '%viewforum.php%'",
        );
        $postLinks = [];

        foreach ($this->connection->fetchAllAssociative('SELECT legacy_id, id, topic_id FROM forum_post WHERE legacy_id IS NOT NULL') as $postRow) {
            $postLinks[(int) $postRow['legacy_id']] = ['id' => (int) $postRow['id'], 'topic_id' => (int) $postRow['topic_id']];
        }

        foreach ($rows as $row) {
            $legacyPostId = (int) $row['id'];
            $newPostId = $postMap[$legacyPostId] ?? null;

            if (null === $newPostId) {
                continue;
            }

            $rawMessage = (string) $row['message'];
            $unresolved = 0;
            $message = $this->transformMessage($rawMessage, $postLinks, $topicMap, $forumMap, $attachmentMap, $unresolved);
            $current = $this->connection->fetchOne('SELECT message FROM forum_post WHERE id = ?', [$newPostId]);

            if ($current === $message || $current !== $rawMessage) {
                continue;
            }

            $this->connection->update('forum_post', ['message' => $message], ['id' => $newPostId]);
            ++$report['messages_rewritten'];
            $report['message_unresolved_attachments'] += $unresolved;
        }
    }

    /**
     * @param array<int, array{id: int, topic_id: int}>              $postLinks
     * @param array<int, int>                                        $topicMap
     * @param array<int, int>                                        $forumMap
     * @param array<int, array{id: int, mime: string, name: string}> $attachmentMap
     */
    private function transformMessage(string $message, array $postLinks, array $topicMap, array $forumMap, array $attachmentMap, int &$unresolved): string
    {
        $parts = \preg_split('/(\[code(?:=[^\]]*)?\].*?\[\/code\])/is', $message, -1, \PREG_SPLIT_DELIM_CAPTURE);

        if (false === $parts) {
            return $message;
        }

        $result = '';

        foreach ($parts as $index => $part) {
            $result .= 1 === $index % 2 ? $part : $this->transformText($part, $postLinks, $topicMap, $forumMap, $attachmentMap, $unresolved);
        }

        return $result;
    }

    /**
     * @param array<int, array{id: int, topic_id: int}>              $postLinks
     * @param array<int, int>                                        $topicMap
     * @param array<int, int>                                        $forumMap
     * @param array<int, array{id: int, mime: string, name: string}> $attachmentMap
     */
    private function transformText(string $message, array $postLinks, array $topicMap, array $forumMap, array $attachmentMap, int &$unresolved): string
    {
        $legacyForumPrefix = '(?<![\w./-])(?:(?:https?:)?//(?:www\.)?wapinet\.ru/forum(?:/(?:wap|web))?|(?:https?:)?//forum\.wapinet\.ru(?:/(?:wap|web))?|(?<![?&]u=)(?:www\.)?wapinet\.ru/forum(?:/(?:wap|web))?|/forum(?:/(?:wap|web))?|/(?:wap|web))?/?';
        $message = \preg_replace_callback(
            '/::thumb(\d+)::/',
            static function (array $matches) use ($attachmentMap, &$unresolved): string {
                $attachment = $attachmentMap[(int) $matches[1]] ?? null;

                if (null === $attachment) {
                    ++$unresolved;

                    return '';
                }

                $download = '/api/forum/attachments/'.$attachment['id'].'/download';

                if (\in_array(\strtolower($attachment['mime']), FileMime::IMAGE_THUMBNAIL, true)) {
                    $preview = '/api/forum/attachments/'.$attachment['id'].'/preview';

                    return '[url='.$download.'][img]'.$preview.'[/img][/url]';
                }

                $name = \str_replace(['[', ']'], '', $attachment['name']);

                return '[url='.$download.']'.$name.'[/url]';
            },
            $message,
        ) ?? $message;

        $message = \preg_replace('/::thumb[^:]*::/', '', $message) ?? $message;

        $message = \preg_replace_callback(
            '~'.$legacyForumPrefix.'download\.php\?aid=(\d+)~i',
            static function (array $matches) use ($attachmentMap, &$unresolved): string {
                $attachment = $attachmentMap[(int) $matches[1]] ?? null;

                if (null === $attachment) {
                    ++$unresolved;

                    return $matches[0];
                }

                return '/api/forum/attachments/'.$attachment['id'].'/download';
            },
            $message,
        ) ?? $message;

        $message = \preg_replace_callback(
            '~'.$legacyForumPrefix.'viewtopic\.php\?pid=(\d+)(?:#[^\s\]\[<>"\']*)?~i',
            static function (array $matches) use ($postLinks): string {
                $post = $postLinks[(int) $matches[1]] ?? null;

                return null !== $post ? '/forum/topic/'.$post['topic_id'].'?post='.$post['id'] : $matches[0];
            },
            $message,
        ) ?? $message;

        $message = \preg_replace_callback(
            '~'.$legacyForumPrefix.'viewtopic\.php\?id=(\d+)~i',
            static function (array $matches) use ($topicMap): string {
                $topicId = $topicMap[(int) $matches[1]] ?? null;

                return null !== $topicId ? '/forum/topic/'.$topicId : $matches[0];
            },
            $message,
        ) ?? $message;

        return \preg_replace_callback(
            '~'.$legacyForumPrefix.'viewforum\.php\?id=(\d+)~i',
            static function (array $matches) use ($forumMap): string {
                $forumId = $forumMap[(int) $matches[1]] ?? null;

                return null !== $forumId ? '/forum/forum/'.$forumId : $matches[0];
            },
            $message,
        ) ?? $message;
    }

    /**
     * @param array<string, mixed> $report
     *
     * @return array<string, mixed>
     */
    private function fillDryRunReport(string $legacy, string $uploadsDir, array $report): array
    {
        $report['legacy_forums'] = (int) $this->connection->fetchOne("SELECT COUNT(*) FROM {$legacy}.`forums`");
        $report['legacy_topics'] = (int) $this->connection->fetchOne("SELECT COUNT(*) FROM {$legacy}.`topics` WHERE moved_to IS NULL");
        $report['legacy_posts'] = (int) $this->connection->fetchOne("SELECT COUNT(*) FROM {$legacy}.`posts`");
        $report['legacy_attachments'] = (int) $this->connection->fetchOne("SELECT COUNT(*) FROM {$legacy}.`attachments`");

        $attachments = $this->connection->fetchAllAssociative("SELECT id, location FROM {$legacy}.`attachments` ORDER BY id");

        foreach ($attachments as $attachment) {
            if (null === $this->attachmentSource($uploadsDir, (string) $attachment['location'])) {
                ++$report['attachments_missing_files'];
            }
        }

        $report['posts_with_thumb_markers'] = (int) $this->connection->fetchOne(
            "SELECT COUNT(*) FROM {$legacy}.`posts` WHERE message LIKE '%::thumb%'",
        );
        $report['posts_with_download_links'] = (int) $this->connection->fetchOne(
            "SELECT COUNT(*) FROM {$legacy}.`posts` WHERE message LIKE '%download.php%'",
        );

        return $report;
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyReport(bool $dryRun): array
    {
        return [
            'dry_run' => $dryRun,
            'legacy_users_with_posts' => 0,
            'users_admin_override' => 0,
            'users_email_match' => 0,
            'users_username_match' => 0,
            'users_new' => 0,
            'users_duplicate_merged' => 0,
            'users_renamed' => 0,
            'users_skipped_no_email' => 0,
            'legacy_forums' => 0,
            'forums_created' => 0,
            'legacy_topics' => 0,
            'topics_created' => 0,
            'legacy_posts' => 0,
            'posts_created' => 0,
            'legacy_attachments' => 0,
            'attachments_created' => 0,
            'attachments_copied' => 0,
            'attachments_missing_files' => 0,
            'messages_rewritten' => 0,
            'message_unresolved_attachments' => 0,
            'posts_with_thumb_markers' => 0,
            'posts_with_download_links' => 0,
            'warnings' => [],
        ];
    }

    /**
     * @return array<int, int>
     */
    private function existingLegacyMap(string $table): array
    {
        $rows = $this->connection->fetchAllAssociative(
            "SELECT legacy_id, id FROM `{$table}` WHERE legacy_id IS NOT NULL",
        );
        $map = [];

        foreach ($rows as $row) {
            $map[(int) $row['legacy_id']] = (int) $row['id'];
        }

        return $map;
    }

    /**
     * @param list<array{0: int, 1: object}> $pending
     * @param array<int, int>                $map
     */
    private function flushPending(array &$pending, array &$map): void
    {
        if ([] === $pending) {
            return;
        }

        $this->entityManager->flush();

        foreach ($pending as [$legacyId, $entity]) {
            $map[$legacyId] = (int) $entity->getId();
        }

        $this->entityManager->clear();
        $pending = [];
    }

    /**
     * @param array<string, mixed> $report
     */
    private function restoreAttachmentFile(string $uploadsDir, int $legacyId, int $attachmentId, string $location, array &$report): void
    {
        $stored = $this->connection->fetchAssociative('SELECT file_name, created_at FROM forum_attachment WHERE id = ?', [$attachmentId]);

        if (!\is_array($stored) || '' === (string) $stored['file_name']) {
            return;
        }

        $createdAt = new \DateTimeImmutable((string) $stored['created_at']);
        $target = $this->projectDir.'/public/static/forum/'.$createdAt->format('Y/m/d').'/'.(string) $stored['file_name'];

        if (\is_file($target)) {
            return;
        }

        $source = $this->attachmentSource($uploadsDir, $location);
        $this->copyAttachmentFile($source, $legacyId, $createdAt, (string) $stored['file_name'], $location, $report);
    }

    /**
     * @param array<string, mixed> $report
     */
    private function copyAttachmentFile(
        ?string $source,
        int $legacyId,
        \DateTimeImmutable $createdAt,
        string $fileName,
        string $location,
        array &$report,
    ): void {
        if (null === $source) {
            ++$report['attachments_missing_files'];
            $report['warnings'][] = \sprintf('Вложение #%d: файл "%s" не найден.', $legacyId, $location);

            return;
        }

        $target = $this->projectDir.'/public/static/forum/'.$createdAt->format('Y/m/d').'/'.$fileName;
        $this->filesystem->mkdir(\dirname($target));
        $this->filesystem->copy($source, $target, true);
        ++$report['attachments_copied'];
    }

    /**
     * @param list<array{0: int, 1: ForumAttachment, 2: string, 3: string}> $pending
     * @param array<int, array{id: int, mime: string, name: string}>        $map
     */
    private function flushPendingAttachments(array &$pending, array &$map): void
    {
        if ([] === $pending) {
            return;
        }

        $this->entityManager->flush();

        foreach ($pending as [$legacyId, $attachment, $mime, $name]) {
            $map[$legacyId] = [
                'id' => (int) $attachment->getId(),
                'mime' => $mime,
                'name' => $name,
            ];
        }

        $this->entityManager->clear();
        $pending = [];
    }

    private function attachmentSource(string $uploadsDir, string $location): ?string
    {
        $base = \realpath($uploadsDir);

        if (false === $base) {
            return null;
        }

        $location = \str_replace('\\', '/', $location);
        $candidates = [
            $base.\DIRECTORY_SEPARATOR.\ltrim($location, '/'),
            $base.\DIRECTORY_SEPARATOR.\basename($location),
        ];

        foreach ($candidates as $candidate) {
            $real = \realpath($candidate);

            if (false !== $real && \is_file($real) && Path::isBasePath($base, $real)) {
                return $real;
            }
        }

        return null;
    }

    private function dateFromTimestamp(int $timestamp): \DateTimeImmutable
    {
        $date = new \DateTimeImmutable();

        return $timestamp > 0 ? $date->setTimestamp($timestamp) : $date;
    }

    private function normalizeEmail(string $email): string
    {
        return \mb_strtolower(\trim($email));
    }

    private function normalizeUsername(string $username): string
    {
        return \mb_strtolower(\trim($username));
    }
}
