<?php

namespace App\Command;

use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;

#[AsCommand(
    name: 'app:tmp:clear',
    description: 'Delete temporary files older than the given lifetime (scheduled daily)',
)]
#[AsPeriodicTask('1 day')]
class TmpClearCommand extends Command
{
    public function __construct(
        #[Autowire('%kernel.tmp_dir%')]
        private readonly string $tmpDir,
        private readonly Filesystem $filesystem,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setDefinition([
                new InputArgument('lifetime', InputArgument::OPTIONAL, 'The lifetime timeout', '1 day'),
            ])
            ->setHelp(
                <<<EOT
                    The <info>app:tmp:clear</info> command removes files older than the given lifetime from var/tmp:

                      <info>php bin/console app:tmp:clear "1 day"</info>

                    Runs once a day via the Symfony Scheduler.
                    EOT
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $lifetime = $input->getArgument('lifetime');

        $oldFiles = Finder::create()->date('< now - '.$lifetime)->in($this->tmpDir);
        $oldFileCount = $oldFiles->count();
        $this->filesystem->remove($oldFiles);

        $message = \sprintf('Files over "%s" are removed. Removed "%d" files.', $lifetime, $oldFileCount);
        $this->logger->notice($this->getName().': '.$message);
        $io->success($message);

        return Command::SUCCESS;
    }
}
