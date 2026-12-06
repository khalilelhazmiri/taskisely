<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\UserRepository;
use App\Service\DemoDataSeeder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:demo:seed', description: 'Creates the demo account with sample projects and tasks (skipped if it already exists).')]
final class SeedDemoCommand extends Command
{
    public function __construct(
        private readonly DemoDataSeeder $seeder,
        private readonly UserRepository $users,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if (null !== $this->users->findOneByEmail(DemoDataSeeder::DEMO_EMAIL)) {
            $io->note('The demo account already exists, nothing to do.');

            return Command::SUCCESS;
        }

        $this->seeder->seed();
        $io->success(sprintf('Demo account created: %s / %s', DemoDataSeeder::DEMO_EMAIL, DemoDataSeeder::DEMO_PASSWORD));

        return Command::SUCCESS;
    }
}
