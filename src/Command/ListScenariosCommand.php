<?php

declare(strict_types=1);

namespace App\Command;

use App\Application\Scenario\ScenarioCatalog;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:scenario:list', description: 'List the available deterministic colony scenarios')]
final class ListScenariosCommand extends Command
{
    public function __construct(private readonly ScenarioCatalog $catalog)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Colony Zero scenarios');
        $io->table(
            ['Key', 'Scenario', 'Briefing', 'Objective'],
            array_map(static fn ($scenario): array => [
                $scenario->key,
                $scenario->name,
                $scenario->briefing,
                $scenario->objective,
            ], $this->catalog->all()),
        );

        return Command::SUCCESS;
    }
}
