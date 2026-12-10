<?php

declare(strict_types=1);

namespace App\Command;

use App\Application\Query\ColonyReadService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:mission:status', description: 'Display the current persisted world, colony, resource, and building state')]
final class MissionControlStatusCommand extends Command
{
    public function __construct(private readonly ColonyReadService $reader)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('world-key', InputArgument::REQUIRED, 'Stable world key')
            ->addArgument('colony-key', InputArgument::REQUIRED, 'Stable colony key');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $state = $this->reader->state(
            (string) $input->getArgument('world-key'),
            (string) $input->getArgument('colony-key'),
        );
        $io = new SymfonyStyle($input, $output);
        $io->title('Mission Control');
        $io->definitionList(
            ['World' => sprintf('%s (%s)', $state['world']['name'], $state['world']['key'])],
            ['Status' => sprintf('%s · tick %d · version %d', $state['world']['status'], $state['world']['tick'], $state['world']['version'])],
            ['Colony' => sprintf('%s (%s)', $state['colony']['name'], $state['colony']['key'])],
            ['Population' => $state['colony']['population']],
            ['Morale' => $state['colony']['morale']],
        );
        $io->section('Resources');
        $io->table(
            ['Resource', 'Stock', 'Capacity', 'Production / turn', 'Consumption / turn'],
            array_map(static fn (string $type, array $resource): array => [
                $type,
                $resource['quantity'],
                $resource['capacity'],
                $resource['production_per_tick'],
                $resource['consumption_per_tick'],
            ], array_keys($state['resources']), array_values($state['resources'])),
        );
        $io->section('Buildings');
        $io->table(
            ['Key', 'Type', 'Enabled', 'Condition', 'Priority', 'Level'],
            array_map(static fn (array $building): array => [
                $building['key'],
                $building['type'],
                $building['enabled'] ? 'yes' : 'no',
                $building['condition'].'%',
                $building['priority'],
                $building['level'],
            ], $state['buildings']),
        );

        return Command::SUCCESS;
    }
}
