<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Forum;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Forum>
 *
 * @method Forum|null find($id, $lockMode = null, $lockVersion = null)
 * @method Forum|null findOneBy(array $criteria, array $orderBy = null)
 * @method Forum[]    findAll()
 * @method Forum[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
final class ForumRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Forum::class);
    }

    /**
     * @return list<array{0: Forum, topics: int|string, posts: int|string, lastPostAt: ?string}>
     */
    public function findAllWithCounts(): array
    {
        return $this->createQueryBuilder('f')
            ->select('f')
            ->addSelect('COUNT(DISTINCT t.id) AS topics')
            ->addSelect('COUNT(DISTINCT p.id) AS posts')
            ->addSelect('MAX(p.createdAt) AS lastPostAt')
            ->leftJoin('App\Entity\ForumTopic', 't', 'WITH', 't.forum = f')
            ->leftJoin('App\Entity\ForumPost', 'p', 'WITH', 'p.topic = t')
            ->groupBy('f.id')
            ->orderBy('f.position', \SortDirection::Ascending)
            ->addOrderBy('f.id', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    public function getNextPosition(): int
    {
        $max = $this->createQueryBuilder('f')
            ->select('MAX(f.position)')
            ->getQuery()
            ->getSingleScalarResult();

        return null === $max ? 0 : (int) $max + 1;
    }

    public function getLatestPostAt(Forum $forum): ?\DateTimeImmutable
    {
        $value = $this->getEntityManager()
            ->createQuery('SELECT MAX(p.createdAt) FROM App\Entity\ForumPost p JOIN p.topic t WHERE t.forum = :forum')
            ->setParameter('forum', $forum)
            ->getSingleScalarResult();

        return null !== $value ? new \DateTimeImmutable((string) $value) : null;
    }

    public function countTopics(Forum $forum): int
    {
        return (int) $this->getEntityManager()
            ->createQuery('SELECT COUNT(t.id) FROM App\Entity\ForumTopic t WHERE t.forum = :forum')
            ->setParameter('forum', $forum)
            ->getSingleScalarResult();
    }

    public function countPosts(Forum $forum): int
    {
        return (int) $this->getEntityManager()
            ->createQuery('SELECT COUNT(p.id) FROM App\Entity\ForumPost p JOIN p.topic t WHERE t.forum = :forum')
            ->setParameter('forum', $forum)
            ->getSingleScalarResult();
    }
}
