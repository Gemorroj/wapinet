<?php

namespace App\Command;

use App\Repository\TagRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;

#[AsCommand(
    name: 'app:tags:recount',
    description: 'Recalculate the file count for every tag (scheduled daily)',
)]
#[AsPeriodicTask('1 day')]
class TagsRecountCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly TagRepository $tagRepository,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setHelp(
                <<<EOT
                    The <info>app:tags:recount</info> command recalculates the file count for every tag:

                      <info>php bin/console app:tags:recount</info>

                    Runs once a day via the Symfony Scheduler.
                    EOT
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $counts = [];

        foreach ($this->entityManager->getConnection()->fetchAllAssociative('SELECT tag_id, COUNT(*) AS cnt FROM file_tags GROUP BY tag_id') as $row) {
            $counts[(int) $row['tag_id']] = (int) $row['cnt'];
        }

        $tags = $this->tagRepository->findAll();
        $progressBar = $io->createProgressBar(\count($tags));
        $progressBar->start();

        $fixedCounts = 0;

        foreach ($tags as $tag) {
            $progressBar->advance();
            $count = $counts[(int) $tag->getId()] ?? 0;

            if ($count !== $tag->getCount()) {
                $tag->setCount($count);
                $this->entityManager->persist($tag);
                ++$fixedCounts;
            }
        }

        $this->entityManager->flush();

        $message = 'Fixed '.$fixedCounts.' tags count.';
        $this->logger->notice($this->getName().': '.$message);
        $io->success($message);

        return Command::SUCCESS;
    }
}
