<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Entity\File;
use App\Enum\FileCategory;
use App\Repository\FileCategoryFilter;
use App\Tests\WebTestCaseWapinet;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

final class FileCategoryFilterTest extends WebTestCaseWapinet
{
    /** @var list<int> */
    private array $fileIds = [];

    protected function tearDown(): void
    {
        if ([] !== $this->fileIds) {
            $connection = static::getContainer()->get(Connection::class);
            $connection->executeStatement('DELETE FROM file WHERE id IN (?)', [$this->fileIds], [ArrayParameterType::INTEGER]);
        }

        parent::tearDown();
    }

    public function testFilterMatchesClassificationForEdgeCaseMimeTypes(): void
    {
        static::createClient();
        $connection = static::getContainer()->get(Connection::class);
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $ids = [];

        foreach ([
            ['image/pdf', 'document.pdf'],
            ['application/pls+xml', 'radio.pls'],
            ['application/zip', 'APP.APK'],
            ['application/vnd.rar', 'archive.apk'],
            ['application/x-java-archive', 'app.jar'],
        ] as $index => [$mime, $name]) {
            $hash = \md5('category-'.\bin2hex(\random_bytes(8)));
            $connection->insert('file', [
                'ip' => '127.0.0.1',
                'browser' => 'test',
                'created_at' => new \DateTimeImmutable()->format('Y-m-d H:i:s'),
                'count_views' => 0,
                'mime_type' => $mime,
                'file_size' => 1,
                'file_name' => $name,
                'original_file_name' => $name,
                'description' => '',
                'hash' => $hash,
                'hidden' => 0,
                'password' => null,
            ]);
            $ids[] = (int) $connection->lastInsertId();
        }

        $this->fileIds = $ids;

        static::assertSame([$ids[0]], $this->findByCategory($entityManager, FileCategory::Office, $ids));
        static::assertSame([$ids[1]], $this->findByCategory($entityManager, FileCategory::Playlist, $ids));
        static::assertSame([$ids[2]], $this->findByCategory($entityManager, FileCategory::Android, $ids));
        static::assertSame([$ids[3]], $this->findByCategory($entityManager, FileCategory::Archive, $ids));
        static::assertSame([$ids[4]], $this->findByCategory($entityManager, FileCategory::Other, $ids));

        $classified = [];

        foreach ($entityManager->getRepository(File::class)->findBy(['id' => $ids]) as $file) {
            $classified[$file->getId()] = FileCategory::fromFile($file);
        }

        static::assertSame(FileCategory::Office, $classified[$ids[0]]);
        static::assertSame(FileCategory::Playlist, $classified[$ids[1]]);
        static::assertSame(FileCategory::Android, $classified[$ids[2]]);
        static::assertSame(FileCategory::Archive, $classified[$ids[3]]);
        static::assertSame(FileCategory::Other, $classified[$ids[4]]);
    }

    /**
     * @param list<int> $ids
     *
     * @return list<int>
     */
    private function findByCategory(EntityManagerInterface $entityManager, FileCategory $category, array $ids): array
    {
        $queryBuilder = $entityManager->createQueryBuilder()
            ->select('f.id')
            ->from(File::class, 'f')
            ->where('f.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->orderBy('f.id');

        FileCategoryFilter::apply($queryBuilder, $category);

        return \array_map(
            static fn (mixed $id): int => (int) $id,
            $queryBuilder->getQuery()->getSingleColumnResult(),
        );
    }
}
