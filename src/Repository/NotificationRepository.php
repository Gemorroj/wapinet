<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Notification;
use App\Entity\User;
use App\Enum\NotificationSource;
use App\Enum\NotificationType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Notification>
 *
 * @method Notification|null find($id, $lockMode = null, $lockVersion = null)
 * @method Notification|null findOneBy(array $criteria, array $orderBy = null)
 * @method Notification[]    findAll()
 * @method Notification[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
final class NotificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Notification::class);
    }

    public function getListQueryBuilder(User $user, bool $unreadOnly): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('n')
            ->where('n.user = :user')
            ->setParameter('user', $user)
            ->orderBy('n.createdAt', \SortDirection::Descending)
            ->addOrderBy('n.id', \SortDirection::Descending);

        if ($unreadOnly) {
            $queryBuilder->andWhere('n.readAt IS NULL');
        }

        return $queryBuilder;
    }

    public function countUnread(User $user): int
    {
        return (int) $this->createQueryBuilder('n')
            ->select('COUNT(n.id)')
            ->where('n.user = :user')
            ->andWhere('n.readAt IS NULL')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function markRead(Notification $notification): void
    {
        $notification->markRead();
        $this->getEntityManager()->flush();
    }

    public function markAllRead(User $user): int
    {
        return (int) $this->createQueryBuilder('n')
            ->update()
            ->set('n.readAt', ':readAt')
            ->where('n.user = :user')
            ->andWhere('n.readAt IS NULL')
            ->setParameter('readAt', new \DateTimeImmutable())
            ->setParameter('user', $user)
            ->getQuery()
            ->execute();
    }

    public function markForumTopicRead(User $user, int $topicId): int
    {
        return (int) $this->createQueryBuilder('n')
            ->update()
            ->set('n.readAt', ':readAt')
            ->where('n.user = :user')
            ->andWhere('n.sourceType = :sourceType')
            ->andWhere('n.sourceId = :sourceId')
            ->andWhere('n.readAt IS NULL')
            ->setParameter('readAt', new \DateTimeImmutable())
            ->setParameter('user', $user)
            ->setParameter('sourceType', NotificationSource::ForumTopic->value)
            ->setParameter('sourceId', $topicId)
            ->getQuery()
            ->execute();
    }

    /**
     * @param list<int> $topicIds
     *
     * @return list<int>
     */
    public function findUnreadForumTopicIds(User $user, array $topicIds): array
    {
        if ([] === $topicIds) {
            return [];
        }

        $ids = $this->createQueryBuilder('n')
            ->select('n.sourceId')
            ->where('n.user = :user')
            ->andWhere('n.sourceType = :sourceType')
            ->andWhere('n.sourceId IN (:topicIds)')
            ->andWhere('n.readAt IS NULL')
            ->setParameter('user', $user)
            ->setParameter('sourceType', NotificationSource::ForumTopic->value)
            ->setParameter('topicIds', $topicIds)
            ->getQuery()
            ->getSingleColumnResult();

        return \array_map(static fn (mixed $id): int => (int) $id, $ids);
    }

    /**
     * @param list<int> $userIds
     */
    public function upsertForumReplies(array $userIds, int $topicId, string $subject, string $url, ?string $actor = null): void
    {
        if ([] === $userIds) {
            return;
        }

        $now = new \DateTimeImmutable()->format('Y-m-d H:i:s');
        $dedupeKey = NotificationSource::ForumTopic->value.':'.$topicId;
        $subject = \mb_substr($subject, 0, 255, 'UTF-8');
        $placeholders = [];
        $parameters = [];

        foreach ($userIds as $userId) {
            $placeholders[] = '(?, ?, ?, ?, ?, ?, ?, ?, ?, NULL)';
            \array_push(
                $parameters,
                $userId,
                NotificationType::ForumReply->value,
                NotificationSource::ForumTopic->value,
                $topicId,
                $dedupeKey,
                $subject,
                $url,
                $actor,
                $now,
            );
        }

        $sql = 'INSERT INTO notification (user_id, type, source_type, source_id, dedupe_key, subject, url, actor, created_at, read_at) VALUES '
            .\implode(', ', $placeholders)
            .' AS new ON DUPLICATE KEY UPDATE type = new.type, source_type = new.source_type, source_id = new.source_id, subject = new.subject, url = new.url, actor = new.actor, created_at = new.created_at, read_at = NULL';

        $this->getEntityManager()->getConnection()->executeStatement($sql, $parameters);
    }

    public function deleteBySource(NotificationSource $sourceType, int $sourceId): int
    {
        return (int) $this->createQueryBuilder('n')
            ->delete()
            ->where('n.sourceType = :sourceType')
            ->andWhere('n.sourceId = :sourceId')
            ->setParameter('sourceType', $sourceType->value)
            ->setParameter('sourceId', $sourceId)
            ->getQuery()
            ->execute();
    }


    public function deleteForumTopicNotificationsByForum(int $forumId): int
    {
        // DQL DELETE cannot join a related table, so remove notifications for all topics of the forum in one statement.
        return (int) $this->getEntityManager()->getConnection()->executeStatement(
            'DELETE n FROM notification n JOIN forum_topic t ON t.id = n.source_id WHERE n.source_type = ? AND t.forum_id = ?',
            [NotificationSource::ForumTopic->value, $forumId],
        );
    }

    public function deleteForumTopicForUser(User $user, int $topicId): int
    {
        return (int) $this->createQueryBuilder('n')
            ->delete()
            ->where('n.user = :user')
            ->andWhere('n.sourceType = :sourceType')
            ->andWhere('n.sourceId = :sourceId')
            ->setParameter('user', $user)
            ->setParameter('sourceType', NotificationSource::ForumTopic->value)
            ->setParameter('sourceId', $topicId)
            ->getQuery()
            ->execute();
    }

    public function deleteReadBefore(\DateTimeInterface $before): int
    {
        return (int) $this->createQueryBuilder('n')
            ->delete()
            ->where('n.readAt IS NOT NULL')
            ->andWhere('n.readAt <= :before')
            ->setParameter('before', $before)
            ->getQuery()
            ->execute();
    }
}
