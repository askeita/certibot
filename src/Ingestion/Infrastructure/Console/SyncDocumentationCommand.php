<?php

declare(strict_types=1);

namespace App\Ingestion\Infrastructure\Console;

use App\Ingestion\Application\Command\SyncDocumentation;
use App\Ingestion\Application\Handler\SyncDocumentationHandler;
use App\Ingestion\Application\Port\DocSourceCatalog;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'ingestion:sync',
    description: 'Syncs open-licensed documentation from Git and flags changed chunks (replaces web scraping).',
)]
final class SyncDocumentationCommand extends Command
{
    public function __construct(
        private readonly SyncDocumentationHandler $handler,
        private readonly DocSourceCatalog $catalog,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('source', InputArgument::OPTIONAL, 'Source slug (e.g. "kubernetes").')
            ->addOption('all', null, InputOption::VALUE_NONE, 'Sync every enabled source.')
            ->addOption('list', null, InputOption::VALUE_NONE, 'List configured sources and exit.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ($input->getOption('list')) {
            $io->table(
                ['Slug', 'License', 'Format', 'Enabled', 'Notes'],
                array_map(
                    static fn ($s): array => [$s->slug, $s->license->spdx, $s->format->value, $s->enabled ? 'yes' : 'no', $s->notes],
                    array_values($this->catalog->all()),
                ),
            );

            return Command::SUCCESS;
        }

        $slugs = [];
        if ($input->getOption('all')) {
            foreach ($this->catalog->all() as $slug => $source) {
                if ($source->enabled) {
                    $slugs[] = $slug;
                }
            }
        } elseif (is_string($input->getArgument('source'))) {
            $slugs[] = $input->getArgument('source');
        } else {
            $io->error('Provide a source slug, --all or --list.');

            return Command::INVALID;
        }

        $failures = 0;
        foreach ($slugs as $slug) {
            try {
                $report = ($this->handler)(new SyncDocumentation($slug));
                $io->success(sprintf(
                    '%s @ %s — %d files: +%d added, ~%d changed, =%d unchanged, -%d removed',
                    $report->sourceSlug,
                    substr($report->commitSha, 0, 10),
                    $report->files,
                    $report->added,
                    $report->changed,
                    $report->unchanged,
                    $report->removed,
                ));
            } catch (\Throwable $e) {
                ++$failures;
                $io->error(sprintf('%s: %s', $slug, $e->getMessage()));
            }
        }

        return 0 === $failures ? Command::SUCCESS : Command::FAILURE;
    }
}
