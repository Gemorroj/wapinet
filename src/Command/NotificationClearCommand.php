<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\NotificationRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;

#[AsCommand(
    name: 'app:notifications:clear',
    description: 'Delete read notifications older than the given lifetime (scheduled daily)',
)]
#[AsPeriodicTask('1 day')]
class NotificationClearCommand extends Command
{
    public function __construct(private readonly NotificationRepository $notificationRepository, private readonly LoggerInterface $logger)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setDefinition([
                new InputArgument('lifetime', InputArgument::OPTIONAL, 'The lifetime timeout', '90 days'),
            ])
            ->setHelp(
                <<<EOT
                    The <info>app:notifications:clear</info> command removes read notifications older than the given lifetime:

                      <info>php bin/console app:notifications:clear "90 days"</info>

                    Runs once a day via the Symfony Scheduler.
                    EOT
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $lifetime = $input->getArgument('lifetime');
        $count = $this->notificationRepository->deleteReadBefore(new \DateTimeImmutable('-'.$lifetime));

        $message = 'Deleted '.$count.' notifications.';
        $this->logger->notice($this->getName().': '.$message);
        $io->success($message);

        return Command::SUCCESS;
    }
}
