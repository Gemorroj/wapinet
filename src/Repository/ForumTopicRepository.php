<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Forum;
use App\Entity\ForumTopic;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ForumTopic>
 *
 * @method ForumTopic|null find($id, $lockMode = null, $lockVersion = null)
 * @method ForumTopic|null findOneBy(array $criteria, array $orderBy = null)
 * @method ForumTopic[]    findAll()
 * @method ForumTopic[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
final class ForumTopicRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ForumTopic::class);
    }

    public function getListQueryBuilder(Forum $forum): QueryBuilder
    {
        return $this->createQueryBuilder('t')
            ->join('t.forum', 'f')
            ->addSelect('f')
            ->leftJoin('t.user', 'u')
            ->addSelect('u')
            ->where('t.forum = :forum')
            ->setParameter('forum', $forum)
            ->orderBy('t.sticky', \SortDirection::Descending)
            ->addOrderBy('t.lastPostAt', \SortDirection::Descending)
            ->addOrderBy('t.id', \SortDirection::Descending);
    }

    public function countByUser(User $user): int
    {
        return $this->count(['user' => $user]);
    }

    public function incrementViews(ForumTopic $topic): void
    {
        $id = $topic->getId();

        if (null === $id) {
            return;
        }

        $this->createQueryBuilder('t')
            ->update()
            ->set('t.views', 't.views + 1')
            ->where('t.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->execute();

        $topic->setViews($topic->getViews() + 1);
    }
}
