<?php

namespace App\Repository;

use App\Entity\Tag;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Tag>
 *
 * @method Tag|null find($id, $lockMode = null, $lockVersion = null)
 * @method Tag|null findOneBy(array $criteria, array $orderBy = null)
 * @method Tag[]    findAll()
 * @method Tag[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
final class TagRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Tag::class);
    }

    /**
     * @return Tag[]
     */
    public function findLikeName(string $search, int $limit = 10): array
    {
        $qb = $this->createQueryBuilder('t');

        $search = '%'.\addcslashes($search, '%_').'%';

        $qb->where('t.name LIKE :search');
        $qb->setParameter('search', $search);

        $qb->orderBy('t.count', \SortDirection::Descending);
        $qb->addOrderBy('t.name', \SortDirection::Ascending);

        $qb->setMaxResults($limit);

        return $qb->getQuery()->execute();
    }

    public function getListQueryBuilder(?string $q = null): \Doctrine\ORM\QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('t');

        if (null !== $q && '' !== \trim($q)) {
            $queryBuilder
                ->andWhere('t.name LIKE :q')
                ->setParameter('q', '%'.\addcslashes(\trim($q), '%_').'%');
        }

        return $queryBuilder
            ->orderBy('t.count', \SortDirection::Descending)
            ->addOrderBy('t.name', \SortDirection::Ascending);
    }

    public function getTagsQuery(): \Doctrine\ORM\Query
    {
        return $this->createQueryBuilder('t')
            ->orderBy('t.count', \SortDirection::Descending)
            ->addOrderBy('t.name', \SortDirection::Ascending)
            ->getQuery();
    }

    public function getTagByName(string $name): ?Tag
    {
        return $this->createQueryBuilder('t')

            ->where('t.name = :name')
            ->setParameter('name', $name)

            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @param string[] $names Array of tag names
     *
     * @return ArrayCollection<Tag>
     */
    public function makeTags(array $names): ArrayCollection
    {
        if (!$names) {
            return new ArrayCollection();
        }

        $uniqueNames = [];

        foreach ($names as $name) {
            $name = \trim($name);

            if ('' === $name) {
                continue;
            }

            $uniqueNames[\mb_strtolower($name)] ??= $name;
        }

        if ([] === $uniqueNames) {
            return new ArrayCollection();
        }

        /** @var Tag[] $tags */
        $tags = $this->findBy(['name' => \array_values($uniqueNames)]);
        $loadedNames = [];

        foreach ($tags as $loadedTag) {
            $loadedNames[\mb_strtolower($loadedTag->getName())] = true;
        }

        $result = new ArrayCollection($tags);

        foreach ($uniqueNames as $key => $name) {
            if (isset($loadedNames[$key])) {
                continue;
            }

            $tag = new Tag();
            $tag->setName($name);
            $result->add($tag);
        }

        return $result;
    }

    /**
     * @return Tag[]
     */
    public function findEmptyTags(): array
    {
        return $this->createQueryBuilder('t')
            ->where('NOT EXISTS (SELECT ft.id FROM App\Entity\FileTags ft WHERE ft.tag = t)')
            ->getQuery()
            ->getResult();
    }
}
