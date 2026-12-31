<?php

declare(strict_types=1);

namespace App\Content\Infrastructure\Console;

use App\Content\Application\Handler\QuestionReviewHandler;
use App\Content\Application\Message\ReviseStaleQuestion;
use App\Content\Domain\Exception\ContentException;
use App\Content\Domain\Question;
use App\Content\Domain\QuestionStatus;
use App\Content\Domain\Repository\QuestionRepository;
use App\Shared\Application\MessageBus;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'content:question', description: 'Admin queue: list questions by status, approve / reject / publish them, or regenerate STALE ones.')]
final class QuestionAdminCommand extends Command
{
    private const array ACTIONS = ['list', 'approve', 'reject', 'publish', 'regenerate'];

    public function __construct(
        private readonly QuestionRepository $questions,
        private readonly QuestionReviewHandler $review,
        private readonly MessageBus $bus,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('action', InputArgument::REQUIRED, implode(' | ', self::ACTIONS))
            ->addArgument('id', InputArgument::OPTIONAL, 'Question id (all actions except list).')
            ->addOption('status', 's', InputOption::VALUE_REQUIRED, 'Status filter for "list".', QuestionStatus::AiVerified->value)
            ->addOption('reviewer', null, InputOption::VALUE_REQUIRED, 'Reviewer name recorded on approval.', 'admin');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $action = (string) $input->getArgument('action');
        $id = (string) $input->getArgument('id');

        if (!in_array($action, self::ACTIONS, true)) {
            $io->error(sprintf('Unknown action "%s". Use: %s.', $action, implode(', ', self::ACTIONS)));

            return Command::INVALID;
        }
        if ('list' !== $action && '' === $id) {
            $io->error('This action needs a question id.');

            return Command::INVALID;
        }

        try {
            match ($action) {
                'list' => $this->list($io, (string) $input->getOption('status')),
                'approve' => $this->review->approve($id, (string) $input->getOption('reviewer')),
                'reject' => $this->review->reject($id),
                'publish' => $this->review->publish($id),
                'regenerate' => $this->bus->dispatch(new ReviseStaleQuestion($id)),
            };
        } catch (ContentException|\ValueError $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        if ('list' !== $action) {
            $io->success(sprintf('%s: done (%s).', $action, $id));
        }

        return Command::SUCCESS;
    }

    private function list(SymfonyStyle $io, string $status): void
    {
        $questions = $this->questions->findByStatus(QuestionStatus::from(strtoupper($status)));
        $io->table(
            ['Id', 'Blueprint', 'Objective', 'Ver.', 'Question', 'Note'],
            array_map(static function (Question $q): array {
                $version = $q->currentVersion();

                return [
                    $q->id(),
                    $q->blueprintVersionId(),
                    $q->objectiveId(),
                    $version->number,
                    mb_strimwidth($version->stem, 0, 70, '…'),
                    $q->staleReason() ?? implode('; ', $q->critique()->issues ?? []),
                ];
            }, $questions),
        );
    }
}
