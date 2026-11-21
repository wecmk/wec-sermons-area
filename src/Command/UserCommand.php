<?php

namespace App\Command;

use App\Services\User\UserService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidArgumentException;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:user',
    description: 'Modify Users.',
)]
class UserCommand extends Command
{
    public function __construct(private readonly UserService $userService, ?string $name = null)
    {
        parent::__construct($name);
    }

    protected function configure(): void
    {
        $this
            ->addArgument('user', InputArgument::REQUIRED, 'The username of the user to have an action applied')
            ->addArgument('action', InputArgument::REQUIRED, 'The action to be taken (e.g. promote)')
            ->addOption('add-role', null, InputOption::VALUE_REQUIRED, 'The role to be added');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $username = (string) $input->getArgument('user');
        $roleToAdd = $input->getOption('add-role');

        if ($roleToAdd === null || $roleToAdd === '') {
            $io->error('Please provide a role via --add-role=ROLE_...');

            return Command::INVALID;
        }

        $matchingUsers = $this->userService->findBy($username);
        if ($matchingUsers === []) {
            $io->error(sprintf('User "%s" not found.', $username));

            return Command::FAILURE;
        }

        try {
            $this->userService->promote($username, (string) $roleToAdd);
            $io->success(sprintf('User "%s" promoted to "%s".', $username, (string) $roleToAdd));
        } catch (InvalidArgumentException $e) {
            $io->warning('Invalid argument: ' . $e->getMessage());

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
