<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Online;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Online>
 *
 * @method Online|null find($id, $lockMode = null, $lockVersion = null)
 * @method Online|null findOneBy(array $criteria, array $orderBy = null)
 * @method Online[]    findAll()
 * @method Online[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
final class OnlineRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Online::class);
    }

    /**
     * @return Online[]
     */
    public function getRecent(int $limit = 500): array
    {
        return $this->createQueryBuilder('o')
            ->orderBy('o.datetime', \SortDirection::Descending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countAll(): int
    {
        return $this->count([]);
    }

    public function cleanup(\DateTimeInterface $lifetime): void
    {
        $this->getEntityManager()->createQuery('DELETE FROM App\Entity\Online o WHERE o.datetime < :lifetime')
             ->setParameter('lifetime', $lifetime)
             ->execute();
    }

    public function upsert(string $ip, string $browser, string $path, \DateTimeImmutable $datetime): void
    {
        $datetimeValue = $datetime->format('Y-m-d H:i:s');

        $this->getEntityManager()->getConnection()->executeStatement(
            'INSERT INTO online (`datetime`, ip, browser, path) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `datetime` = ?, path = ?',
            [$datetimeValue, $ip, $browser, $path, $datetimeValue, $path],
        );
    }
}
