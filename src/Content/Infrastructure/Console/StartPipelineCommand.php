<?php

declare(strict_types=1);

namespace App\Content\Infrastructure\Console;

use App\Content\Application\Handler\StartGenerationPipelineHandler;
use App\Content\Application\Message\StartGenerationPipeline;
use App\Content\Domain\Exception\ContentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'content:pipeline:start', description: 'Queues map -> generate -> critique for the objectives that lack questions.')]
final class StartPipelineCommand extends Command
{
    public function __construct(private readonly StartGenerationPipelineHandler $handler)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('blueprint', InputArgument::REQUIRED, 'Blueprint version id, e.g. "gh-200@2026-01".')
            ->addOption('per-objective', null, InputOption::VALUE_REQUIRED, 'Target number of questions per objective.', '3')
            ->addOption('objective', null, InputOption::VALUE_REQUIRED, 'Restrict to one objective id.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $perObjective = (int) $input->getOption('per-objective');
        if ($perObjective < 1) {
            $io->error('--per-objective must be a positive integer.');

            return Command::INVALID;
        }

        try {
            $queued = ($this->handler)(new StartGenerationPipeline(
                (string) $input->getArgument('blueprint'),
                $perObjective,
                $input->getOption('objective') ?: null,
            ));
        } catch (ContentException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $io->success(sprintf('%d objective(s) queued. With an async transport, run: bin/console messenger:consume async', $queued));

        return Command::SUCCESS;
    }
}
