<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Online;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Clock\ClockInterface;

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
    public function __construct(ManagerRegistry $registry, private readonly ClockInterface $clock)
    {
        parent::__construct($registry, Online::class);
    }

    /**
     * @return Online[]
     */
    public function getRecent(int $limit = 500): array
    {
        return $this->createQueryBuilder('o')
            ->where('o.datetime >= :lifetime')
            ->setParameter('lifetime', $this->lifetime())
            ->orderBy('o.datetime', \SortDirection::Descending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countActive(): int
    {
        return (int) $this->createQueryBuilder('o')
            ->select('COUNT(o.id)')
            ->where('o.datetime >= :lifetime')
            ->setParameter('lifetime', $this->lifetime())
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function cleanup(\DateTimeInterface $lifetime): void
    {
        $this->getEntityManager()->createQuery('DELETE FROM App\Entity\Online o WHERE o.datetime < :lifetime')
             ->setParameter('lifetime', $lifetime)
             ->execute();
    }

    private function lifetime(): \DateTimeImmutable
    {
        return $this->clock->now()->modify('-'.User::LIFETIME);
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
