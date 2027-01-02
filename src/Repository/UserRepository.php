<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Security\User\UserLoaderInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<User>
 *
 * @method User|null find($id, $lockMode = null, $lockVersion = null)
 * @method User|null findOneBy(array $criteria, array $orderBy = null)
 * @method User[]    findAll()
 * @method User[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
final class UserRepository extends ServiceEntityRepository implements UserLoaderInterface, PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry, private readonly ClockInterface $clock)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * @return list<User>
     */
    public function getNewsSubscribers(): array
    {
        /** @var list<User> $users */
        $users = $this->createQueryBuilder('u')
            ->innerJoin('u.subscriber', 's')
            ->where('u.enabled = 1')
            ->andWhere('s.emailNews = 1')
            ->getQuery()
            ->getResult();

        return $users;
    }

    /**
     * Users without content or social ties; their notifications, API tokens and
     * forum subscriptions are removed by foreign-key cascades. Admins are skipped.
     *
     * @return list<User>
     */
    public function findInactiveWithoutActivity(\DateTimeInterface $before): array
    {
        /** @var list<User> $users */
        $users = $this->createQueryBuilder('u')
            ->where('u.createdAt < :before')
            ->andWhere('(u.updatedAt IS NULL OR u.updatedAt < :before)')
            ->andWhere('(u.lastActivity IS NULL OR u.lastActivity < :before)')
            ->andWhere('(u.roles IS NULL OR u.roles NOT LIKE :adminRole)')
            ->andWhere('NOT EXISTS (SELECT f.id FROM App\Entity\File f WHERE f.user = u)')
            ->andWhere('NOT EXISTS (SELECT g.id FROM App\Entity\Gist g WHERE g.user = u)')
            ->andWhere('NOT EXISTS (SELECT gb.id FROM App\Entity\Guestbook gb WHERE gb.user = u)')
            ->andWhere('NOT EXISTS (SELECT ft.id FROM App\Entity\ForumTopic ft WHERE ft.user = u)')
            ->andWhere('NOT EXISTS (SELECT fp.id FROM App\Entity\ForumPost fp WHERE fp.user = u)')
            ->andWhere('NOT EXISTS (SELECT uf.id FROM App\Entity\UserFriend uf WHERE uf.user = u OR uf.friend = u)')
            ->setParameter('before', $before)
            ->setParameter('adminRole', '%ROLE_ADMIN%')
            ->getQuery()
            ->getResult();

        return $users;
    }

    public function getOnlineUsersQuery(): Query
    {
        return $this->createQueryBuilder('u')
            ->where('u.enabled = 1')
            ->andWhere('u.lastActivity > :lastActivity')
            ->setParameter('lastActivity', $this->clock->now()->modify('-'.User::LIFETIME))
            ->orderBy('u.username', \SortDirection::Ascending)
            ->getQuery();
    }

    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new \InvalidArgumentException('Expected an instance of '.User::class.'.');
        }

        $user->setSalt(null);
        $user->setPassword($newHashedPassword);

        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    public function loadUserByIdentifier(string $identifier): ?User
    {
        return $this->createQueryBuilder('u')
            ->where('u.username = :identifier')
            ->setParameter('identifier', $identifier)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function getListQueryBuilder(?string $q = null): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('u');

        if (null !== $q && '' !== \trim($q)) {
            $queryBuilder
                ->andWhere('u.id LIKE :q OR u.username LIKE :q OR u.email LIKE :q OR u.info LIKE :q OR u.vk LIKE :q')
                ->setParameter('q', '%'.\addcslashes(\trim($q), '%_').'%');
        }

        return $queryBuilder->orderBy('u.id', \SortDirection::Descending);
    }
}
