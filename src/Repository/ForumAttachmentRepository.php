<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Forum;
use App\Entity\ForumAttachment;
use App\Entity\ForumPost;
use App\Entity\ForumTopic;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ForumAttachment>
 *
 * @method ForumAttachment|null find($id, $lockMode = null, $lockVersion = null)
 * @method ForumAttachment|null findOneBy(array $criteria, array $orderBy = null)
 * @method ForumAttachment[]    findAll()
 * @method ForumAttachment[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
final class ForumAttachmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ForumAttachment::class);
    }

    /**
     * @param list<int> $postIds
     *
     * @return array<int, list<ForumAttachment>>
     */
    public function findByPostIds(array $postIds): array
    {
        if ([] === $postIds) {
            return [];
        }

        $attachments = $this->createQueryBuilder('a')
            ->join('a.post', 'p')
            ->where('p.id IN (:ids)')
            ->setParameter('ids', $postIds)
            ->orderBy('a.id', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();

        $grouped = [];

        foreach ($attachments as $attachment) {
            $grouped[(int) $attachment->getPost()->getId()][] = $attachment;
        }

        return $grouped;
    }

    public function countByPost(ForumPost $post): int
    {
        return $this->count(['post' => $post]);
    }

    /**
     * @return list<ForumAttachment>
     */
    public function findByTopic(ForumTopic $topic): array
    {
        return $this->createQueryBuilder('a')
            ->join('a.post', 'p')
            ->where('p.topic = :topic')
            ->setParameter('topic', $topic)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<ForumAttachment>
     */
    public function findByForum(Forum $forum): array
    {
        return $this->createQueryBuilder('a')
            ->join('a.post', 'p')
            ->join('p.topic', 't')
            ->where('t.forum = :forum')
            ->setParameter('forum', $forum)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<ForumAttachment>
     */
    public function findByPost(ForumPost $post): array
    {
        return $this->findBy(['post' => $post], ['id' => \SortDirection::Ascending]);
    }
}
