<?php

declare(strict_types=1);

namespace App\Command;

use App\Application\Turn\AdvanceTurn;
use App\Simulation\TurnBuildingCommand;
use App\Simulation\TurnPlan;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:turn:advance', description: 'Resolve one validated colony turn and persist its result.')]
final class AdvanceTurnCommand extends Command
{
    public function __construct(private readonly AdvanceTurn $advanceTurn)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('world-key', InputArgument::REQUIRED, 'Stable world key')
            ->addArgument('colony-key', InputArgument::REQUIRED, 'Stable colony key')
            ->addArgument('expected-version', InputArgument::REQUIRED, 'World version observed by the agent')
            ->addArgument('idempotency-key', InputArgument::REQUIRED, 'Unique key for this submitted turn')
            ->addArgument('food-to-canteen', InputArgument::REQUIRED, 'Food points allocated to the canteen')
            ->addOption('repair', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Repair a building; repeat for additional building keys');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $expectedVersion = $this->parseNonNegativeInteger((string) $input->getArgument('expected-version'), 'expected-version');
        $foodToCanteen = $this->parseNonNegativeInteger((string) $input->getArgument('food-to-canteen'), 'food-to-canteen');
        $repairKeys = $input->getOption('repair');

        if (!is_array($repairKeys) || !array_is_list($repairKeys)) {
            throw new InvalidArgumentException('repair options must be a list of building keys.');
        }

        $buildingCommands = [];

        foreach ($repairKeys as $repairKey) {
            if (!is_string($repairKey)) {
                throw new InvalidArgumentException('Every repair option must be a building key.');
            }

            $buildingCommands[] = new TurnBuildingCommand($repairKey, repair: true);
        }
        $result = $this->advanceTurn->advance(
            (string) $input->getArgument('world-key'),
            (string) $input->getArgument('colony-key'),
            $expectedVersion,
            (string) $input->getArgument('idempotency-key'),
            new TurnPlan($foodToCanteen, $buildingCommands),
        );

        $output->writeln(json_encode($result->toArray(), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return Command::SUCCESS;
    }

    private function parseNonNegativeInteger(string $value, string $name): int
    {
        $parsed = filter_var($value, FILTER_VALIDATE_INT);

        if ($parsed === false || $parsed < 0) {
            throw new InvalidArgumentException(sprintf('%s must be a non-negative integer.', $name));
        }

        return $parsed;
    }
}
