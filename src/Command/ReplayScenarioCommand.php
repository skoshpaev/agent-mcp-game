<?php

declare(strict_types=1);

namespace App\Command;

use App\Application\Scenario\ScenarioReplayService;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:scenario:replay', description: 'Replay a fixed, deterministic canteen plan in an isolated scenario world')]
final class ReplayScenarioCommand extends Command
{
    public function __construct(private readonly ScenarioReplayService $replays)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('scenario', InputArgument::REQUIRED, 'Scenario key from app:scenario:list')
            ->addArgument('run-key', InputArgument::REQUIRED, 'Unique slug identifying this isolated replay')
            ->addOption('turns', null, InputOption::VALUE_REQUIRED, 'Total turns to replay from tick zero', '3');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $turns = filter_var($input->getOption('turns'), FILTER_VALIDATE_INT);

        if ($turns === false) {
            $io->error('Replay turns must be an integer between 1 and 24.');

            return Command::FAILURE;
        }

        try {
            $result = $this->replays->replay(
                (string) $input->getArgument('scenario'),
                (string) $input->getArgument('run-key'),
                $turns,
            );
        } catch (InvalidArgumentException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        $output->writeln(json_encode($result, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return Command::SUCCESS;
    }
}
