<?php

declare(strict_types=1);

namespace App\Command;

use App\Application\Scenario\ScenarioEvaluator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:scenario:evaluate', description: 'Forecast and score the next-turn colony survival objectives')]
final class EvaluateColonyCommand extends Command
{
    public function __construct(private readonly ScenarioEvaluator $evaluator)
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
        $result = $this->evaluator->evaluate(
            (string) $input->getArgument('world-key'),
            (string) $input->getArgument('colony-key'),
        );
        $io = new SymfonyStyle($input, $output);
        $io->title(sprintf('Next-turn objectives: %s', $result['passed'] ? 'PASSED' : 'NOT PASSED'));
        $io->text(sprintf('Current tick: %d · forecast tick: %d · morale: %d', $result['world']['tick'], $result['forecast_tick'], $result['forecast']['morale']));
        $io->table(
            ['Objective', 'Result', 'Evidence'],
            array_map(static fn (array $criterion): array => [
                $criterion['name'],
                $criterion['passed'] ? 'PASS' : 'FAIL',
                $criterion['detail'],
            ], $result['criteria']),
        );

        return $result['passed'] ? Command::SUCCESS : Command::FAILURE;
    }
}
