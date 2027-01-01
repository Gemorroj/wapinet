<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\Forum\ForumMigrator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(
    name: 'app:forum:migrate',
    description: 'Import PunBB forum users, topics, posts and attachments into the main database',
)]
final class ForumMigrateCommand extends Command
{
    public function __construct(
        private readonly ForumMigrator $migrator,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
        #[Autowire('%env(FORUM_DATABASE_NAME)%')]
        private readonly string $legacyDatabase,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only analyze legacy data without writing anything')
            ->addOption('legacy-database', null, InputOption::VALUE_REQUIRED, 'Legacy PunBB database name', $this->legacyDatabase)
            ->addOption('uploads-dir', null, InputOption::VALUE_REQUIRED, 'Legacy attachments directory', $this->projectDir.'/../forum/app/uploads')
            ->addOption('admin-username', null, InputOption::VALUE_REQUIRED, 'Main account that receives legacy administrators', 'Gemorroj')
            ->setHelp(
                <<<EOT
                    The <info>app:forum:migrate</info> command imports PunBB forum data into the main database.

                    Use <info>--dry-run</info> to analyze legacy data without writing anything:

                      <info>php bin/console app:forum:migrate --dry-run</info>

                    Re-runs are idempotent: records are matched by their legacy_id.
                    EOT
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');
        $report = $this->migrator->migrate(
            (string) $input->getOption('legacy-database'),
            (string) $input->getOption('uploads-dir'),
            (string) $input->getOption('admin-username'),
            $dryRun,
        );

        $io->title($dryRun ? 'Forum migration (dry-run)' : 'Forum migration');
        $io->definitionList(
            ['Users with posts' => (string) $report['legacy_users_with_posts']],
            ['Admin overrides' => (string) $report['users_admin_override']],
            ['Email matches' => (string) $report['users_email_match']],
            ['Username matches' => (string) $report['users_username_match']],
            ['New users' => (string) $report['users_new']],
            ['Duplicate accounts merged' => (string) $report['users_duplicate_merged']],
            ['Renamed users' => (string) $report['users_renamed']],
            ['Skipped users without email' => (string) $report['users_skipped_no_email']],
            ['Forums' => $report['legacy_forums'].' (created '.(int) $report['forums_created'].')'],
            ['Topics' => $report['legacy_topics'].' (created '.(int) $report['topics_created'].')'],
            ['Posts' => $report['legacy_posts'].' (created '.(int) $report['posts_created'].')'],
            ['Attachments' => $report['legacy_attachments'].' (created '.(int) $report['attachments_created'].', copied '.(int) $report['attachments_copied'].')'],
            ['Missing attachment files' => (string) $report['attachments_missing_files']],
            ['Rewritten messages' => (string) $report['messages_rewritten']],
            ['Unresolved attachment markers' => (string) $report['message_unresolved_attachments']],
        );

        $warnings = $report['warnings'];

        if ([] !== $warnings) {
            $io->warning(\sprintf('Warnings: %d', \count($warnings)));

            foreach (\array_slice($warnings, 0, 20) as $warning) {
                $io->writeln(' - '.$warning);
            }
        }

        $io->success($dryRun ? 'Dry-run completed.' : 'Forum migration completed.');

        return Command::SUCCESS;
    }
}
