<?php

namespace App\Command;

use App\Repository\UserRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Tells the container start script whether demo data may be loaded: loading it
 * empties the tables first, so it must never happen on a database already in use.
 */
#[AsCommand(name: 'app:database:state', description: 'Prints "empty" if no account exists yet, "filled" otherwise.')]
final class DatabaseStateCommand extends Command
{
    public function __construct(private readonly UserRepository $users)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln(0 === $this->users->count() ? 'empty' : 'filled');

        return Command::SUCCESS;
    }
}
