<?php

declare(strict_types=1);

namespace App\Command;

use App\Enum\NotificationSource;
use App\Repository\NotificationRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;

#[AsCommand(
    name: 'app:users:delete-inactive',
    description: 'Delete inactive users without any activity (scheduled daily)',
)]
#[AsPeriodicTask('1 day')]
final class UsersDeleteInactiveCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $userRepository,
        private readonly NotificationRepository $notificationRepository,
        private readonly ClockInterface $clock,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('lifetime', InputArgument::OPTIONAL, 'The inactivity timeout', '3 years')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show how many users would be deleted without deleting them')
            ->setHelp(
                <<<EOT
                    The <info>app:users:delete-inactive</info> command deletes users who have been inactive longer than the given lifetime and have no associated activity:

                      <info>php bin/console app:users:delete-inactive "3 years"</info>

                    Use <info>--dry-run</info> to only count matching users:

                      <info>php bin/console app:users:delete-inactive --dry-run</info>

                    Runs once a day via the Symfony Scheduler.
                    EOT
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $lifetime = (string) $input->getArgument('lifetime');
        $users = $this->userRepository->findInactiveWithoutActivity($this->clock->now()->modify('-'.$lifetime));

        if ($input->getOption('dry-run')) {
            $message = \sprintf('Would delete "%d" inactive users.', \count($users));
            $this->logger->notice($this->getName().': '.$message);
            $io->success($message);

            return Command::SUCCESS;
        }

        $deleted = 0;
        $errors = 0;

        foreach ($users as $user) {
            $userId = (int) $user->getId();

            try {
                $this->notificationRepository->deleteBySource(NotificationSource::User, $userId);
                $this->entityManager->remove($user);
                ++$deleted;
            } catch (\Throwable $exception) {
                ++$errors;
                $this->logger->error($this->getName().': user #'.$userId.': '.$exception->getMessage(), ['exception' => $exception]);
            }
        }

        $this->entityManager->flush();

        $message = \sprintf('Deleted "%d" inactive users.', $deleted);
        $this->logger->notice($this->getName().': '.$message);
        $io->success($message);

        if ($errors > 0) {
            $this->logger->error($this->getName().': '.$errors.' users failed to delete.');
            $io->error(\sprintf('%d users failed to delete.', $errors));

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
