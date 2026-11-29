<?php

declare(strict_types=1);

namespace App\Tests\Functional\Command;

use App\Entity\BibleBooks;
use App\Entity\Series;
use App\Entity\Variables;
use App\Repository\VariablesRepository;
use App\Services\Google\GoogleCredentials;
use App\Tests\Functional\DatabaseWebTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class ConsoleCommandsTest extends DatabaseWebTestCase
{
    public function testDatestampSeriesCommandSetsStartEndDatesAndAuthor(): void
    {
        $series = $this->createSeries('Ephesians', complete: true);
        $this->createEvent(
            date: new \DateTime('2022-01-09'),
            apm: 'AM',
            speaker: 'Roger March',
            series: $series
        );
        $this->createEvent(
            date: new \DateTime('2022-03-20'),
            apm: 'PM',
            speaker: 'Roger March',
            series: $series
        );

        $application = new Application(self::$kernel);
        $command = $application->find('app:datestampseries');
        $tester = new CommandTester($command);
        $tester->execute([]);

        $tester->assertCommandIsSuccessful();

        $this->em->clear();
        $reloaded = $this->em->getRepository(Series::class)->find($series->getId());
        self::assertNotNull($reloaded);
        self::assertSame('2022-01-09', $reloaded->getStartDate()?->format('Y-m-d'));
        self::assertSame('2022-03-20', $reloaded->getEndDate()?->format('Y-m-d'));
        self::assertSame('Roger March', $reloaded->getAuthor());
    }

    public function testInitCommandSeedsBibleBooks(): void
    {
        $application = new Application(self::$kernel);
        $command = $application->find('app:init');
        $tester = new CommandTester($command);

        $tester->execute([]);
        $tester->assertCommandIsSuccessful();

        $count = $this->em->getRepository(BibleBooks::class)->count([]);
        self::assertSame(66, $count);

        // BibleBooksFixtures itself is idempotent when re-run
        $bibleBooksFixtures = new \App\DataFixtures\BibleBooksFixtures();
        $bibleBooksFixtures->load($this->em);

        self::assertSame(66, $this->em->getRepository(BibleBooks::class)->count([]));
    }

    public function testVariablesRepositoryUpdatesExistingRowWithoutDuplicates(): void
    {
        /** @var VariablesRepository $repo */
        $repo = $this->em->getRepository(Variables::class);

        $repo->setByName('GoogleCredentialsRefreshToken', 'first-token');
        $repo->setByName('GoogleCredentialsRefreshToken', 'second-token');

        self::assertSame(1, $repo->count(['name' => 'GoogleCredentialsRefreshToken']));
        self::assertSame('second-token', $repo->findByName('GoogleCredentialsRefreshToken')->getValue());
    }

    public function testRenewOAuth2CommandSkipsWhenTokenIsFreshAndFailsCleanlyWithoutRefreshToken(): void
    {
        /** @var GoogleCredentials $credentials */
        $credentials = static::getContainer()->get(GoogleCredentials::class);
        $credentials->setAccessToken('fresh-access-token');
        $credentials->setExpires(time() + 3600);

        $application = new Application(self::$kernel);
        $command = $application->find('app:renewoauth2');
        $tester = new CommandTester($command);

        $tester->execute([]);
        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('still valid', $tester->getDisplay());

        // Expire token with no refresh token stored
        $credentials->setExpires(time() - 60);
        $exitCode = $tester->execute([]);
        self::assertSame(Command::FAILURE, $exitCode);
    }

    public function testUserCommandPromotesExistingUser(): void
    {
        $user = $this->createUser('regularuser', 'secret123', ['ROLE_USER']);

        $application = new Application(self::$kernel);
        $command = $application->find('app:user');
        $tester = new CommandTester($command);

        $tester->execute([
            'user' => 'regularuser',
            'action' => 'promote',
            '--add-role' => 'ROLE_ADMIN',
        ]);
        $tester->assertCommandIsSuccessful();

        $this->em->clear();
        $reloaded = $this->em->getRepository(\App\Entity\User::class)->find($user->getId());
        self::assertNotNull($reloaded);
        self::assertContains('ROLE_ADMIN', $reloaded->getRoles());
    }
}
