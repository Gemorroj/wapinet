<?php

declare(strict_types=1);

namespace App\Command;

use App\Message\FileConvertMessage;
use App\Message\FilePrepareMessage;
use App\Repository\FileRepository;
use App\Service\FileContent\PreviewGenerator;
use App\Service\FileSystem\Storage;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Vich\UploaderBundle\Storage\StorageInterface;

/**
 * Generates missing metadata, previews and conversions for existing files
 * (for example, files uploaded before background processing existed).
 */
#[AsCommand(
    name: 'app:files:generate-missing-meta',
    description: 'Generate missing metadata, previews and conversions for existing files',
)]
final class FilesGenerateMissingMetaCommand extends Command
{
    public function __construct(
        private readonly FileRepository $fileRepository,
        private readonly StorageInterface $uploaderStorage,
        private readonly Storage $storage,
        private readonly PreviewGenerator $previewGenerator,
        private readonly MessageBusInterface $messageBus,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setHelp(
                <<<EOT
                    The <info>app:files:generate-missing-meta</info> command scans existing files and generates missing metadata, previews and conversions:

                      <info>php bin/console app:files:generate-missing-meta</info>

                    Use it after upgrading existing data or after resetting metadata.
                    The <info>messenger:consume async</info> worker must be running to process the files.
                    EOT
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $prepared = 0;
        $converted = 0;

        foreach ($this->fileRepository->createQueryBuilder('f')->getQuery()->toIterable() as $file) {
            $url = $this->uploaderStorage->resolveUri($file, 'file');

            if (null === $url || '' === $url) {
                continue;
            }

            $fileId = (int) $file->getId();
            $needsPreview = $this->previewGenerator->needsGeneration($file, $url);

            if (null === $file->getMeta() || $needsPreview) {
                $this->messageBus->dispatch(new FilePrepareMessage($fileId));
                ++$prepared;
            }

            $conversion = $file->getConversion();

            if (null !== $conversion && !$this->storage->has($url.'.'.$conversion->value)) {
                $this->messageBus->dispatch(new FileConvertMessage($fileId, $conversion));
                ++$converted;
            }
        }

        $output->writeln(\sprintf('Queued %d file(s) for preparation and %d for conversion.', $prepared, $converted));

        return Command::SUCCESS;
    }
}
