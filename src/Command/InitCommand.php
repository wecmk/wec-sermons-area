<?php

namespace App\Command;

use App\DataFixtures\BibleBooksFixtures;
use App\DataFixtures\UsersFixture;
use App\DataFixtures\SeriesFixture;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:init',
    description: 'Creates seed data such as bible books.',
)]
class InitCommand extends Command
{
    /**
     * @var list<Fixture|null>
     */
    private array $fixtures = [];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        BibleBooksFixtures $bibleBooksFixtures,
        SeriesFixture $seriesFixture,
        ?UsersFixture $usersFixture = null,
        ?string $name = null
    ) {
        parent::__construct($name);
        $this->fixtures = [
            $bibleBooksFixtures,
            $usersFixture,
            $seriesFixture,
        ];
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        foreach ($this->fixtures as $fixture) {
            if ($fixture == null) {
                $output->writeln("Fixture is null");
            } else {
                $output->writeln("processing " . $fixture::class);
                $fixture->load($this->entityManager);
            }
        }
        return Command::SUCCESS;
    }
}
