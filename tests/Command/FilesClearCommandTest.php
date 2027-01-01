<?php

namespace App\Tests\Command;

use App\Command\FilesClearCommand;
use App\Entity\File;
use App\Service\FileManager;
use Liip\ImagineBundle\Imagine\Cache\CacheManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Query;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpFoundation\File\File as BaseFile;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Vich\UploaderBundle\Storage\StorageInterface;
use Vich\UploaderBundle\Templating\Helper\UploaderHelper;

#[AsCommand(name: 'vich:cleanup')]
class FakeCleanupCommand extends Command
{
    public ?bool $forced = null;
    public mixed $minAge = null;
    public int $exitCode = Command::SUCCESS;

    protected function configure(): void
    {
        $this
            ->addOption('force', null, InputOption::VALUE_NONE)
            ->addOption('min-age', null, InputOption::VALUE_REQUIRED);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->forced = (bool) $input->getOption('force');
        $this->minAge = $input->getOption('min-age');

        return $this->exitCode;
    }
}

class FilesClearCommandTest extends TestCase
{
    private const string PROJECT_DIR = '/project';
    private const string CACHE_DIR = '/project/public/media/cache/thumbnail/static/file';

    public function testRemovesOldRowsCleansDerivedFilesAndNotifications(): void
    {
        $path = (string) \tempnam(\sys_get_temp_dir(), 'wapinet_clear_');
        \file_put_contents($path, 'source');
        \file_put_contents($path.'.jpg', 'preview');
        $file11 = (new File())->setId(11)->setFile(new BaseFile($path, false));
        $file12 = (new File())->setId(12);
        $queryParams = [];
        $fixture = $this->createFixture($queryParams, [11, 12], [$file11, $file12], 2);
        ['tester' => $tester, 'cleanup' => $cleanup] = $fixture;

        try {
            $exitCode = $tester->execute(['lifetime' => '1 year']);
            static::assertFileDoesNotExist($path.'.jpg');
        } finally {
            @\unlink($path);
        }

        static::assertSame(Command::SUCCESS, $exitCode);
        // retention: old rows are deleted from DB
        static::assertArrayHasKey('date', $queryParams);
        static::assertInstanceOf(\DateTimeInterface::class, $queryParams['date']);
        static::assertEqualsWithDelta(new \DateTime('-1 year')->getTimestamp(), $queryParams['date']->getTimestamp(), 5);
        // orphaned files are delegated to vich:cleanup with a safety guard
        static::assertTrue($cleanup->forced);
        static::assertSame(60, $cleanup->minAge);
        static::assertStringContainsString('Removed "2" rows from DB', $tester->getDisplay());
    }

    public function testCustomMinAgeIsPassedThrough(): void
    {
        $queryParams = [];
        $fixture = $this->createFixture($queryParams, [], [], 0);
        ['tester' => $tester, 'cleanup' => $cleanup] = $fixture;

        static::assertSame(Command::SUCCESS, $tester->execute(['--cleanup-min-age' => 5]));
        static::assertEquals(5, $cleanup->minAge);
    }

    public function testCleanupFailurePropagatesExitCode(): void
    {
        $queryParams = [];
        $fixture = $this->createFixture($queryParams, [], [], 0);
        ['tester' => $tester, 'cleanup' => $cleanup] = $fixture;
        $cleanup->exitCode = Command::FAILURE;

        static::assertSame(Command::FAILURE, $tester->execute([]));
        // DB and cache steps still run before delegating
        static::assertArrayHasKey('date', $queryParams);
    }

    /**
     * @param array<string, mixed> $queryParams
     * @param list<int>            $ids
     * @param list<File>           $files
     *
     * @return array{tester: CommandTester, cleanup: FakeCleanupCommand}
     */
    private function createFixture(array &$queryParams, array $ids, array $files, int $deletedRows): array
    {
        $selectQuery = $this->createStub(Query::class);
        $selectQuery->method('setParameter')->willReturnSelf();
        $selectQuery->method('getSingleColumnResult')->willReturn($ids);

        $deleteQuery = $this->createStub(Query::class);
        $deleteQuery->method('setParameter')->willReturnCallback(static function (string|int $key, mixed $value) use (&$queryParams, $deleteQuery) {
            $queryParams[$key] = $value;

            return $deleteQuery;
        });
        $deleteQuery->method('execute')->willReturn($deletedRows);

        $notificationQuery = $this->createStub(Query::class);
        $notificationQuery->method('setParameter')->willReturnSelf();
        $notificationQuery->method('execute')->willReturn(0);

        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findBy')->willReturn($files);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->exactly([] === $ids ? 2 : 3))
            ->method('createQuery')
            ->willReturnCallback(static function (string $dql) use ($selectQuery, $deleteQuery, $notificationQuery): Query {
                if (\str_starts_with($dql, 'SELECT f.id')) {
                    return $selectQuery;
                }

                return \str_contains($dql, 'Notification') ? $notificationQuery : $deleteQuery;
            });
        $entityManager->method('getRepository')->willReturn($repository);
        $entityManager->expects($this->atMost(1))->method('clear');

        $filesystem = $this->createMock(Filesystem::class);
        $filesystem->expects($this->once())->method('remove')->with(self::CACHE_DIR);

        $logger = $this->createStub(LoggerInterface::class);
        $storage = $this->createStub(StorageInterface::class);
        $storage->method('resolveUri')->willReturn(null);
        $fileManager = new FileManager(
            new UploaderHelper($storage),
            $this->createStub(CacheManager::class),
            $this->createStub(PasswordHasherFactoryInterface::class),
            new Filesystem(),
        );
        $cleanup = new FakeCleanupCommand();
        $application = new Application();
        $application->addCommand($cleanup);

        $command = new FilesClearCommand($entityManager, $fileManager, $filesystem, self::PROJECT_DIR, $logger);
        $command->setApplication($application);

        return [
            'tester' => new CommandTester($command),
            'cleanup' => $cleanup,
        ];
    }
}
