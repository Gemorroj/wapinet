<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ForumPost;
use App\Entity\ForumTopic;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ForumPost>
 *
 * @method ForumPost|null find($id, $lockMode = null, $lockVersion = null)
 * @method ForumPost|null findOneBy(array $criteria, array $orderBy = null)
 * @method ForumPost[]    findAll()
 * @method ForumPost[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
final class ForumPostRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ForumPost::class);
    }

    public function getListQueryBuilder(ForumTopic $topic): QueryBuilder
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.user', 'u')
            ->addSelect('u')
            ->where('p.topic = :topic')
            ->setParameter('topic', $topic)
            ->orderBy('p.id', \SortDirection::Ascending);
    }

    public function countByUser(User $user): int
    {
        return $this->count(['user' => $user]);
    }

    public function countUpTo(ForumPost $post): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.topic = :topic')
            ->andWhere('p.id <= :id')
            ->setParameter('topic', $post->getTopic())
            ->setParameter('id', $post->getId())
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function isFirstPost(ForumPost $post): bool
    {
        $firstId = $this->createQueryBuilder('p')
            ->select('MIN(p.id)')
            ->where('p.topic = :topic')
            ->setParameter('topic', $post->getTopic())
            ->getQuery()
            ->getSingleScalarResult();

        return null !== $firstId && (int) $firstId === (int) $post->getId();
    }

    /**
     * @param list<int> $topicIds
     *
     * @return array<int, array{replies: int, lastPostId: ?int}>
     */
    public function findStatsByTopicIds(array $topicIds): array
    {
        if ([] === $topicIds) {
            return [];
        }

        $rows = $this->createQueryBuilder('p')
            ->select('t.id AS topicId, COUNT(p.id) AS posts, MAX(p.id) AS lastPostId')
            ->join('p.topic', 't')
            ->where('t.id IN (:ids)')
            ->setParameter('ids', $topicIds)
            ->groupBy('t.id')
            ->getQuery()
            ->getArrayResult();

        $stats = [];

        foreach ($rows as $row) {
            $stats[(int) $row['topicId']] = [
                'replies' => \max(0, (int) $row['posts'] - 1),
                'lastPostId' => null !== $row['lastPostId'] ? (int) $row['lastPostId'] : null,
            ];
        }

        return $stats;
    }

    public function getLatestPostAt(ForumTopic $topic): ?\DateTimeImmutable
    {
        $value = $this->createQueryBuilder('p')
            ->select('MAX(p.createdAt)')
            ->where('p.topic = :topic')
            ->setParameter('topic', $topic)
            ->getQuery()
            ->getSingleScalarResult();

        return null !== $value ? new \DateTimeImmutable((string) $value) : null;
    }

    /**
     * @param list<int> $ids
     *
     * @return list<ForumPost>
     */
    public function findByIds(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        $posts = $this->createQueryBuilder('p')
            ->leftJoin('p.user', 'u')
            ->addSelect('u')
            ->leftJoin('p.topic', 't')
            ->addSelect('t')
            ->leftJoin('t.forum', 'f')
            ->addSelect('f')
            ->where('p.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();

        $byId = [];

        foreach ($posts as $post) {
            $byId[(int) $post->getId()] = $post;
        }

        $ordered = [];

        foreach ($ids as $id) {
            if (isset($byId[$id])) {
                $ordered[] = $byId[$id];
            }
        }

        return $ordered;
    }
}
