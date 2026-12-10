<?php

declare(strict_types=1);

namespace App\Command;

use App\Application\Scenario\InitialColonySeeder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:world:seed', description: 'Create the deterministic Peaceful Start colony')]
final class SeedWorldCommand extends Command
{
    public function __construct(private readonly InitialColonySeeder $seeder)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if (!$this->seeder->seed()) {
            $io->warning('World "peaceful-start" already exists. No changes were made.');

            return Command::SUCCESS;
        }

        $io->success('Seeded world "peaceful-start" with colony "outpost-7".');

        return Command::SUCCESS;
    }
}
