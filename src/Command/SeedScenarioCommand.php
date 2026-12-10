<?php

declare(strict_types=1);

namespace App\Command;

use App\Application\Scenario\ScenarioSeeder;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:scenario:seed', description: 'Create a fresh isolated colony scenario without overwriting existing worlds')]
final class SeedScenarioCommand extends Command
{
    public function __construct(private readonly ScenarioSeeder $seeder)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('scenario', InputArgument::REQUIRED, 'Scenario key from app:scenario:list')
            ->addOption('run-key', null, InputOption::VALUE_REQUIRED, 'Optional unique slug to create an isolated run');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $result = $this->seeder->seed((string) $input->getArgument('scenario'), $input->getOption('run-key'));
        } catch (InvalidArgumentException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        if (!$result->created) {
            $io->warning(sprintf('World "%s" already exists. No changes were made.', $result->worldKey));

            return Command::SUCCESS;
        }

        $io->success(sprintf('Seeded "%s" as world "%s" with colony "%s".', $result->scenario->name, $result->worldKey, $result->colonyKey));
        $io->text('Objective: '.$result->scenario->objective);

        return Command::SUCCESS;
    }
}
