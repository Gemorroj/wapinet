<?php

namespace App\Command;

use App\Entity\File;
use App\Enum\NotificationSource;
use App\Service\FileManager;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Vich\UploaderBundle\Command\CleanupCommand;

#[AsCommand(
    name: 'app:files:clear',
    description: 'Delete files older than the given lifetime and clean up orphaned uploads',
)]
class FilesClearCommand extends Command
{
    private const int CHUNK_SIZE = 200;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FileManager $fileManager,
        private readonly Filesystem $filesystem,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('lifetime', InputArgument::OPTIONAL, 'The lifetime timeout', '1 year')
            ->addOption('cleanup-min-age', null, InputOption::VALUE_REQUIRED, 'Minimum age in minutes for orphaned files removed by vich:cleanup', CleanupCommand::DEFAULT_MIN_AGE_MINUTES)
            ->setHelp(
                <<<EOT
                    The <info>app:files:clear</info> command deletes files older than the given lifetime:

                      <info>php bin/console app:files:clear "1 year"</info>

                    Orphaned files (present on disk, but not referenced in DB) are
                    removed via the <info>vich:cleanup</info> command.
                    EOT
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $lifetime = $input->getArgument('lifetime');
        $dateTime = new \DateTime('-'.$lifetime);

        $cacheDir = $this->projectDir.'/public/media/cache/thumbnail/static/file';

        $ids = \array_map(
            static fn (mixed $id): int => (int) $id,
            $this->entityManager
                ->createQuery('SELECT f.id FROM App\Entity\File f WHERE f.createdAt < :date')
                ->setParameter('date', $dateTime)
                ->getSingleColumnResult(),
        );

        foreach (\array_chunk($ids, self::CHUNK_SIZE) as $chunk) {
            $files = $this->entityManager->getRepository(File::class)->findBy(['id' => $chunk]);

            foreach ($files as $file) {
                $this->fileManager->cleanupFile($file);
            }

            $this->entityManager
                ->createQuery('DELETE FROM App\Entity\Notification n WHERE n.sourceType = :sourceType AND n.sourceId IN (:sourceIds)')
                ->setParameter('sourceType', NotificationSource::File->value)
                ->setParameter('sourceIds', $chunk)
                ->execute();
            $this->entityManager->clear();
        }

        // удаляем из БД
        $dbDeleted = $this->entityManager
            ->createQuery('DELETE FROM App\Entity\File f WHERE f.createdAt < :date')
            ->setParameter('date', $dateTime)
            ->execute();

        // полностью чистим кэш (превьюшки)
        $this->filesystem->remove($cacheDir);

        $message = \sprintf('Files over "%s" are removed. Removed "%d" rows from DB.', $lifetime, $dbDeleted);
        $this->logger->notice($this->getName().': '.$message);
        $io->success($message);

        // удаляем осиротевшие файлы через vich:cleanup
        // (DQL DELETE выше не вызывает Doctrine-листенеры Vich, поэтому ставшие
        // бесхозными файлы на диске подбирает именно эта команда)
        $application = $this->getApplication();
        if (null === $application) {
            throw new \LogicException('Command application is not set.');
        }

        return $application->find('vich:cleanup')->run(new ArrayInput([
            '--force' => true,
            '--min-age' => $input->getOption('cleanup-min-age'),
        ]), $output);
    }
}
