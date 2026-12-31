<?php

declare(strict_types=1);

namespace App\Content\Infrastructure\Console;

use App\Content\Application\Command\ImportBlueprint;
use App\Content\Application\Handler\ImportBlueprintHandler;
use App\Content\Domain\Exception\ContentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

#[AsCommand(name: 'content:blueprint:import', description: 'Imports an official exam blueprint (YAML or JSON) and its concept graph.')]
final class ImportBlueprintCommand extends Command
{
    public function __construct(private readonly ImportBlueprintHandler $handler)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('file', InputArgument::REQUIRED, 'Path to the blueprint file (see docs/architecture.md for the format).');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $file = (string) $input->getArgument('file');

        if (!is_file($file) || !is_readable($file)) {
            $io->error(sprintf('Cannot read "%s".', $file));

            return Command::FAILURE;
        }

        try {
            $data = Yaml::parseFile($file);
            if (!is_array($data)) {
                throw new ContentException('The blueprint file must contain a mapping.');
            }
            $blueprint = ($this->handler)(new ImportBlueprint($data));
        } catch (ParseException|ContentException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $io->success(sprintf(
            'Imported %s: %d domains, %d objectives, %d concepts.',
            $blueprint->id(),
            count($blueprint->domains()),
            count($blueprint->objectives()),
            count($blueprint->concepts()),
        ));

        return Command::SUCCESS;
    }
}
