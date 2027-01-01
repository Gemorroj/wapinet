<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ForumSubscription;
use App\Entity\ForumTopic;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ForumSubscription>
 *
 * @method ForumSubscription|null find($id, $lockMode = null, $lockVersion = null)
 * @method ForumSubscription|null findOneBy(array $criteria, array $orderBy = null)
 * @method ForumSubscription[]    findAll()
 * @method ForumSubscription[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
final class ForumSubscriptionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ForumSubscription::class);
    }

    public function findForUser(User $user, ForumTopic $topic): ?ForumSubscription
    {
        return $this->findOneBy(['user' => $user, 'topic' => $topic]);
    }

    public function subscribe(User $user, ForumTopic $topic): void
    {
        // INSERT IGNORE keeps repeated requests idempotent.
        $this->getEntityManager()->getConnection()->executeStatement(
            'INSERT IGNORE INTO forum_subscription (user_id, topic_id, created_at) VALUES (?, ?, ?)',
            [
                $user->getId(),
                $topic->getId(),
                new \DateTimeImmutable()->format('Y-m-d H:i:s'),
            ],
        );
    }

    public function unsubscribe(User $user, ForumTopic $topic): void
    {
        $this->createQueryBuilder('s')
            ->delete()
            ->where('s.user = :user')
            ->andWhere('s.topic = :topic')
            ->setParameter('user', $user)
            ->setParameter('topic', $topic)
            ->getQuery()
            ->execute();
    }

    /**
     * @param list<int> $topicIds
     *
     * @return list<int>
     */
    public function findSubscribedTopicIds(User $user, array $topicIds): array
    {
        if ([] === $topicIds) {
            return [];
        }

        $ids = $this->createQueryBuilder('s')
            ->select('t.id')
            ->join('s.topic', 't')
            ->where('s.user = :user')
            ->andWhere('t.id IN (:topicIds)')
            ->setParameter('user', $user)
            ->setParameter('topicIds', $topicIds)
            ->getQuery()
            ->getSingleColumnResult();

        return \array_map(static fn (mixed $id): int => (int) $id, $ids);
    }

    public function getListQueryBuilder(User $user): QueryBuilder
    {
        return $this->createQueryBuilder('s')
            ->select('s', 't', 'f', 'u')
            ->join('s.topic', 't')
            ->join('t.forum', 'f')
            ->leftJoin('t.user', 'u')
            ->where('s.user = :user')
            ->setParameter('user', $user)
            ->orderBy('t.lastPostAt', \SortDirection::Descending)
            ->addOrderBy('t.id', \SortDirection::Descending);
    }

    /**
     * @return list<int>
     */
    public function findSubscriberIds(ForumTopic $topic): array
    {
        $ids = $this->createQueryBuilder('s')
            ->select('u.id')
            ->join('s.user', 'u')
            ->where('s.topic = :topic')
            ->setParameter('topic', $topic)
            ->getQuery()
            ->getSingleColumnResult();

        return \array_map(static fn (mixed $id): int => (int) $id, $ids);
    }
}
